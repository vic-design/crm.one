/**
 * Тип контакта
 */
export type ContactType = 'phone' | 'telegram' | 'whatsapp' | 'skype' | 'other';

/**
 * Метаданные типа контакта
 */
export interface ContactTypeInfo {
    value: ContactType;
    label: string;
    placeholder: string;
    needsDescription: boolean;
}

/**
 * Контакт
 */
export interface Contact {
    id?: number;
    contactable_id?: number;
    contactable_type?: string;
    type: ContactType;
    value: string;
    description: string | null;
    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

/**
 * Данные для создания нового контакта в форме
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
