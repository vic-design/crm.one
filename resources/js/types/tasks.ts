export type TaskStatus =
    | 'new'
    | 'postponed'
    | 'rework'
    | 'in_progress'
    | 'review'
    | 'done'
    | 'archive';

export interface TaskUser {
    id: number;
    name: string;
}

export interface TaskClient {
    id: number;
    name: string;
    type: string;
    can_view?: boolean;
}

export interface Task {
    id: number;
    title: string;
    description: string | null;
    status: TaskStatus;
    is_active: boolean;
    creator_id: number | null;
    creator_name: string;
    assignee_id: number | null;
    assigned_at: string | null;
    deadline: string | null;
    created_at: string;
    updated_at: string;
    assignee?: TaskUser | null;
    creator?: TaskUser | null;
    observers?: TaskUser[];
    clients?: TaskClient[];
    comments_count?: number;
    can_update?: boolean;
}

export interface TaskComment {
    id: number;
    body: string;
    reply_to_id: number | null;
    created_at: string;
    author: TaskUser;
    can_delete: boolean;
    can_edit: boolean;
}

export interface TaskWorklog {
    id: number;
    date: string;
    minutes: number;
    description: string;
    author: TaskUser;
    can_delete: boolean;
    can_edit: boolean;
}

export interface TaskAttachment {
    id: number;
    name: string;
    size: number;
    mime: string | null;
    url: string;
    created_at: string;
    can_delete: boolean;
}

export interface TaskFilters {
    assignee?: string;
    status?: TaskStatus | '';
    created_from?: string | null;
    created_to?: string | null;
    include_archive?: boolean;
}
