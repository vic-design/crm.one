import type { Contact } from './contacts';
import { Tag } from './tags';

/**
 * Тип клиента (соответствует App\Enums\ClientType)
 */
export type ClientType = 'individual' | 'legal' | 'employee';

/**
 * Роль менеджера в pivot (соответствует App\Enums\ClientUserRole)
 */
export type ClientUserRole = 'creator' | 'owner' | 'observer';

/**
 * Область применимости типа характеристики (соответствует App\Enums\ClientDetailTypeScope)
 */
export type ClientDetailTypeScope = 'individual' | 'legal' | 'employee' | 'both';

/**
 * Справочник типов характеристик клиента
 * (например: "ИНН", "Должность", "Серия паспорта")
 */
export interface ClientDetailType {
    id: number;
    name: string;
    client_type: ClientDetailTypeScope;
    is_system: boolean;
    created_at: string;
    updated_at: string;
}

/**
 * Значение одной характеристики клиента (EAV-запись)
 */
export interface ClientProfileDetail {
    id: number;
    client_profile_id: number;
    client_detail_type_id: number | null;
    custom_type_name: string | null;
    value: string;
    details: string | null;
    type?: ClientDetailType | null;
    created_at: string;
    updated_at: string;
}

/**
 * Профиль клиента
 */
export interface ClientProfile {
    id: number;
    client_id: number;
    bio: string | null;
    created_at: string;
    updated_at: string;
    /** Связи — зависят от ->load() */
    details?: ClientProfileDetail[];
    contacts?: Contact[];
}

/**
 * Менеджер клиента (с pivot role)
 */
export interface ClientManager {
    id: number;
    name: string;
    email: string;
    pivot: {
        role: ClientUserRole;
        client_id: number;
        user_id: number
    };
}

export interface ClientRelative {
    id: number;
    name: string;
    type: ClientType;
    parent_id: number | null;
    can_view: boolean;
}

/**
 * Клиент (основная сущность)
 */
export interface Client {
    id: number;
    name: string;
    type: ClientType;
    parent_id: number | null;
    is_active: boolean;
    avatar_url: string | null;
    created_at: string;
    updated_at: string;
    deleted_at: string | null;
    /** Связи — зависят от ->load() */
    profile?: ClientProfile | null;
    parent?: ClientRelative | null;
    children?: ClientRelative[];
    managers?: ClientManager[];
    tags?: Tag[];
}

/**
 * Фильтры для списка клиентов
 */
export interface ClientFilters {
    search?: string;
    type?: ClientType;
    manager_id?: number;
    tags?: number[];
    sort?: string;
    direction?: 'asc' | 'desc';
    per_page?: number;
}

/**
 * Ответ пагинации списка клиентов
 */
export interface ClientListResponse {
    data: Client[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    per_page: number;
    current_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

/**
 * Плоская запись менеджера из editData — одна на человека
 */
export interface ClientManagerItem {
    id: number;
    name: string;
    role: ClientUserRole;
    is_owner: boolean;
}

/**
 * Ответ clients.edit-data
*/
export interface ClientEditData {
    profile: ClientProfile | null;
    managers: ClientManagerItem[];
    effective_owner_id: number | null;
    can_manage_managers: boolean;
    can_edit_creator: boolean;
    tag_ids: number[];
}

export interface ClientComment {
    id: number;
    body: string;
    created_at: string;
    author: { id: number; name: string };
    can_delete: boolean;
    reply_to_name: string | null;
    replies: ClientComment[];
}

export interface ClientAttachment {
    id: number;
    name: string;
    size: number;
    mime: string | null;
    url: string;
    created_at: string;
    can_delete: boolean;
}
