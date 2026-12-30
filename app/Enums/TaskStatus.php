<?php

namespace App\Enums;

enum TaskStatus: string
{
    case NEW = 'new';
    case POSTPONED = 'postponed';
    case REWORK = 'rework';
    case IN_PROGRESS = 'in_progress';
    case REVIEW = 'review';
    case DONE = 'done';
    case ARCHIVE = 'archive';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'Новая',
            self::POSTPONED => 'Отложена',
            self::REWORK => 'Возвращена на доработку',
            self::IN_PROGRESS => 'В работе',
            self::REVIEW => 'На проверке',
            self::DONE => 'Готова',
            self::ARCHIVE => 'Архив',
        };
    }

    /**
     * Порядок колонок доски (архив не показывается).
     */
    public static function boardOrder(): array
    {
        return [
            self::NEW,
            self::POSTPONED,
            self::REWORK,
            self::IN_PROGRESS,
            self::REVIEW,
            self::DONE,
        ];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
