const LOG_TYPE_LABELS: Record<string, string> = {
    default: 'Система',
    users: 'Пользователи',
    profiles: 'Профили',
    contacts: 'Контакты',
    roles: 'Роли',
    clients: 'Клиенты',
    client_profiles: 'Профиль клиента',
    client_profile_details: 'Характеристики в профиле клиента',
    client_detail_types: 'Типы характеристик',
    tags: 'Теги',
};

const LOG_TYPE_COLORS: Record<string, string> = {
    users: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    roles: 'bg-red-500/10 text-red-400 border-red-500/20',
    clients: 'bg-teal-500/10 text-teal-400 border-teal-500/20',
    tags: 'bg-violet-500/10 text-violet-400 border-violet-500/20',
};

export const getLogTypeLabel = (logName: string | null | undefined): string =>
    LOG_TYPE_LABELS[logName ?? 'default'] ?? (logName ?? 'default');

export const getLogTypeColor = (logName: string | null | undefined): string =>
    LOG_TYPE_COLORS[logName ?? 'default'] ?? 'bg-zinc-700/40 text-zinc-300 border-zinc-600';
