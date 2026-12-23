<?php

namespace Tests\Feature;

use App\Enums\QuestionDuration;
use App\Enums\QuestionOrder;
use App\Enums\QuestionType;
use App\Enums\QuizStatus;
use App\Enums\ResultDisplay;
use App\Events\QuizUpdated;
use App\Models\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherQuizLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_quiz_start_session_leave_and_rejoin_as_owner(): void
    {
        Event::fake([QuizUpdated::class]);

        // 1. Step 1: Configure quiz settings
        Livewire::test('pages::quiz.create-settings')
            ->set('title', 'Architecture Web')
            ->set('description', 'Évaluation sur HTTP et WebSockets')
            ->set('teacherControl', true)
            ->set('duration', QuestionDuration::OneMinute->value)
            ->set('attempts', 2)
            ->set('questionOrder', QuestionOrder::Random->value)
            ->set('resultDisplay', ResultDisplay::AtEnd->value)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertRedirect(route('quiz.create.questions'));

        $this->assertSame('Architecture Web', session('current_quiz.title'));
        $this->assertTrue(session('current_quiz.settings.teacherControl'));

        // 2. Step 2: Add and configure questions, verify navigating back preserves work
        Livewire::test('pages::quiz.create-questions')
            ->call('addQuestion', QuestionType::MultipleChoice->value)
            ->set('questions.0.prompt', 'Quel code HTTP correspond à WebSocket Upgrade ?')
            ->set('questions.0.points', 2)
            ->set('questions.0.answers.0.text', '101')
            ->set('questions.0.answers.1.text', '200')
            ->call('addAnswer')
            ->set('questions.0.answers.2.text', '404')
            ->call('removeAnswer', 2)
            ->call('addQuestion', QuestionType::TrueFalse->value)
            ->set('questions.1.prompt', 'WebSocket permet une communication bidirectionnelle.')
            ->set('questions.1.points', 1)
            ->call('markCorrect', 0)
            ->call('addQuestion', QuestionType::ShortAnswer->value)
            ->set('questions.2.prompt', 'Quel serveur WebSocket utilise ce projet ?')
            ->set('questions.2.points', 3)
            ->assertSet('totalPoints', 6)
            ->call('previousStep')
            ->assertRedirect(route('quiz.create'));

        // Returning to Step 1 keeps the configured values and questions intact
        Livewire::test('pages::quiz.create-settings')
            ->assertSet('title', 'Architecture Web')
            ->assertSet('attempts', 2)
            ->call('nextStep')
            ->assertRedirect(route('quiz.create.questions'));

        // 3. Start the quiz session from Step 2
        $startComponent = Livewire::test('pages::quiz.create-questions')
            ->assertCount('questions', 3)
            ->call('startQuiz')
            ->assertHasNoErrors();

        $quiz = Quiz::query()->firstOrFail();
        $ownerToken = (string) session('new_quiz_owner.token');

        $startComponent->assertRedirect(route('quiz.session', ['code' => $quiz->code]));
        $this->assertNotEmpty($ownerToken);
        $this->assertTrue($quiz->verifyOwnerToken($ownerToken));
        $this->assertNull(session('current_quiz'));
        $this->assertTrue((bool) session("quiz_owner.{$quiz->code}"));

        // 4. Teacher opens the live session as owner and controls navigation
        Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->assertSet('sessionFound', true)
            ->assertSet('isOwner', true)
            ->assertSet('teacherControlled', true)
            ->assertSet('newOwnerToken', $ownerToken)
            ->assertSet('currentQuestion', null)
            ->call('nextQuestion')
            ->assertSet('currentQuestion', 0)
            ->call('nextQuestion')
            ->assertSet('currentQuestion', 1)
            ->call('previousQuestion')
            ->assertSet('currentQuestion', 0)
            ->call('selectQuestion', 2)
            ->assertSet('currentQuestion', 2)
            ->call('showIntroduction')
            ->assertSet('currentQuestion', null)
            ->call('nextQuestion')
            ->assertSet('currentQuestion', 0);

        $this->assertSame(0, $quiz->fresh()->current_question);
        Event::assertDispatchedTimes(QuizUpdated::class, 6);

        // 5. Teacher leaves session and loses browser session (e.g. closes browser / switches device)
        session()->flush();

        // Rejoining the session URL without the session cookie starts as a regular participant
        $rejoined = Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->assertSet('sessionFound', true)
            ->assertSet('isOwner', false)
            ->assertSet('newOwnerToken', '')
            ->assertSet('currentQuestion', 0);

        // While not owner, navigation and finish actions are rejected server-side
        $rejoined->call('nextQuestion')
            ->assertSet('currentQuestion', 0)
            ->call('finishQuiz')
            ->assertSet('finished', false);

        $this->assertSame(0, $quiz->fresh()->current_question);
        $this->assertFalse($quiz->fresh()->isFinished());

        // 6. Teacher reclaims ownership using the saved owner token
        $rejoined->call('claimOwnership', 'wrong-token')
            ->assertReturned(false)
            ->assertSet('isOwner', false)
            ->assertSet('error', 'Jeton propriétaire invalide.');

        $rejoined->call('claimOwnership', $ownerToken)
            ->assertReturned(true)
            ->assertSet('isOwner', true)
            ->assertSet('error', null);

        $this->assertTrue((bool) session("quiz_owner.{$quiz->code}"));

        // 7. Teacher resumes full control and finishes the quiz
        $rejoined->call('nextQuestion')
            ->assertSet('currentQuestion', 1)
            ->call('finishQuiz')
            ->assertSet('finished', true)
            ->assertSet('currentQuestion', null);

        $quiz->refresh();
        $this->assertSame(QuizStatus::Finished, $quiz->status);
        $this->assertNull($quiz->current_question);

        Event::assertDispatched(QuizUpdated::class, function (QuizUpdated $event) use ($quiz): bool {
            return $event->code === $quiz->code
                && $event->status === QuizStatus::Finished->value
                && $event->currentQuestion === null;
        });
    }

    public function test_question_editor_validates_incomplete_questions_before_starting(): void
    {
        // Empty quiz cannot start
        Livewire::test('pages::quiz.create-questions')
            ->call('startQuiz')
            ->assertHasErrors('questions');

        // Missing answer text blocks start and selects the offending question
        Livewire::test('pages::quiz.create-questions')
            ->call('addQuestion', QuestionType::MultipleChoice->value)
            ->set('questions.0.prompt', 'Question valide')
            ->set('questions.0.answers.0.text', 'Réponse A')
            ->set('questions.0.answers.1.text', '   ')
            ->call('startQuiz')
            ->assertHasErrors('questions');

        $this->assertSame(0, Quiz::query()->count());
    }
}
