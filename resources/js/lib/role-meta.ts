const ROLE_BADGES: Record<string, string> = {
    admin: 'bg-red-500/15 text-red-300 border-red-500/30',
    manager: 'bg-blue-500/15 text-blue-300 border-blue-500/30',
};

export const roleBadge = (name: string): string =>
    ROLE_BADGES[name] ?? 'bg-zinc-700/40 text-zinc-300 border-zinc-600';
