<?php

namespace App\Enums;

enum ContactType: string
{
    case PHONE = 'phone';
    case TELEGRAM = 'telegram';
    case WHATSAPP = 'whatsapp';
    case SKYPE = 'skype';
    case OTHER = 'other';

    /**
     * Summary of label
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::PHONE => 'Телефон',
            self::TELEGRAM => 'Telegram',
            self::WHATSAPP => 'WhatsApp',
            self::SKYPE => 'Skype',
            self::OTHER => 'Другое',
        };
    }

    /**
     * Summary of needsDescription
     * @return bool
     */
    public function needsDescription(): bool
    {
        return $this === self::OTHER;
    }

    /**
     * Summary of valuePlaceholder
     * @return string
     */
    public function valuePlaceholder(): string
    {
        return match ($this) {
            self::PHONE => '+7 (999) 000-00-00',
            self::TELEGRAM => '@username',
            self::WHATSAPP => '+7 (999) 000-00-00',
            self::SKYPE => 'username',
            self::OTHER => 'Значение',
        };
    }

    /**
     * Возвращает все значения enum для использования в миграциях и валидации
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Возвращает массив [value => label] для UI
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }

    /**
     * Возвращает полный массив объектов с метаданными для фронтенда
     * @return array<int, array{value: string, label: string, placeholder: string, needsDescription: bool}>
     */
    public static function all(): array
    {
        return collect(self::cases())
            ->map(fn (self $case) => [
                'value' => $case->value,
                'label' => $case->label(),
                'placeholder' => $case->valuePlaceholder(),
                'needsDescription' => $case->needsDescription(),
            ])
            ->toArray();
    }
}
