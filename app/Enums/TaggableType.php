<?php

namespace App\Enums;

use Illuminate\Database\Eloquent\Model;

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

    /**
     * Name of the relation for Tag
     */
    public function relation(): string
    {
        return $this->value . 's';
    }

    /**
     * Elements subscription
     */
    public function subtitle(Model $item): ?string
    {
        return match ($this) {
            self::USER => $item->email,
            self::CLIENT => $item->type?->label(),
        };
    }
}
