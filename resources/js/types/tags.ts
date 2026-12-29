import * as userRoutes from '@/routes/management/users';
import * as clientRoutes from '@/routes/clients';


export interface Tag {
    id: number;
    name: string;
    slug: string;
    color: string;
    created_at: string;
    updated_at: string;
    total_usage_count?: number;
}

export interface TagFilters {
    search?: string;
    sort?: string;
    direction?: 'asc' | 'desc';
    per_page?: number;
}

export interface TagListResponse {
    data: Tag[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    per_page: number;
    current_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export const TAGGABLE_TYPES = {
    USER: 'user',
    CLIENT: 'client',
} as const;

export type TaggableType = typeof TAGGABLE_TYPES[keyof typeof TAGGABLE_TYPES];

export interface TaggableTypeInfo {
    value: TaggableType;
    label: string;
}

export const TAGGABLE_ROUTE_MODULES: Record<string, any> = {
    user: userRoutes,
    client: clientRoutes,
};
