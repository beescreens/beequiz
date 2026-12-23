<?php

namespace App\Enums;

enum ResultDisplay: string
{
    case AfterEach = 'after_each';
    case AtEnd = 'at_end';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::AfterEach => 'Après chaque question',
            self::AtEnd => 'À la fin du quiz',
            self::Hidden => 'Ne pas afficher',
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
