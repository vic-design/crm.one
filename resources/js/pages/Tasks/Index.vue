<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import tasks from '@/routes/tasks';
import { BOARD_ORDER, taskStatusMeta } from '@/lib/task-meta';
import type { Task, TaskFilters, TaskStatus } from '@/types/tasks';
import { Plus, Calendar, MessageSquare, User as UserIcon, GripVertical } from 'lucide-vue-next';
import TaskCreateDialog from './Partials/TaskCreateDialog.vue';

const props = defineProps<{
    tasks: Task[];
    filters: TaskFilters;
    availableUsers: { id: number; name: string }[];
    availableClients: { id: number; name: string }[];
    canCreate: boolean;
}>();

const breadcrumbs = [{ title: 'Задачи', href: tasks.index().url }];

const assignee = ref<string>(props.filters.assignee ?? 'all');
const status = ref<string>(props.filters.status ?? '');
const createdFrom = ref<string>(props.filters.created_from ?? '');
const createdTo = ref<string>(props.filters.created_to ?? '');
const includeArchive = ref<boolean>(props.filters.include_archive ?? false);

const boardTasks = ref<Task[]>(props.tasks.map((task) => ({ ...task })));
watch(() => props.tasks, (fresh) => {
    boardTasks.value = fresh.map((task) => ({ ...task }));
});

const applyFilters = () => {
    router.get(tasks.index().url, {
        assignee: assignee.value,
        status: status.value || undefined,
        created_from: createdFrom.value || undefined,
        created_to: createdTo.value || undefined,
        include_archive: includeArchive.value ? 1 : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
};

watch([assignee, status, includeArchive], applyFilters);
let dateTimer: ReturnType<typeof setTimeout>;
watch([createdFrom, createdTo], () => {
    clearTimeout(dateTimer);
    dateTimer = setTimeout(applyFilters, 350);
});

const visibleStatuses = computed<TaskStatus[]>(() =>
    includeArchive.value ? [...BOARD_ORDER, 'archive'] : BOARD_ORDER,
);

const columns = computed(() =>
    visibleStatuses.value
        .filter((columnStatus) => !status.value || columnStatus === status.value)
        .map((columnStatus) => ({
            status: columnStatus,
            meta: taskStatusMeta(columnStatus),
            items: boardTasks.value.filter((task) => task.status === columnStatus),
        })),
);

const createDialogRef = ref<InstanceType<typeof TaskCreateDialog> | null>(null);

const draggingId = ref<number | null>(null);
const dragOverStatus = ref<TaskStatus | null>(null);

const onDragStart = (event: DragEvent, task: Task) => {
    draggingId.value = task.id;
    if (event.dataTransfer) {
        event.dataTransfer.setData('text/plain', String(task.id));
        event.dataTransfer.effectAllowed = 'move';
        const card = (event.currentTarget as HTMLElement).closest('[data-task-card]');
        if (card) event.dataTransfer.setDragImage(card, 24, 24);
    }
};

const onDragEnd = () => {
    draggingId.value = null;
    dragOverStatus.value = null;
};

const onColumnDragOver = (event: DragEvent, columnStatus: TaskStatus) => {
    event.preventDefault();
    if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
    dragOverStatus.value = columnStatus;
};

const onColumnDragLeave = (event: DragEvent, columnStatus: TaskStatus) => {
    const column = event.currentTarget as HTMLElement;
    const next = event.relatedTarget as Node | null;
    if (next && column.contains(next)) return;
    if (dragOverStatus.value === columnStatus) dragOverStatus.value = null;
};

const onDrop = (event: DragEvent, columnStatus: TaskStatus) => {
    event.preventDefault();
    dragOverStatus.value = null;
    draggingId.value = null;

    const taskId = Number(event.dataTransfer?.getData('text/plain'));
    const task = boardTasks.value.find((item) => item.id === taskId);
    if (!task || task.status === columnStatus) return;

    const previousStatus = task.status;
    task.status = columnStatus;

    router.patch(tasks.status.url({ task: task.id }), { status: columnStatus }, {
        preserveScroll: true,
        preserveState: true,
        onError: () => { task.status = previousStatus; },
    });
};

const fmtDate = (value: string | null) =>
    value ? new Date(value).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
</script>

<template>
    <Head title="Задачи" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-bold text-white">Задачи</h1>
                <Button v-if="canCreate" @click="createDialogRef?.openDialog()">
                    <Plus class="mr-2 h-4 w-4" /> Создать
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <select v-model="assignee" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200">
                    <option value="all">Все пользователи</option>
                    <option v-for="user in availableUsers" :key="user.id" :value="String(user.id)">{{ user.name }}</option>
                </select>
                <select v-model="status" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200">
                    <option value="">Все статусы</option>
                    <option v-for="optionStatus in visibleStatuses" :key="optionStatus" :value="optionStatus">{{ taskStatusMeta(optionStatus).label }}</option>
                </select>
                <Input v-model="createdFrom" type="date" class="h-9 w-auto" />
                <span class="text-zinc-500">—</span>
                <Input v-model="createdTo" type="date" class="h-9 w-auto" />
                <label class="flex items-center gap-2 text-sm text-zinc-300">
                    <input type="checkbox" v-model="includeArchive" class="rounded border-zinc-700 bg-zinc-900 text-blue-600" />
                    Архив
                </label>
            </div>

            <div
                class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3"
                :class="columns.length > 6 ? '2xl:grid-cols-7' : '2xl:grid-cols-6'"
            >
                <div
                    v-for="column in columns"
                    :key="column.status"
                    class="flex min-h-55 flex-col rounded-lg border border-zinc-800 border-t-2 bg-zinc-900/50 p-3 transition-colors"
                    :class="[
                        column.meta.column,
                        dragOverStatus === column.status ? 'bg-zinc-800/70 ring-2 ring-blue-500/40' : '',
                    ]"
                    @dragover="onColumnDragOver($event, column.status)"
                    @dragleave="onColumnDragLeave($event, column.status)"
                    @drop="onDrop($event, column.status)"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-200">{{ column.meta.label }}</h2>
                        <span class="text-xs text-zinc-500">{{ column.items.length }}</span>
                    </div>

                    <div class="flex flex-1 flex-col gap-2">
                        <div
                            v-for="task in column.items"
                            :key="task.id"
                            data-task-card
                            class="group rounded-md border border-zinc-800 bg-zinc-950/60 transition-all hover:border-zinc-600"
                            :class="draggingId === task.id ? 'opacity-40' : ''"
                        >
                            <Link :href="tasks.show.url({ task: task.id })" class="block p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-sm font-medium text-zinc-100">{{ task.title }}</div>
                                    <span
                                        v-if="task.can_update"
                                        draggable="true"
                                        class="cursor-grab rounded p-0.5 text-zinc-600 opacity-0 transition-opacity hover:text-zinc-300 group-hover:opacity-100 active:cursor-grabbing"
                                        @dragstart="onDragStart($event, task)"
                                        @dragend="onDragEnd"
                                        @click.prevent
                                    >
                                        <GripVertical class="h-4 w-4" />
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500">
                                    <span class="inline-flex items-center gap-1"><UserIcon class="h-3 w-3" />{{ task.assignee?.name ?? '—' }}</span>
                                    <span class="inline-flex items-center gap-1"><Calendar class="h-3 w-3" />{{ fmtDate(task.deadline) }}</span>
                                    <span class="inline-flex items-center gap-1"><MessageSquare class="h-3 w-3" />{{ task.comments_count ?? 0 }}</span>
                                </div>
                            </Link>
                        </div>

                        <div
                            v-if="!column.items.length"
                            class="flex flex-1 items-center justify-center rounded-md border border-dashed border-zinc-800 py-6 text-xs text-zinc-600"
                        >
                            {{ draggingId ? 'Отпустите здесь' : 'Пусто' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <TaskCreateDialog
            ref="createDialogRef"
            :available-users="availableUsers"
            :available-clients="availableClients"
        />
    </AppLayout>
</template>
