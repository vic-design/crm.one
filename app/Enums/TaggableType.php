<?php

namespace App\Enums;

enum TaggableType: string
{
    case USER = 'user';
    case CLIENT = 'client';

    public function label(): string
    {
        return match ($this) {
            self::USER => 'Пользователи',
            self::CLIENT => 'Клиенты',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->toArray();
    }
}
