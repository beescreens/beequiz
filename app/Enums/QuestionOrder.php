<?php

namespace App\Enums;

enum QuestionOrder: string
{
    case Defined = 'defined';
    case Random = 'random';

    public function label(): string
    {
        return match ($this) {
            self::Defined => 'Ordre défini',
            self::Random => 'Aléatoire',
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
