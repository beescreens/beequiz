<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class QuizImportFlowTest extends TestCase
{
    public function test_teacher_can_upload_edit_export_and_import_markdown_quiz(): void
    {
        $markdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($markdown);

        $file = UploadedFile::fake()->createWithContent('quiz.md', $markdown);

        $component = Livewire::test('pages::quiz.import')
            ->set('file', $file)
            ->assertHasNoErrors()
            ->assertSet('quizTitle', 'Quiz importé')
            ->assertSet('quizDescription', '')
            ->assertCount('parsedQuestions', 5);

        // Export generates a downloadable .md file
        $component->call('exportMarkdown')
            ->assertFileDownloaded('quiz-importe.md');

        // Edit raw markdown in-browser (trimming the last question) and re-parse on preview
        $editedMarkdown = substr($markdown, 0, (int) strrpos($markdown, "\n## "));

        $component->call('setMarkdownMode', true)
            ->assertSet('isEditingMarkdown', true)
            ->set('rawMarkdown', $editedMarkdown)
            ->call('setMarkdownMode', false)
            ->assertSet('isEditingMarkdown', false)
            ->assertCount('parsedQuestions', 4);

        // Import saves into session and redirects to Step 1
        $component->call('import')
            ->assertRedirect(route('quiz.create'));

        $this->assertSame('Le quiz a été importé avec succès !', session('success'));

        // Step 1 and Step 2 pick up the imported draft seamlessly
        Livewire::test('pages::quiz.create-settings')
            ->assertSet('title', 'Quiz importé')
            ->assertSet('description', '');

        Livewire::test('pages::quiz.create-questions')
            ->assertCount('questions', 4)
            ->assertSet('questions.0.type', QuestionType::MultipleChoice->value)
            ->assertSet('questions.1.type', QuestionType::TrueFalse->value)
            ->assertSet('questions.2.type', QuestionType::OpenEnded->value)
            ->assertSet('questions.3.type', QuestionType::ShortAnswer->value);
    }

    public function test_teacher_can_import_from_github_and_invalid_urls_report_errors(): void
    {
        $markdown = file_get_contents(base_path('quiz/quiz.md'));
        $this->assertIsString($markdown);

        Http::fake([
            'https://raw.githubusercontent.com/beescreens/beequiz/main/quiz/quiz.md' => Http::response(
                $markdown,
                200,
            ),
        ]);

        Livewire::test('pages::quiz.import')
            ->set('githubUrl', 'https://example.com/not-github.md')
            ->call('importFromGithub')
            ->assertHasErrors('githubUrl')
            ->set('githubUrl', 'https://github.com/beescreens/beequiz/blob/main/quiz/quiz.md')
            ->call('importFromGithub')
            ->assertHasNoErrors()
            ->assertSet('quizTitle', 'Quiz importé')
            ->assertCount('parsedQuestions', 5);
    }
}
