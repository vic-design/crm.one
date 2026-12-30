import type { TaskStatus } from '@/types/tasks';

export interface TaskStatusMeta {
    label: string;
    badge: string;
    column: string;
}

export const TASK_STATUS_META: Record<TaskStatus, TaskStatusMeta> = {
    new: { label: 'Новая', badge: 'bg-blue-500/10 text-blue-400 border-blue-500/20', column: 'border-blue-500/40' },
    postponed: { label: 'Отложена', badge: 'bg-zinc-700/40 text-zinc-300 border-zinc-600', column: 'border-zinc-600' },
    rework: { label: 'Возвращена', badge: 'bg-red-500/10 text-red-400 border-red-500/20', column: 'border-red-500/40' },
    in_progress: { label: 'В работе', badge: 'bg-amber-500/10 text-amber-400 border-amber-500/20', column: 'border-amber-500/40' },
    review: { label: 'На проверке', badge: 'bg-violet-500/10 text-violet-400 border-violet-500/20', column: 'border-violet-500/40' },
    done: { label: 'Готова', badge: 'bg-green-500/10 text-green-400 border-green-500/20', column: 'border-green-500/40' },
    archive: { label: 'Архив', badge: 'bg-zinc-800 text-zinc-500 border-zinc-700', column: 'border-zinc-700' },
};

export const BOARD_ORDER: TaskStatus[] = [
    'new',
    'postponed',
    'rework',
    'in_progress',
    'review',
    'done',
];

export const taskStatusMeta = (status: TaskStatus): TaskStatusMeta => TASK_STATUS_META[status];

export const formatMinutes = (minutes: number): string => {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (hours === 0) return `${rest} мин`;
    if (rest === 0) return `${hours} ч`;
    return `${hours} ч ${rest} мин`;
};
