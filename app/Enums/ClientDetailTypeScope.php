<?php

namespace App\Enums;

enum ClientDetailTypeScope: string
{
    case INDIVIDUAL = 'individual';
    case LEGAL = 'legal';
    case EMPLOYEE = 'employee';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'Физическое лицо',
            self::LEGAL => 'Организация',
            self::EMPLOYEE => 'Сотрудник',
            self::BOTH => 'Все типы',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->toArray();
    }
}
