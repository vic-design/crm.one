import { LogChange } from '@/types/activity-log';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}

/**
 * Форматирует дату в читаемый русский формат
 */
export function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Форматирует любое значение для отображения в логах
 */
export function formatLogValue(value: any): string {
    if (value === null) return '<null>';
    if (value === undefined) return '<undefined>';
    if (typeof value === 'object') return JSON.stringify(value);
    return String(value);
}

/**
 * Приводит данные лога (Spatie или ручные) к единому виду: массив изменений.
 * Поддерживает:
 *  - Spatie: { attributes: {...}, old: {...} }
 *  - Ручной: { old: [...], new: [...] }
 *  - Плоский: { bio: "new value" }
 */
export function getLogChanges(log: any): LogChange[] {
    const source = log?.attribute_changes ?? log?.properties;
    if (!source || typeof source !== 'object') return [];

    // Определяем, есть ли вложенная структура
    const hasNested = 'attributes' in source || 'new' in source || 'old' in source;

    const newValues = hasNested
        ? (source.attributes ?? source.new ?? {})
        : source;
    const oldValues = hasNested ? (source.old ?? {}) : {};

    const keys = new Set([...Object.keys(oldValues), ...Object.keys(newValues)]);
    const changes: LogChange[] = [];

    keys.forEach((key) => {
        const oldValue = oldValues[key];
        const newValue = newValues[key];

        // Пропускаем, если значение не изменилось
        if (JSON.stringify(oldValue) === JSON.stringify(newValue)) return;

        changes.push({ key, oldValue, newValue });
    });

    return changes;
}
