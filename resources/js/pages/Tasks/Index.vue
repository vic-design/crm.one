<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import tasks from '@/routes/tasks';
import { BOARD_ORDER, taskStatusMeta } from '@/lib/task-meta';
import type { Task, TaskFilters, TaskStatus } from '@/types/tasks';
import { Plus, Calendar, MessageSquare, User as UserIcon } from 'lucide-vue-next';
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

const columns = computed(() =>
    BOARD_ORDER
        .filter((columnStatus) => !status.value || columnStatus === status.value)
        .map((columnStatus) => ({
            status: columnStatus,
            meta: taskStatusMeta(columnStatus),
            items: props.tasks.filter((task) => task.status === columnStatus),
        })),
);

const createDialogRef = ref<InstanceType<typeof TaskCreateDialog> | null>(null);

const onDragStart = (event: DragEvent, task: Task) => {
    event.dataTransfer?.setData('text/plain', String(task.id));
};

const onDrop = (event: DragEvent, columnStatus: TaskStatus) => {
    event.preventDefault();
    const taskId = Number(event.dataTransfer?.getData('text/plain'));
    const task = props.tasks.find((item) => item.id === taskId);
    if (!task || task.status === columnStatus) return;

    router.patch(tasks.status.url({ task: task.id }), { status: columnStatus }, {
        preserveScroll: true,
        preserveState: true,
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
                    <option v-for="columnStatus in BOARD_ORDER" :key="columnStatus" :value="columnStatus">{{ taskStatusMeta(columnStatus).label }}</option>
                </select>
                <Input v-model="createdFrom" type="date" class="h-9 w-auto" />
                <span class="text-zinc-500">—</span>
                <Input v-model="createdTo" type="date" class="h-9 w-auto" />
                <label class="flex items-center gap-2 text-sm text-zinc-300">
                    <input type="checkbox" v-model="includeArchive" class="rounded border-zinc-700 bg-zinc-900 text-blue-600" />
                    Архив
                </label>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6">
                <div
                    v-for="column in columns"
                    :key="column.status"
                    class="flex min-h-50 flex-col rounded-lg border-t-2 bg-zinc-900/50 p-3"
                    :class="column.meta.column"
                    @dragover.prevent
                    @drop="onDrop($event, column.status)"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-200">{{ column.meta.label }}</h2>
                        <span class="text-xs text-zinc-500">{{ column.items.length }}</span>
                    </div>

                    <div class="flex flex-col gap-2">
                        <Link
                            v-for="task in column.items"
                            :key="task.id"
                            :href="tasks.show.url({ task: task.id })"
                            draggable="true"
                            class="cursor-grab rounded-md border border-zinc-800 bg-zinc-950/60 p-3 transition-colors hover:border-zinc-600"
                            @dragstart="onDragStart($event, task)"
                        >
                            <div class="text-sm font-medium text-zinc-100">{{ task.title }}</div>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500">
                                <span class="inline-flex items-center gap-1"><UserIcon class="h-3 w-3" />{{ task.assignee?.name ?? '—' }}</span>
                                <span class="inline-flex items-center gap-1"><Calendar class="h-3 w-3" />{{ fmtDate(task.deadline) }}</span>
                                <span class="inline-flex items-center gap-1"><MessageSquare class="h-3 w-3" />{{ task.comments_count ?? 0 }}</span>
                            </div>
                        </Link>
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
