<?php

namespace App\Enums;

enum ClientUserRole: string
{
    case CREATOR = 'creator';
    case OWNER = 'owner';
    case OBSERVER = 'observer';

    public function label(): string
    {
        return match ($this) {
            self::CREATOR => 'Создатель',
            self::OWNER => 'Основной менеджер',
            self::OBSERVER => 'Наблюдатель',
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
