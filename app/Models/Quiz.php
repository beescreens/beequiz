<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Enums\QuizStatus;
use App\Events\QuizUpdated;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class Quiz extends Model
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'code',
        'owner_token_hash',
        'title',
        'description',
        'settings',
        'questions',
        'status',
        'current_question',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'questions' => 'array',
            'status' => QuizStatus::class,
            'current_question' => 'integer',
        ];
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuizResponse::class);
    }

    /** @return array{quiz: self, ownerToken: string} */
    public static function start(array $data): array
    {
        $ownerToken = bin2hex(random_bytes(32));

        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];
        unset($settings['title'], $settings['description'], $settings['questions']);

        $description = trim((string) ($data['description'] ?? ''));

        $quiz = self::query()->create([
            'code' => self::generateUniqueCode(),
            'owner_token_hash' => hash('sha256', $ownerToken),
            'title' => trim((string) ($data['title'] ?? '')) ?: 'Quiz sans titre',
            'description' => $description !== '' ? $description : null,
            'settings' => $settings,
            'questions' => array_values(is_array($data['questions'] ?? null) ? $data['questions'] : []),
            'status' => QuizStatus::Active,
            'current_question' => null,
        ]);

        return [
            'quiz' => $quiz,
            'ownerToken' => $ownerToken,
        ];
    }

    public static function findByCode(string $code): ?self
    {
        $normalized = strtoupper(trim($code));

        if ($normalized === '') {
            return null;
        }

        return self::query()->where('code', $normalized)->first();
    }

    public function verifyOwnerToken(string $token): bool
    {
        $token = trim($token);

        return $token !== '' && hash_equals($this->owner_token_hash, hash('sha256', $token));
    }

    public function isFinished(): bool
    {
        return $this->status === QuizStatus::Finished;
    }

    public function teacherControlled(): bool
    {
        return (bool) ($this->settings['teacherControl'] ?? true);
    }

    /** @return array<int, array<string, mixed>> */
    public function publicQuestions(): array
    {
        $questions = $this->questions ?? [];

        foreach ($questions as &$question) {
            if (! is_array($question['answers'] ?? null)) {
                continue;
            }

            foreach ($question['answers'] as &$answer) {
                if (is_array($answer)) {
                    unset($answer['correct']);
                }
            }
        }

        return $questions;
    }

    /** @return array<int, int|string> */
    public function responsesFor(string $participantId): array
    {
        $stored = $this->responses()
            ->where('participant_id', $participantId)
            ->pluck('answer', 'question_index')
            ->all();

        $questions = $this->questions ?? [];
        $result = [];

        foreach ($stored as $questionIndex => $answer) {
            $type = QuestionType::tryFrom((string) ($questions[$questionIndex]['type'] ?? ''));
            $result[(int) $questionIndex] = $type?->hasChoices() ? (int) $answer : (string) $answer;
        }

        return $result;
    }

    public function submitAnswer(string $participantId, int $questionIndex, int|string $answer): bool
    {
        if ($this->isFinished()) {
            return false;
        }

        $question = $this->questions[$questionIndex] ?? null;

        if (! is_array($question)) {
            return false;
        }

        $type = QuestionType::tryFrom((string) ($question['type'] ?? ''));

        if ($type?->hasChoices()) {
            if (! is_int($answer) && ! ctype_digit((string) $answer)) {
                return false;
            }

            $answerIndex = (int) $answer;

            if (! isset($question['answers'][$answerIndex])) {
                return false;
            }

            $value = (string) $answerIndex;
        } else {
            $value = trim((string) $answer);

            if ($value === '') {
                $this->responses()
                    ->where('participant_id', $participantId)
                    ->where('question_index', $questionIndex)
                    ->delete();

                return true;
            }
        }

        $this->responses()->updateOrCreate(
            [
                'participant_id' => $participantId,
                'question_index' => $questionIndex,
            ],
            [
                'answer' => $value,
            ],
        );

        return true;
    }

    public function goToQuestion(?int $index): void
    {
        if ($this->isFinished()) {
            return;
        }

        $questionCount = count($this->questions ?? []);
        $target = ($index !== null && $index >= 0 && $index < $questionCount) ? $index : null;

        if ($this->current_question === $target) {
            return;
        }

        $this->update(['current_question' => $target]);
        $this->broadcastUpdate();
    }

    public function nextQuestion(): void
    {
        if ($this->isFinished()) {
            return;
        }

        $questionCount = count($this->questions ?? []);

        if ($questionCount === 0) {
            return;
        }

        $next = $this->current_question === null ? 0 : $this->current_question + 1;

        if ($next >= $questionCount) {
            return;
        }

        $this->goToQuestion($next);
    }

    public function previousQuestion(): void
    {
        if ($this->isFinished() || $this->current_question === null) {
            return;
        }

        $previous = $this->current_question <= 0 ? null : $this->current_question - 1;
        $this->goToQuestion($previous);
    }

    public function finish(): void
    {
        if ($this->isFinished()) {
            return;
        }

        $this->update([
            'status' => QuizStatus::Finished,
            'current_question' => null,
        ]);

        $this->broadcastUpdate();
    }

    private function broadcastUpdate(): void
    {
        try {
            QuizUpdated::dispatch($this->code, $this->status->value, $this->current_question);
        } catch (BroadcastException $exception) {
            Log::warning('Impossible de diffuser la mise à jour du quiz.', [
                'code' => $this->code,
                'status' => $this->status->value,
                'current_question' => $this->current_question,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private static function generateUniqueCode(): string
    {
        $maxIndex = strlen(self::CODE_ALPHABET) - 1;

        do {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, $maxIndex)];
            }
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }
}
