<?php

namespace App\Enums;

enum QuestionDuration: string
{
    case NoLimit = 'no_limit';
    case OneMinute = '60';
    case TwoMinutes = '120';
    case FiveMinutes = '300';

    public function label(): string
    {
        return match ($this) {
            self::NoLimit => 'Sans limite',
            self::OneMinute => '1 minute',
            self::TwoMinutes => '2 minutes',
            self::FiveMinutes => '5 minutes',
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
