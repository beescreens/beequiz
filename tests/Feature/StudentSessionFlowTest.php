<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentSessionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_join_answer_all_question_types_and_sync_teacher_progress(): void
    {
        $quiz = $this->createQuiz(teacherControl: true);

        // 1. Student joins from the home page modal
        Livewire::test('pages::home')
            ->set('sessionCode', 'ABC')
            ->call('joinSession')
            ->assertHasErrors('sessionCode')
            ->set('sessionCode', strtolower($quiz->code))
            ->call('joinSession')
            ->assertHasNoErrors()
            ->assertRedirect(route('quiz.session', ['code' => $quiz->code]));

        // 2. Student opens session page as non-owner participant
        $student = Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->assertSet('sessionFound', true)
            ->assertSet('isOwner', false)
            ->assertSet('teacherControlled', true)
            ->assertSet('currentQuestion', null)
            ->assertSet('finished', false);

        $participantId = $student->get('participantId');
        $this->assertNotEmpty($participantId);

        // Correct answers must never leak to student component state
        foreach ($student->get('questions') as $question) {
            foreach ($question['answers'] as $answer) {
                $this->assertArrayNotHasKey('correct', $answer);
            }
        }

        // 3. Student cannot advance questions or finish quiz under teacherControl
        $student->call('nextQuestion')
            ->assertSet('currentQuestion', null)
            ->call('selectQuestion', 0)
            ->assertSet('currentQuestion', null)
            ->call('finishQuiz')
            ->assertSet('finished', false);

        // 4. Teacher moves to Q0 (MultipleChoice) -> student syncs and answers
        $quiz->nextQuestion();

        $student->call('refreshSession')
            ->assertSet('currentQuestion', 0)
            ->call('selectAnswer', 0, 1)
            ->assertSet('responses.0', 1);

        // 5. Teacher moves to Q1 (TrueFalse) -> student syncs, previous response stays intact
        $quiz->nextQuestion();

        $student->call('refreshSession')
            ->assertSet('currentQuestion', 1)
            ->assertSet('responses.0', 1)
            ->call('selectAnswer', 1, 0)
            ->assertSet('responses.1', 0);

        // 6. Teacher moves to Q2 (ShortAnswer) and Q3 (OpenEnded) -> student submits text responses
        $quiz->nextQuestion();
        $student->call('refreshSession')
            ->assertSet('currentQuestion', 2)
            ->set('responses.2', '443');

        $quiz->nextQuestion();
        $student->call('refreshSession')
            ->assertSet('currentQuestion', 3)
            ->set('responses.3', 'Permet le chiffrement de bout en bout.');

        $this->assertSame([
            0 => 1,
            1 => 0,
            2 => '443',
            3 => 'Permet le chiffrement de bout en bout.',
        ], $quiz->responsesFor($participantId));

        // 7. Teacher finishes quiz -> student syncs and can no longer submit or alter answers
        $quiz->finish();

        $student->call('refreshSession')
            ->assertSet('finished', true)
            ->assertSet('currentQuestion', null)
            ->call('selectAnswer', 0, 0);

        $this->assertSame(1, $quiz->responsesFor($participantId)[0]);
    }

    public function test_multiple_students_submit_concurrently_without_overwriting_each_other(): void
    {
        $quiz = $this->createQuiz(teacherControl: true);
        $quiz->goToQuestion(0);

        // Student A joins and answers Q0 and Q2
        session()->flush();
        $studentA = Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->call('selectAnswer', 0, 0)
            ->set('responses.2', 'Réponse Alice');
        $aliceId = $studentA->get('participantId');

        // Student B joins in an isolated session and answers Q0 and Q2 differently
        session()->flush();
        $studentB = Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->call('selectAnswer', 0, 1)
            ->set('responses.2', 'Réponse Bob');
        $bobId = $studentB->get('participantId');

        $this->assertNotSame($aliceId, $bobId);
        $this->assertDatabaseCount('quiz_responses', 4);
        $this->assertSame([0 => 0, 2 => 'Réponse Alice'], $quiz->responsesFor($aliceId));
        $this->assertSame([0 => 1, 2 => 'Réponse Bob'], $quiz->responsesFor($bobId));

        // Reloading as Student A restores only Student A's responses
        session()->flush();
        session()->put('quiz_participant_id', $aliceId);

        Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->assertSet('responses', [0 => 0, 2 => 'Réponse Alice']);
    }

    public function test_student_navigates_independently_when_teacher_control_is_disabled(): void
    {
        $quiz = $this->createQuiz(teacherControl: false);

        $student = Livewire::test('pages::quiz.session', ['code' => $quiz->code])
            ->assertSet('teacherControlled', false)
            ->assertSet('isOwner', false)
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
            ->call('selectQuestion', 1)
            ->assertSet('currentQuestion', 1);

        // Refreshing session in self-paced mode must not overwrite student's local question index
        $student->call('refreshSession')
            ->assertSet('currentQuestion', 1);

        // Student still cannot finish the quiz
        $student->call('finishQuiz')
            ->assertSet('finished', false);

        // When teacher finishes the quiz, student is locked out on refresh
        $quiz->finish();

        $student->call('refreshSession')
            ->assertSet('finished', true)
            ->assertSet('currentQuestion', null);
    }

    public function test_student_sees_errors_for_invalid_or_missing_session_codes(): void
    {
        Livewire::test('pages::quiz.session')
            ->assertSet('sessionFound', false)
            ->set('joinCode', '123')
            ->call('joinSession')
            ->assertSet('error', 'Le code doit contenir 6 caractères.')
            ->set('joinCode', 'ZZZZZZ')
            ->call('joinSession')
            ->assertSet('error', 'Aucune session ne correspond à ce code.');

        Livewire::test('pages::quiz.session', ['code' => 'ZZZZZZ'])
            ->assertSet('sessionFound', false)
            ->assertSet('error', 'Session introuvable. Vérifiez le code et réessayez.');
    }

    private function createQuiz(bool $teacherControl): Quiz
    {
        return Quiz::start([
            'title' => 'Sécurité Web',
            'description' => 'Quiz de test multi-utilisateurs',
            'settings' => [
                'teacherControl' => $teacherControl,
                'duration' => '60',
                'attempts' => 1,
                'questionOrder' => 'defined',
                'resultDisplay' => 'after_each',
            ],
            'questions' => [
                [
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => 'Quel protocole chiffre les échanges WebSocket ?',
                    'points' => 2,
                    'answers' => [
                        ['text' => 'WSS', 'correct' => true],
                        ['text' => 'WS', 'correct' => false],
                    ],
                ],
                [
                    'type' => QuestionType::TrueFalse->value,
                    'prompt' => 'HTTPS utilise TLS.',
                    'points' => 1,
                    'answers' => [
                        ['text' => 'Vrai', 'correct' => true],
                        ['text' => 'Faux', 'correct' => false],
                    ],
                ],
                [
                    'type' => QuestionType::ShortAnswer->value,
                    'prompt' => 'Port HTTPS par défaut ?',
                    'points' => 1,
                    'answers' => [],
                ],
                [
                    'type' => QuestionType::OpenEnded->value,
                    'prompt' => 'Expliquez l’intérêt de TLS.',
                    'points' => 2,
                    'answers' => [],
                ],
            ],
        ])['quiz'];
    }
}
