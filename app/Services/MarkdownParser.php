<?php

namespace App\Services;

use App\Enums\QuestionType;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Spatie\YamlFrontMatter\YamlFrontMatter;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class MarkdownParser
{
    private const MAX_CONTENT_BYTES = 2_097_152;

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     settings: array<string, mixed>,
     *     questions: array<int, array{type: string, prompt: string, points: int, answers: array<int, array{text: string, correct: bool}>}>
     * }
     */
    public function parse(string $content): array
    {
        $normalized = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $normalized = str_replace(["\r\n", "\r"], "\n", $normalized);

        try {
            $document = YamlFrontMatter::markdownCompatibleParse($normalized);
        } catch (ParseException) {
            throw new InvalidArgumentException('L’en-tête YAML du fichier Markdown est invalide.');
        }

        $matter = is_array($document->matter()) ? $document->matter() : [];
        $title = trim((string) ($matter['title'] ?? '')) ?: 'Quiz importé';
        $description = trim((string) ($matter['description'] ?? ''));

        $settings = $matter;
        unset($settings['title'], $settings['description']);

        $questions = [];
        $blocks = preg_split('/^## /m', $document->body()) ?: [];
        array_shift($blocks);

        foreach ($blocks as $block) {
            $lines = explode("\n", trim($block));
            $prompt = trim((string) array_shift($lines));

            if ($prompt === '') {
                continue;
            }

            $answers = [];
            $correctCount = 0;
            $incorrectCount = 0;

            foreach ($lines as $line) {
                if (! preg_match('/^- \[(x| )\]\s*(.*)$/i', trim($line), $matches)) {
                    continue;
                }

                $text = trim($matches[2]);

                if ($text === '') {
                    continue;
                }

                $isCorrect = strtolower($matches[1]) === 'x';
                $answers[] = ['text' => $text, 'correct' => $isCorrect];
                $isCorrect ? $correctCount++ : $incorrectCount++;
            }

            $type = QuestionType::OpenEnded;

            if ($correctCount > 0 || $incorrectCount > 0) {
                $texts = array_map(
                    static fn (array $answer): string => mb_strtolower($answer['text']),
                    $answers,
                );

                if ($correctCount === 1 && $incorrectCount === 0) {
                    $type = QuestionType::ShortAnswer;
                } elseif (
                    $correctCount === 1
                    && $incorrectCount === 1
                    && in_array('vrai', $texts, true)
                    && in_array('faux', $texts, true)
                ) {
                    $type = QuestionType::TrueFalse;
                } else {
                    $type = QuestionType::MultipleChoice;
                }
            }

            $questions[] = [
                'type' => $type->value,
                'prompt' => $prompt,
                'points' => 1,
                'answers' => $answers,
            ];
        }

        return [
            'title' => $title,
            'description' => $description,
            'settings' => $settings,
            'questions' => $questions,
        ];
    }

    public function generate(array $quizData): string
    {
        $frontMatter = [];

        $title = trim((string) ($quizData['title'] ?? ''));
        $description = trim((string) ($quizData['description'] ?? ''));

        if ($title !== '') {
            $frontMatter['title'] = $title;
        }

        if ($description !== '') {
            $frontMatter['description'] = $description;
        }

        $settings = is_array($quizData['settings'] ?? null) ? $quizData['settings'] : [];
        unset($settings['title'], $settings['description'], $settings['questions']);

        foreach ($settings as $key => $value) {
            $frontMatter[$key] = $value;
        }

        $blocks = [];

        foreach ($quizData['questions'] ?? [] as $question) {
            $prompt = trim((string) ($question['prompt'] ?? ''));

            if ($prompt === '') {
                continue;
            }

            $lines = ['## '.$prompt];

            foreach ($question['answers'] ?? [] as $answer) {
                $text = trim((string) ($answer['text'] ?? ''));

                if ($text === '') {
                    continue;
                }

                $check = ($answer['correct'] ?? false) ? 'x' : ' ';
                $lines[] = "- [{$check}] {$text}";
            }

            $blocks[] = implode("\n", $lines);
        }

        $body = implode("\n\n", $blocks);

        if ($frontMatter === []) {
            return $body !== '' ? $body."\n" : '';
        }

        $yaml = trim(Yaml::dump($frontMatter, 2, 2));

        return "---\n{$yaml}\n---\n\n".$body.($body !== '' ? "\n" : '');
    }

    public function fetchGithubMarkdown(string $url): string
    {
        return $this->download($this->resolveGithubRawUrl($url));
    }

    private function resolveGithubRawUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > 2048) {
            throw new InvalidArgumentException('Collez une URL GitHub HTTPS vers un fichier Markdown.');
        }

        $parts = parse_url($url);

        if (
            ! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            throw new InvalidArgumentException('Collez une URL GitHub HTTPS vers un fichier Markdown.');
        }

        $host = strtolower($parts['host'] ?? '');

        if (! in_array($host, ['github.com', 'raw.githubusercontent.com'], true)) {
            throw new InvalidArgumentException('Utilisez un lien GitHub de fichier /owner/repo/blob/…/fichier.md.');
        }

        $segments = $this->pathSegments($parts['path'] ?? '');

        if ($host === 'github.com') {
            if (count($segments) < 5 || ! in_array($segments[2], ['blob', 'raw'], true)) {
                throw new InvalidArgumentException('Utilisez un lien GitHub de fichier /owner/repo/blob/…/fichier.md.');
            }

            array_splice($segments, 2, 1);
        } elseif (count($segments) < 4) {
            throw new InvalidArgumentException('Le chemin du fichier GitHub est invalide.');
        }

        foreach (array_slice($segments, 0, 2) as $segment) {
            if (! preg_match('/\A[A-Za-z0-9_.-]+\z/', $segment)) {
                throw new InvalidArgumentException('Le dépôt GitHub indiqué est invalide.');
            }
        }

        $extension = strtolower(pathinfo((string) end($segments), PATHINFO_EXTENSION));

        if (! in_array($extension, ['md', 'markdown'], true)) {
            throw new InvalidArgumentException('L’URL doit désigner un fichier .md ou .markdown.');
        }

        return 'https://raw.githubusercontent.com/'.implode('/', array_map('rawurlencode', $segments));
    }

    /** @return list<string> */
    private function pathSegments(string $path): array
    {
        $rawSegments = explode('/', trim($path, '/'));
        $segments = [];

        foreach ($rawSegments as $rawSegment) {
            $segment = rawurldecode($rawSegment);

            if (
                $segment === ''
                || in_array($segment, ['.', '..'], true)
                || str_contains($segment, '/')
                || str_contains($segment, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $segment)
            ) {
                throw new InvalidArgumentException('Le chemin du fichier GitHub est invalide.');
            }

            $segments[] = $segment;
        }

        return $segments;
    }

    private function download(string $url): string
    {
        $response = Http::accept('text/plain')
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout(20)
            ->withOptions(['stream' => true])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Le fichier GitHub est introuvable ou inaccessible.');
        }

        $contentLength = $response->header('Content-Length');

        if (is_numeric($contentLength) && (int) $contentLength > self::MAX_CONTENT_BYTES) {
            throw new RuntimeException('Le fichier Markdown dépasse la taille maximale de 2 Mo.');
        }

        $body = $response->toPsrResponse()->getBody();
        $content = '';

        try {
            while (! $body->eof()) {
                $chunk = $body->read(8192);

                if ($chunk === '') {
                    break;
                }

                $content .= $chunk;

                if (strlen($content) > self::MAX_CONTENT_BYTES) {
                    throw new RuntimeException('Le fichier Markdown dépasse la taille maximale de 2 Mo.');
                }
            }
        } finally {
            $body->close();
        }

        return $content;
    }
}
