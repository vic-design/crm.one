/**
 * Тип контакта (соответствует App\Enums\ContactType)
 */
export type ContactType = 'phone' | 'telegram' | 'whatsapp' | 'skype' | 'other';

/**
 * Метаданные типа контакта (приходят с бэкенда через ContactType::all())
 */
export interface ContactTypeInfo {
    value: ContactType;
    label: string;
    placeholder: string;
    needsDescription: boolean;
}

/**
 * Контакт (полиморфная сущность, запись из БД)
 */
export interface Contact {
    id: number;
    contactable_id: number;
    contactable_type: string;
    type: ContactType;
    value: string;
    description: string | null;
    created_at: string;
    updated_at: string;
}

/**
 * Данные контакта для формы
 */
export interface ContactFormData {
    type: ContactType;
    value: string;
    description: string;
}

/**
 * Фабрика пустого контакта для форм
 */
export const createEmptyContact = (): ContactFormData => ({
    type: 'phone',
    value: '',
    description: '',
});
