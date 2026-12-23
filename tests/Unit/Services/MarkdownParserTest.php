<?php

namespace Tests\Unit\Services;

use App\Enums\QuestionType;
use App\Services\MarkdownParser;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class MarkdownParserTest extends TestCase
{
    private MarkdownParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new MarkdownParser;
    }

    public function test_parses_all_question_types_and_default_metadata_from_quiz_file(): void
    {
        $markdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($markdown);

        $parsed = $this->parser->parse($markdown);

        $this->assertSame('Quiz importé', $parsed['title']);
        $this->assertSame('', $parsed['description']);
        $this->assertSame([], $parsed['settings']);
        $this->assertCount(5, $parsed['questions']);

        $this->assertSame(QuestionType::MultipleChoice->value, $parsed['questions'][0]['type']);
        $this->assertCount(3, $parsed['questions'][0]['answers']);
        $this->assertTrue($parsed['questions'][0]['answers'][0]['correct']);
        $this->assertFalse($parsed['questions'][0]['answers'][1]['correct']);

        $this->assertSame(QuestionType::TrueFalse->value, $parsed['questions'][1]['type']);
        $this->assertSame(QuestionType::OpenEnded->value, $parsed['questions'][2]['type']);
        $this->assertSame([], $parsed['questions'][2]['answers']);
        $this->assertSame(QuestionType::ShortAnswer->value, $parsed['questions'][3]['type']);
        $this->assertSame('require_once', $parsed['questions'][3]['answers'][0]['text']);
        $this->assertSame(QuestionType::MultipleChoice->value, $parsed['questions'][4]['type']);
    }

    public function test_throws_on_invalid_yaml_front_matter(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->parser->parse("---\ntitle: [non fermé\n---\n\n## Question 1\n");
    }

    public function test_generates_markdown_with_yaml_front_matter_and_round_trips_cleanly(): void
    {
        $sourceMarkdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($sourceMarkdown);

        $parsedSource = $this->parser->parse($sourceMarkdown);

        $markdown = $this->parser->generate([
            'title' => 'Algorithmique',
            'description' => 'Révision des bases',
            'settings' => [
                'duration' => '60',
                'attempts' => 3,
                'teacherControl' => true,
                'title' => 'Ignored duplicate',
            ],
            'questions' => $parsedSource['questions'],
        ]);

        $reparsed = $this->parser->parse($markdown);

        $this->assertStringStartsWith("---\n", $markdown);
        $this->assertSame('Algorithmique', $reparsed['title']);
        $this->assertSame('Révision des bases', $reparsed['description']);
        $this->assertSame([
            'duration' => '60',
            'attempts' => 3,
            'teacherControl' => true,
        ], $reparsed['settings']);
        $this->assertCount(5, $reparsed['questions']);
        $this->assertSame(QuestionType::MultipleChoice->value, $reparsed['questions'][0]['type']);
        $this->assertSame(QuestionType::TrueFalse->value, $reparsed['questions'][1]['type']);
        $this->assertSame(QuestionType::OpenEnded->value, $reparsed['questions'][2]['type']);
        $this->assertSame(QuestionType::ShortAnswer->value, $reparsed['questions'][3]['type']);
    }

    public function test_generates_markdown_without_front_matter_when_metadata_is_empty(): void
    {
        $sourceMarkdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($sourceMarkdown);

        $parsed = $this->parser->parse($sourceMarkdown);

        $markdown = $this->parser->generate([
            'title' => '',
            'description' => '',
            'settings' => [],
            'questions' => $parsed['questions'],
        ]);

        $this->assertStringStartsNotWith("---\n", $markdown);
        $this->assertStringStartsWith('## ', $markdown);
        $this->assertCount(5, $this->parser->parse($markdown)['questions']);
    }

    public function test_fetches_github_blob_and_raw_urls(): void
    {
        $markdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($markdown);

        Http::fake([
            'https://raw.githubusercontent.com/beescreens/beequiz/main/quiz/quiz.md' => fn () => Http::response(
                $markdown,
                200,
                ['Content-Type' => 'text/plain'],
            ),
        ]);

        $fromBlob = $this->parser->fetchGithubMarkdown(
            'https://github.com/beescreens/beequiz/blob/main/quiz/quiz.md',
        );
        $fromRaw = $this->parser->fetchGithubMarkdown(
            'https://raw.githubusercontent.com/beescreens/beequiz/main/quiz/quiz.md',
        );

        $this->assertSame($markdown, $fromBlob);
        $this->assertSame($markdown, $fromRaw);
    }

    public function test_rejects_unsafe_or_invalid_github_urls(): void
    {
        $invalidUrls = [
            '',
            'http://github.com/owner/repo/blob/main/quiz.md',
            'https://example.com/owner/repo/blob/main/quiz.md',
            'https://user:pass@github.com/owner/repo/blob/main/quiz.md',
            'https://github.com:443/owner/repo/blob/main/quiz.md',
            'https://github.com/owner/repo/tree/main/quiz.md',
            'https://github.com/owner/repo/blob/main/../secret.md',
            'https://github.com/owner/repo/blob/main/a%2Fb.md',
            'https://github.com/owner/repo/blob/main/quiz.txt',
            'https://raw.githubusercontent.com/owner/repo/main',
            'https://github.com/bad owner/repo/blob/main/quiz.md',
        ];

        foreach ($invalidUrls as $url) {
            try {
                $this->parser->fetchGithubMarkdown($url);
                $this->fail("Expected InvalidArgumentException for URL: {$url}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_throws_runtime_exception_when_github_returns_error(): void
    {
        Http::fake([
            'https://raw.githubusercontent.com/beescreens/beequiz/main/missing.md' => Http::response('Not found', 404),
        ]);

        $this->expectException(RuntimeException::class);

        $this->parser->fetchGithubMarkdown('https://github.com/beescreens/beequiz/blob/main/missing.md');
    }

    public function test_rejects_github_file_exceeding_two_megabytes(): void
    {
        Http::fake([
            'https://raw.githubusercontent.com/beescreens/beequiz/main/huge.md' => Http::response(
                str_repeat('a', 2_097_153),
                200,
            ),
        ]);

        $this->expectException(RuntimeException::class);

        $this->parser->fetchGithubMarkdown('https://github.com/beescreens/beequiz/blob/main/huge.md');
    }
}
