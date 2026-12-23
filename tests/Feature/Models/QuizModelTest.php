<?php

namespace Tests\Feature\Models;

use App\Enums\QuestionType;
use App\Enums\QuizStatus;
use App\Events\QuizUpdated;
use App\Models\Quiz;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class QuizModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_creates_quiz_with_unique_code_and_hashed_owner_token(): void
    {
        $created = Quiz::start([
            'title' => '  Intro Laravel  ',
            'description' => '  Bases du framework  ',
            'settings' => [
                'teacherControl' => true,
                'duration' => '60',
                'title' => 'Should be stripped',
                'description' => 'Should be stripped',
                'questions' => ['Should be stripped'],
            ],
            'questions' => $this->sampleQuestions(),
        ]);

        /** @var Quiz $quiz */
        $quiz = $created['quiz'];
        $ownerToken = $created['ownerToken'];

        $this->assertMatchesRegularExpression('/\A[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}\z/', $quiz->code);
        $this->assertSame(64, strlen($ownerToken));
        $this->assertSame(hash('sha256', $ownerToken), $quiz->owner_token_hash);
        $this->assertNotSame($ownerToken, $quiz->owner_token_hash);

        $this->assertSame('Intro Laravel', $quiz->title);
        $this->assertSame('Bases du framework', $quiz->description);
        $this->assertSame(['teacherControl' => true, 'duration' => '60'], $quiz->settings);
        $this->assertSame(QuizStatus::Active, $quiz->status);
        $this->assertNull($quiz->current_question);
        $this->assertTrue($quiz->teacherControlled());
        $this->assertFalse($quiz->isFinished());

        $this->assertTrue($quiz->verifyOwnerToken($ownerToken));
        $this->assertTrue($quiz->verifyOwnerToken("  {$ownerToken}  "));
        $this->assertFalse($quiz->verifyOwnerToken('wrong-token'));
        $this->assertFalse($quiz->verifyOwnerToken('   '));
    }

    public function test_find_by_code_normalizes_input(): void
    {
        $quiz = Quiz::start(['title' => 'Test', 'questions' => $this->sampleQuestions()])['quiz'];

        $this->assertTrue($quiz->is(Quiz::findByCode('  '.strtolower($quiz->code).'  ')));
        $this->assertNull(Quiz::findByCode(''));
        $this->assertNull(Quiz::findByCode('   '));
        $this->assertNull(Quiz::findByCode('ZZZZZZ'));
    }

    public function test_public_questions_strips_correct_flags_from_choices(): void
    {
        $quiz = Quiz::start(['title' => 'Anti-cheat', 'questions' => $this->sampleQuestions()])['quiz'];

        $publicQuestions = $quiz->publicQuestions();

        $this->assertCount(3, $publicQuestions);

        foreach ($publicQuestions as $question) {
            foreach ($question['answers'] as $answer) {
                $this->assertArrayNotHasKey('correct', $answer);
                $this->assertArrayHasKey('text', $answer);
            }
        }
    }

    public function test_submit_answer_validates_persists_updates_and_isolates_participants(): void
    {
        $quiz = Quiz::start(['title' => 'Réponses', 'questions' => $this->sampleQuestions()])['quiz'];

        $alice = (string) Str::uuid();
        $bob = (string) Str::uuid();

        // Choice question (index 0)
        $this->assertTrue($quiz->submitAnswer($alice, 0, 1));
        $this->assertTrue($quiz->submitAnswer($alice, 0, 0)); // overwrites Alice's own choice
        $this->assertTrue($quiz->submitAnswer($bob, 0, 1));
        $this->assertFalse($quiz->submitAnswer($alice, 0, 99)); // out of bounds
        $this->assertFalse($quiz->submitAnswer($alice, 0, 'not-an-index'));
        $this->assertFalse($quiz->submitAnswer($alice, 99, 0)); // unknown question

        // Short answer (index 2)
        $this->assertTrue($quiz->submitAnswer($alice, 2, '  PHP  '));
        $this->assertTrue($quiz->submitAnswer($bob, 2, 'Laravel'));

        $this->assertSame([0 => 0, 2 => 'PHP'], $quiz->responsesFor($alice));
        $this->assertSame([0 => 1, 2 => 'Laravel'], $quiz->responsesFor($bob));

        // Clearing a text answer removes the row
        $this->assertTrue($quiz->submitAnswer($alice, 2, '   '));
        $this->assertSame([0 => 0], $quiz->responsesFor($alice));

        // Finished quiz rejects new answers
        $quiz->finish();
        $this->assertFalse($quiz->submitAnswer($alice, 0, 1));
        $this->assertSame([0 => 0], $quiz->responsesFor($alice));
    }

    public function test_navigation_and_finish_update_database_and_broadcast_events(): void
    {
        Event::fake([QuizUpdated::class]);

        $quiz = Quiz::start(['title' => 'Navigation', 'questions' => $this->sampleQuestions()])['quiz'];

        $quiz->nextQuestion();
        $this->assertSame(0, $quiz->fresh()->current_question);

        $quiz->nextQuestion();
        $this->assertSame(1, $quiz->fresh()->current_question);

        $quiz->goToQuestion(2);
        $this->assertSame(2, $quiz->fresh()->current_question);

        // Calling nextQuestion at the last question is a no-op
        $quiz->nextQuestion();
        $this->assertSame(2, $quiz->fresh()->current_question);

        // Jumping to the same question does not re-broadcast
        $quiz->goToQuestion(2);

        $quiz->previousQuestion();
        $this->assertSame(1, $quiz->fresh()->current_question);

        $quiz->goToQuestion(0);
        $quiz->previousQuestion();
        $this->assertNull($quiz->fresh()->current_question);

        $quiz->finish();
        $this->assertTrue($quiz->fresh()->isFinished());
        $this->assertNull($quiz->fresh()->current_question);

        // Subsequent navigation or finish calls are no-ops
        $quiz->nextQuestion();
        $quiz->finish();

        Event::assertDispatchedTimes(QuizUpdated::class, 7);
        Event::assertDispatched(QuizUpdated::class, function (QuizUpdated $event) use ($quiz): bool {
            return $event->code === $quiz->code
                && $event->status === QuizStatus::Finished->value
                && $event->currentQuestion === null;
        });
    }

    public function test_broadcast_exception_is_logged_and_does_not_crash_navigation(): void
    {
        Log::spy();

        Event::listen(QuizUpdated::class, function (): void {
            throw new BroadcastException('Reverb unavailable');
        });

        $quiz = Quiz::start(['title' => 'Resilient', 'questions' => $this->sampleQuestions()])['quiz'];

        $quiz->nextQuestion();

        $this->assertSame(0, $quiz->fresh()->current_question);
        Log::shouldHaveReceived('warning')->once();
    }

    /** @return array<int, array<string, mixed>> */
    private function sampleQuestions(): array
    {
        return [
            [
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'Quel langage utilise Laravel ?',
                'points' => 2,
                'answers' => [
                    ['text' => 'PHP', 'correct' => true],
                    ['text' => 'Ruby', 'correct' => false],
                ],
            ],
            [
                'type' => QuestionType::TrueFalse->value,
                'prompt' => 'SQLite est une base relationnelle.',
                'points' => 1,
                'answers' => [
                    ['text' => 'Vrai', 'correct' => true],
                    ['text' => 'Faux', 'correct' => false],
                ],
            ],
            [
                'type' => QuestionType::ShortAnswer->value,
                'prompt' => 'Nommez un langage côté serveur.',
                'points' => 1,
                'answers' => [],
            ],
        ];
    }
}
