<?php

namespace App\Enums;

enum ClientType: string
{
    case INDIVIDUAL = 'individual';
    case LEGAL = 'legal';
    case EMPLOYEE = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'Физическое лицо',
            self::LEGAL => 'Организация',
            self::EMPLOYEE => 'Сотрудник',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'user',
            self::LEGAL => 'building-2',
            self::EMPLOYEE => 'briefcase',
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
