export interface LogChange {
    key: string;
    oldValue: any;
    newValue: any;
}

export interface DateRange {
    from: string;
    to: string;
}

export interface ActivityLogCauser {
    id: number;
    name: string;
}

export interface ActivityLogEntry {
    id: number;
    log_name: string | null;
    description: string;
    subject_type: string | null;
    subject_id: number | null;
    causer_type: string | null;
    causer_id: number | null;
    properties: Record<string, any>;
    created_at: string;
    updated_at: string;
    causer?: ActivityLogCauser | null;
    subject?: { id: number; name?: string } | null;
}

export interface ActivityLogChange {
    key: string;
    oldValue?: unknown;
    newValue?: unknown;
}

export interface ActivityLogFilters {
    from?: string | null;
    to?: string | null;
    type?: string | null;
    per_page?: number;
}

export interface ActivityLogListResponse {
    data: ActivityLogEntry[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}
