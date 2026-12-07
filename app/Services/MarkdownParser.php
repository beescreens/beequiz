<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class MarkdownParser
{
    private const MAX_CONTENT_BYTES = 2097152;

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     settings: array<string, string>,
     *     questions: array<int, array{type: string, prompt: string, points: int, answers: array}>
     * }
     */
    public function parse(string $content): array
    {
        $settings = [];

        if (preg_match('/^---\s*\n(.*?)\n---\s*\n/s', $content, $matches)) {
            foreach (explode("\n", trim($matches[1])) as $line) {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $settings[trim($key)] = trim($value);
                }
            }

            $content = preg_replace('/^---\s*\n.*?\n---\s*\n/s', '', $content) ?? $content;
        }

        $questions = [];
        $blocks = preg_split('/^## /m', $content) ?: [];
        array_shift($blocks);

        foreach ($blocks as $block) {
            $lines = explode("\n", trim($block));
            $prompt = (string) array_shift($lines);
            $answers = [];
            $correctCount = 0;
            $incorrectCount = 0;

            foreach ($lines as $line) {
                if (preg_match('/^- \[(x| )\]\s*(.*)$/i', trim($line), $matches)) {
                    $isCorrect = strtolower($matches[1]) === 'x';
                    $answers[] = ['text' => trim($matches[2]), 'correct' => $isCorrect];

                    if ($isCorrect) {
                        $correctCount++;
                    } else {
                        $incorrectCount++;
                    }
                }
            }

            $type = 'Question ouverte';

            if ($correctCount > 0 || $incorrectCount > 0) {
                $texts = array_map('strtolower', array_column($answers, 'text'));

                if ($correctCount === 1 && $incorrectCount === 0) {
                    $type = 'Réponse courte';
                } elseif (
                    $correctCount === 1
                    && $incorrectCount === 1
                    && in_array('vrai', $texts, true)
                    && in_array('faux', $texts, true)
                ) {
                    $type = 'Vrai ou faux';
                } else {
                    $type = 'Choix multiple';
                }
            }

            $questions[] = [
                'type' => $type,
                'prompt' => $prompt,
                'points' => 1,
                'answers' => $answers,
            ];
        }

        return [
            'title' => $settings['title'] ?? 'Quiz importé',
            'description' => $settings['description'] ?? '',
            'settings' => $settings,
            'questions' => $questions,
        ];
    }

    public function fetchGithubMarkdown(string $url): string
    {
        $source = $this->sourceUrl($url);

        if ($source['host'] === 'raw.githubusercontent.com') {
            return $this->download($source['url']);
        }

        $page = Http::accept('text/html')
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout(15)
            ->withOptions(['stream' => true])
            ->get($source['url']);

        $rawUrl = $page->header('X-Raw-Download');

        if (! is_string($rawUrl) || $rawUrl === '') {
            throw new RuntimeException('GitHub ne fournit pas le contenu brut de ce fichier.');
        }

        return $this->download($this->validateRawUrl($rawUrl));
    }

    /**
     * @return array{host: string, url: string}
     */
    private function sourceUrl(string $url): array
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
        $segments = $this->pathSegments($parts['path'] ?? '');

        if ($host === 'raw.githubusercontent.com') {
            if (count($segments) < 4) {
                throw new InvalidArgumentException('Le chemin du fichier GitHub est invalide.');
            }

            $this->validateMarkdownPath($segments);

            return [
                'host' => $host,
                'url' => $this->buildUrl($host, $segments),
            ];
        }

        if (
            $host !== 'github.com'
            || count($segments) < 5
            || ! in_array($segments[2], ['blob', 'raw'], true)
        ) {
            throw new InvalidArgumentException('Utilisez un lien GitHub de fichier /owner/repo/blob/…/fichier.md.');
        }

        $this->validateMarkdownPath($segments);

        return [
            'host' => $host,
            'url' => $this->buildUrl($host, $segments).'?raw=1',
        ];
    }

    /**
     * @return list<string>
     */
    private function pathSegments(string $path): array
    {
        $decodedPath = rawurldecode(trim($path, '/'));
        $segments = explode('/', $decodedPath);

        foreach ($segments as $segment) {
            if (
                $segment === ''
                || in_array($segment, ['.', '..'], true)
                || str_contains($segment, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $segment)
            ) {
                throw new InvalidArgumentException('Le chemin du fichier GitHub est invalide.');
            }
        }

        return $segments;
    }

    /**
     * @param  list<string>  $segments
     */
    private function validateMarkdownPath(array $segments): void
    {
        foreach (array_slice($segments, 0, 2) as $segment) {
            if (! preg_match('/\A[A-Za-z0-9_.-]+\z/', $segment)) {
                throw new InvalidArgumentException('Le dépôt GitHub indiqué est invalide.');
            }
        }

        $extension = strtolower(pathinfo(end($segments), PATHINFO_EXTENSION));

        if (! in_array($extension, ['md', 'markdown'], true)) {
            throw new InvalidArgumentException('L’URL doit désigner un fichier .md ou .markdown.');
        }
    }

    /**
     * @param  list<string>  $segments
     */
    private function buildUrl(string $host, array $segments): string
    {
        return 'https://'.$host.'/'.implode('/', array_map('rawurlencode', $segments));
    }

    private function validateRawUrl(string $url): string
    {
        $parts = parse_url($url);

        if (
            ! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== 'raw.githubusercontent.com'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('GitHub a renvoyé une adresse de fichier invalide.');
        }

        $segments = $this->pathSegments($parts['path'] ?? '');

        if (count($segments) < 4) {
            throw new RuntimeException('GitHub a renvoyé une adresse de fichier invalide.');
        }

        $this->validateMarkdownPath($segments);

        return $this->buildUrl('raw.githubusercontent.com', $segments);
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

        return $content;
    }

}
