<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case OpenEnded = 'open_ended';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Choix multiple',
            self::TrueFalse => 'Vrai ou faux',
            self::ShortAnswer => 'Réponse courte',
            self::OpenEnded => 'Question ouverte',
        };
    }

    public function hasChoices(): bool
    {
        return match ($this) {
            self::MultipleChoice, self::TrueFalse => true,
            self::ShortAnswer, self::OpenEnded => false,
        };
    }

    /** @return array<int, array{text: string, correct: bool}> */
    public function defaultAnswers(): array
    {
        return match ($this) {
            self::MultipleChoice => [
                ['text' => '', 'correct' => true],
                ['text' => '', 'correct' => false],
            ],
            self::TrueFalse => [
                ['text' => 'Vrai', 'correct' => true],
                ['text' => 'Faux', 'correct' => false],
            ],
            self::ShortAnswer, self::OpenEnded => [],
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(
            array_map(static fn (self $case): string => $case->value, self::cases()),
            array_map(static fn (self $case): string => $case->label(), self::cases()),
        );
    }
}
