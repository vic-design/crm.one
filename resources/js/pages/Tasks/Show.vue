<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';
import ObserverManager from '@/components/clients/ObserverManager.vue';
import RichText from '@/components/RichText.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import tasks from '@/routes/tasks';
import { taskStatusMeta, formatMinutes, TASK_STATUS_META } from '@/lib/task-meta';
import { attachmentKind } from '@/lib/file-meta';
import type { Task, TaskComment, TaskWorklog, TaskAttachment, TaskStatus } from '@/types/tasks';
import {
    ArrowLeft, Trash2, Eye, EyeOff, Pencil, Check, X,
    MessageSquare, Clock, Paperclip, Upload, Lock,
} from 'lucide-vue-next';

const props = defineProps<{
    task: Task;
    clients: { id: number; name: string; type: string; can_view: boolean }[];
    comments: TaskComment[];
    worklogs: TaskWorklog[];
    attachments: TaskAttachment[];
    availableUsers: { id: number; name: string }[];
    availableClients: { id: number; name: string }[];
    canUpdate: boolean;
    canDelete: boolean;
    canChangeAssignee: boolean;
    canAttach: boolean;
    canManageObservers: boolean;
    isObserving: boolean;
}>();

const breadcrumbs = [
    { title: 'Задачи', href: tasks.index().url },
    { title: props.task.title, href: tasks.show.url({ task: props.task.id }) },
];

const page = usePage();
const pageErrors = computed(() => ((page.props as any).errors ?? {}) as Record<string, string | undefined>);

const patchTask = (overrides: Record<string, unknown>, options: { onSuccess?: () => void } = {}) => {
    router.patch(tasks.update.url({ task: props.task.id }), {
        title: props.task.title,
        description: props.task.description,
        deadline: props.task.deadline ? props.task.deadline.slice(0, 10) : null,
        is_active: props.task.is_active,
        client_ids: props.clients.map((client) => client.id),
        ...overrides,
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: options.onSuccess,
    });
};

// Инлайн: название
const editingTitle = ref(false);
const titleDraft = ref('');
const startTitleEdit = () => { titleDraft.value = props.task.title; editingTitle.value = true; };
const saveTitle = () => {
    if (!titleDraft.value.trim()) return;
    patchTask({ title: titleDraft.value.trim() }, { onSuccess: () => { editingTitle.value = false; } });
};

// Инлайн: описание
const editingDescription = ref(false);
const descriptionDraft = ref('');
const startDescriptionEdit = () => { descriptionDraft.value = props.task.description ?? ''; editingDescription.value = true; };
const saveDescription = () => {
    patchTask({ description: descriptionDraft.value }, { onSuccess: () => { editingDescription.value = false; } });
};

// Инлайн: дедлайн
const editingDeadline = ref(false);
const deadlineDraft = ref('');
const startDeadlineEdit = () => {
    deadlineDraft.value = props.task.deadline ? props.task.deadline.slice(0, 10) : '';
    editingDeadline.value = true;
};
const saveDeadline = () => {
    patchTask({ deadline: deadlineDraft.value || null }, { onSuccess: () => { editingDeadline.value = false; } });
};

// Инлайн: клиенты
const editingClients = ref(false);
const clientDraft = ref<number[]>([]);
const clientSearch = ref('');
const clientOptions = computed(() => {
    const map = new Map<number, { id: number; name: string }>();
    props.availableClients.forEach((client) => map.set(client.id, client));
    props.clients.forEach((client) => map.set(client.id, client));
    return [...map.values()].filter((client) =>
        client.name.toLowerCase().includes(clientSearch.value.toLowerCase()),
    );
});
const startClientsEdit = () => {
    clientDraft.value = props.clients.map((client) => client.id);
    clientSearch.value = '';
    editingClients.value = true;
};
const toggleClientDraft = (clientId: number) => {
    clientDraft.value = clientDraft.value.includes(clientId)
        ? clientDraft.value.filter((id) => id !== clientId)
        : [...clientDraft.value, clientId];
};
const saveClients = () => {
    patchTask({ client_ids: clientDraft.value }, { onSuccess: () => { editingClients.value = false; } });
};

// Инлайн: наблюдатели
const editingObservers = ref(false);
const observerDraft = ref<number[]>([]);
const observerExcludeIds = computed(() =>
    [props.task.creator_id, props.task.assignee_id].filter((id): id is number => id != null),
);
const startObserversEdit = () => {
    observerDraft.value = (props.task.observers ?? []).map((observer) => observer.id);
    editingObservers.value = true;
};
const saveObservers = () => {
    router.patch(tasks.observers.url({ task: props.task.id }), { observers: observerDraft.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { editingObservers.value = false; },
    });
};

// Статус / исполнитель / активность / наблюдение
const userOptions = computed(() => props.availableUsers.map((user) => ({ value: user.id, label: user.name })));
const statusOptions = computed(() =>
    (Object.keys(TASK_STATUS_META) as TaskStatus[]).map((value) => ({ value, label: TASK_STATUS_META[value].label })),
);
const assigneeId = ref<number | null>(props.task.assignee_id);
const changeAssignee = (value: number | null) => {
    if (value === null || value === props.task.assignee_id) return;
    router.patch(tasks.assignee.url({ task: props.task.id }), { assignee_id: value }, { preserveScroll: true });
};
const changeStatus = (value: TaskStatus | null) => {
    if (!value || value === props.task.status) return;
    router.patch(tasks.status.url({ task: props.task.id }), { status: value }, { preserveScroll: true });
};
const toggleActive = () => patchTask({ is_active: !props.task.is_active });
const toggleObserve = () => {
    if (props.isObserving) router.delete(tasks.unobserve.url({ task: props.task.id }), { preserveScroll: true });
    else router.post(tasks.observe.url({ task: props.task.id }), {}, { preserveScroll: true });
};

const confirmingDelete = ref(false);
const deleteTask = () => router.delete(tasks.destroy.url({ task: props.task.id }));

// Комментарии: создание / ответ / инлайн-правка / удаление
const replyTo = ref<number | null>(null);
const deletingCommentId = ref<number | null>(null);
const editingCommentId = ref<number | null>(null);
const commentDraft = ref('');
const commentForm = useForm({ body: '', reply_to_id: null as number | null });
const submitComment = () => {
    commentForm.reply_to_id = replyTo.value;
    commentForm.post(`/tasks/${props.task.id}/comments`, {
        preserveScroll: true,
        onSuccess: () => { commentForm.reset('body'); replyTo.value = null; },
    });
};
const startCommentEdit = (comment: TaskComment) => {
    commentDraft.value = comment.body;
    editingCommentId.value = comment.id;
};
const saveCommentEdit = (id: number) => {
    router.patch(`/task-comments/${id}`, { body: commentDraft.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { editingCommentId.value = null; },
    });
};
const deleteComment = (id: number) => {
    router.delete(`/task-comments/${id}`, { preserveScroll: true });
    deletingCommentId.value = null;
};
const scrollToComment = (id: number) => {
    document.getElementById(`comment-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

// Отчётность: создание / инлайн-правка / удаление
const deletingWorklogId = ref<number | null>(null);
const editingWorklogId = ref<number | null>(null);
const worklogDraft = ref({ minutes: 0, description: '' });
const worklogForm = useForm({
    date: new Date().toISOString().slice(0, 10),
    minutes: 60,
    description: '',
});
const submitWorklog = () => {
    worklogForm.post(`/tasks/${props.task.id}/worklogs`, {
        preserveScroll: true,
        onSuccess: () => worklogForm.reset('description'),
    });
};
const startWorklogEdit = (worklog: TaskWorklog) => {
    worklogDraft.value = { minutes: worklog.minutes, description: worklog.description };
    editingWorklogId.value = worklog.id;
};
const saveWorklogEdit = (id: number) => {
    router.patch(`/task-worklogs/${id}`, {
        minutes: worklogDraft.value.minutes,
        description: worklogDraft.value.description,
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { editingWorklogId.value = null; },
    });
};
const deleteWorklog = (id: number) => {
    router.delete(`/task-worklogs/${id}`, { preserveScroll: true });
    deletingWorklogId.value = null;
};

// Вложения
const deletingAttachmentId = ref<number | null>(null);
const attachForm = useForm({ files: [] as File[] });
const fileInput = ref<HTMLInputElement | null>(null);
const onFiles = (event: Event) => {
    const input = event.target as HTMLInputElement;
    attachForm.files = input.files ? Array.from(input.files) : [];
};
const submitAttachments = () => {
    if (!attachForm.files.length) return;
    attachForm.post(`/tasks/${props.task.id}/attachments`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            attachForm.reset('files');
            if (fileInput.value) fileInput.value.value = '';
        },
    });
};
const deleteAttachment = (id: number) => {
    router.delete(`/task-attachments/${id}`, { preserveScroll: true });
    deletingAttachmentId.value = null;
};

const fmtDateTime = (value: string | null) =>
    value ? new Date(value).toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
const fmtDate = (value: string | null) =>
    value ? new Date(value).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
const fmtSize = (bytes: number) =>
    bytes < 1024 ? `${bytes} Б` : bytes < 1048576 ? `${(bytes / 1024).toFixed(1)} КБ` : `${(bytes / 1048576).toFixed(1)} МБ`;
</script>

<template>
    <Head :title="task.title" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Шапка -->
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <Button variant="outline" size="icon" @click="router.visit(tasks.index().url)"><ArrowLeft class="h-4 w-4" /></Button>

                    <div v-if="!editingTitle" class="flex min-w-0 items-center gap-2">
                        <h1 class="truncate text-2xl font-bold text-zinc-100">{{ task.title }}</h1>
                        <Button v-if="canUpdate" variant="ghost" size="icon" class="h-7 w-7 shrink-0 text-zinc-500 hover:text-zinc-200" @click="startTitleEdit">
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                    <div v-else class="flex w-full max-w-xl items-center gap-2">
                        <Input v-model="titleDraft" class="h-9 text-lg font-semibold" @keyup.enter="saveTitle" @keyup.esc="editingTitle = false" />
                        <Button size="icon" class="h-9 w-9 shrink-0" :disabled="!titleDraft.trim()" @click="saveTitle"><Check class="h-4 w-4" /></Button>
                        <Button variant="outline" size="icon" class="h-9 w-9 shrink-0" @click="editingTitle = false"><X class="h-4 w-4" /></Button>
                    </div>

                    <span class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="taskStatusMeta(task.status).badge">
                        {{ taskStatusMeta(task.status).label }}
                    </span>
                    <span v-if="!task.is_active" class="inline-flex shrink-0 items-center rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-xs text-zinc-400">
                        Неактивна
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Button variant="outline" class="gap-2" @click="toggleObserve">
                        <component :is="isObserving ? EyeOff : Eye" class="h-4 w-4" />
                        {{ isObserving ? 'Не наблюдать' : 'Наблюдать' }}
                    </Button>
                    <Button v-if="canUpdate" variant="outline" @click="toggleActive">
                        {{ task.is_active ? 'Деактивировать' : 'Активировать' }}
                    </Button>
                    <template v-if="canDelete && confirmingDelete">
                        <span class="text-sm text-zinc-400">Удалить задачу?</span>
                        <Button variant="destructive" size="sm" @click="deleteTask">Да</Button>
                        <Button variant="outline" size="sm" @click="confirmingDelete = false">Нет</Button>
                    </template>
                    <Button v-else-if="canDelete" variant="destructive" class="gap-2" @click="confirmingDelete = true">
                        <Trash2 class="h-4 w-4" /> Удалить
                    </Button>
                </div>
            </div>
            <InputError :message="pageErrors.title" />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <!-- Описание -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-zinc-100">Описание</h3>
                            <Button v-if="canUpdate" variant="ghost" size="sm" class="gap-1" @click="editingDescription ? (editingDescription = false) : startDescriptionEdit()">
                                <Pencil class="h-4 w-4" /> {{ editingDescription ? 'Отмена' : 'Редактировать' }}
                            </Button>
                        </div>
                        <template v-if="editingDescription">
                            <RichTextEditor v-model="descriptionDraft" />
                            <InputError :message="pageErrors.description" />
                            <div class="mt-3 flex justify-end">
                                <Button size="sm" @click="saveDescription">Сохранить</Button>
                            </div>
                        </template>
                        <RichText v-else :html="task.description" />
                    </section>

                    <!-- Комментарии -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                            <MessageSquare class="h-5 w-5 text-zinc-500" /> Комментарии
                            <span class="text-sm font-normal text-zinc-500">({{ comments.length }})</span>
                        </h3>

                        <form class="mb-5 space-y-2" @submit.prevent="submitComment">
                            <div v-if="replyTo" class="flex items-center gap-2 text-xs text-zinc-400">
                                Ответ на комментарий №{{ replyTo }}
                                <button type="button" class="text-zinc-500 hover:text-zinc-200" @click="replyTo = null">отменить</button>
                            </div>
                            <RichTextEditor v-model="commentForm.body" placeholder="Комментарий..." />
                            <InputError :message="commentForm.errors.body" />
                            <div class="flex justify-end">
                                <Button type="submit" size="sm" :disabled="commentForm.processing">Отправить</Button>
                            </div>
                        </form>

                        <div class="space-y-3">
                            <div v-for="comment in comments" :id="`comment-${comment.id}`" :key="comment.id" class="rounded-md border border-zinc-800 bg-zinc-950/40 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-x-2 text-xs text-zinc-500">
                                        <span class="font-medium text-zinc-300">{{ comment.author.name }}</span>
                                        <button v-if="comment.reply_to_id" type="button" class="text-blue-400 hover:underline" @click="scrollToComment(comment.reply_to_id)">
                                            ответ на комментарий №{{ comment.reply_to_id }}
                                        </button>
                                        <span>· {{ fmtDateTime(comment.created_at) }}</span>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <Button variant="ghost" size="sm" class="h-7 text-zinc-400" @click="replyTo = comment.id">Ответить</Button>
                                        <template v-if="deletingCommentId === comment.id">
                                            <span class="text-xs text-zinc-400">Удалить?</span>
                                            <Button variant="destructive" size="sm" @click="deleteComment(comment.id)">Да</Button>
                                            <Button variant="outline" size="sm" @click="deletingCommentId = null">Нет</Button>
                                        </template>
                                        <template v-else-if="editingCommentId !== comment.id">
                                            <Button v-if="comment.can_edit" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-zinc-200" @click="startCommentEdit(comment)">
                                                <Pencil class="h-3.5 w-3.5" />
                                            </Button>
                                            <Button v-if="comment.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deletingCommentId = comment.id">
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </Button>
                                        </template>
                                    </div>
                                </div>

                                <template v-if="editingCommentId === comment.id">
                                    <RichTextEditor v-model="commentDraft" class="mt-2" />
                                    <InputError :message="pageErrors.body" />
                                    <div class="mt-2 flex justify-end gap-2">
                                        <Button variant="outline" size="sm" @click="editingCommentId = null">Отмена</Button>
                                        <Button size="sm" @click="saveCommentEdit(comment.id)">Сохранить</Button>
                                    </div>
                                </template>
                                <RichText v-else :html="comment.body" class="mt-2" />
                            </div>
                        </div>
                    </section>

                    <!-- Отчётность -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                            <Clock class="h-5 w-5 text-zinc-500" /> Отчётность
                        </h3>

                        <form class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3" @submit.prevent="submitWorklog">
                            <div class="space-y-1">
                                <Label>Дата</Label>
                                <Input v-model="worklogForm.date" type="date" />
                            </div>
                            <div class="space-y-1">
                                <Label>Минут потрачено</Label>
                                <Input v-model.number="worklogForm.minutes" type="number" min="1" max="1440" />
                            </div>
                            <div class="space-y-1 sm:col-span-3">
                                <Label>Что делалось</Label>
                                <Input v-model="worklogForm.description" placeholder="Описание работы" />
                            </div>
                            <div class="flex justify-end sm:col-span-3">
                                <Button type="submit" size="sm" :disabled="worklogForm.processing">Добавить запись</Button>
                            </div>
                        </form>

                        <div class="space-y-2">
                            <div v-for="worklog in worklogs" :key="worklog.id" class="rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                                <template v-if="editingWorklogId === worklog.id">
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                        <div class="space-y-1">
                                            <Label>Минут</Label>
                                            <Input v-model.number="worklogDraft.minutes" type="number" min="1" max="1440" />
                                        </div>
                                        <div class="space-y-1 sm:col-span-2">
                                            <Label>Что делалось</Label>
                                            <Input v-model="worklogDraft.description" />
                                        </div>
                                    </div>
                                    <InputError :message="pageErrors.minutes || pageErrors.description" />
                                    <div class="mt-2 flex justify-end gap-2">
                                        <Button variant="outline" size="sm" @click="editingWorklogId = null">Отмена</Button>
                                        <Button size="sm" @click="saveWorklogEdit(worklog.id)">Сохранить</Button>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="text-xs text-zinc-500">{{ fmtDate(worklog.date) }} · {{ worklog.author.name }} · {{ formatMinutes(worklog.minutes) }}</div>
                                            <div class="text-sm text-zinc-200">{{ worklog.description }}</div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            <template v-if="deletingWorklogId === worklog.id">
                                                <span class="text-xs text-zinc-400">Удалить?</span>
                                                <Button variant="destructive" size="sm" @click="deleteWorklog(worklog.id)">Да</Button>
                                                <Button variant="outline" size="sm" @click="deletingWorklogId = null">Нет</Button>
                                            </template>
                                            <template v-else>
                                                <Button v-if="worklog.can_edit" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-zinc-200" @click="startWorklogEdit(worklog)">
                                                    <Pencil class="h-3.5 w-3.5" />
                                                </Button>
                                                <Button v-if="worklog.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deletingWorklogId = worklog.id">
                                                    <Trash2 class="h-3.5 w-3.5" />
                                                </Button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Правая колонка -->
                <div class="space-y-6">
                    <section class="space-y-3 rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="space-y-1">
                            <Label>Статус</Label>
                            <SearchableSelect :model-value="task.status" :options="statusOptions" @update:model-value="changeStatus" />
                        </div>
                        <div class="space-y-1">
                            <Label>Исполнитель</Label>
                            <SearchableSelect v-model="assigneeId" :options="userOptions" :disabled="!canChangeAssignee" @update:model-value="changeAssignee" />
                        </div>
                        <div class="space-y-1 text-sm">
                            <div class="text-zinc-500">Создатель</div>
                            <div class="text-zinc-200">{{ task.creator?.name ?? task.creator_name }}</div>
                        </div>
                        <div class="space-y-1 text-sm">
                            <div class="text-zinc-500">Создана</div>
                            <div class="text-zinc-200">{{ fmtDateTime(task.created_at) }}</div>
                        </div>
                        <div class="space-y-1 text-sm">
                            <div class="text-zinc-500">Назначена</div>
                            <div class="text-zinc-200">{{ fmtDateTime(task.assigned_at) }}</div>
                        </div>
                        <div class="space-y-1 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-zinc-500">Дедлайн</span>
                                <Button v-if="canUpdate && !editingDeadline" variant="ghost" size="icon" class="h-6 w-6 text-zinc-500 hover:text-zinc-200" @click="startDeadlineEdit">
                                    <Pencil class="h-3 w-3" />
                                </Button>
                            </div>
                            <div v-if="!editingDeadline" class="text-zinc-200">{{ fmtDate(task.deadline) }}</div>
                            <div v-else class="flex items-center gap-2">
                                <Input v-model="deadlineDraft" type="date" class="h-8 flex-1" />
                                <Button size="icon" class="h-8 w-8 shrink-0" @click="saveDeadline"><Check class="h-3.5 w-3.5" /></Button>
                                <Button variant="outline" size="icon" class="h-8 w-8 shrink-0" @click="editingDeadline = false"><X class="h-3.5 w-3.5" /></Button>
                            </div>
                            <InputError :message="pageErrors.deadline" />
                        </div>
                    </section>

                    <!-- Клиенты -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-zinc-100">Клиенты</h3>
                            <Button v-if="canUpdate && !editingClients" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-zinc-200" @click="startClientsEdit">
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>
                        </div>

                        <template v-if="editingClients">
                            <Input v-model="clientSearch" placeholder="Поиск клиента..." class="mb-2 h-9" />
                            <div class="max-h-48 space-y-1 overflow-y-auto rounded-md border border-zinc-800 bg-zinc-900/50 p-2">
                                <label v-for="client in clientOptions" :key="client.id" class="flex cursor-pointer items-center gap-2 text-sm text-zinc-300">
                                    <input
                                        type="checkbox"
                                        :checked="clientDraft.includes(client.id)"
                                        class="rounded border-zinc-700 bg-zinc-900 text-blue-600"
                                        @change="toggleClientDraft(client.id)"
                                    />
                                    {{ client.name }}
                                </label>
                                <div v-if="!clientOptions.length" class="py-2 text-center text-xs text-zinc-500">Ничего не найдено</div>
                            </div>
                            <InputError :message="pageErrors.client_ids" />
                            <div class="mt-3 flex justify-end gap-2">
                                <Button variant="outline" size="sm" @click="editingClients = false">Отмена</Button>
                                <Button size="sm" @click="saveClients">Сохранить</Button>
                            </div>
                        </template>
                        <template v-else>
                            <div v-if="clients.length" class="flex flex-wrap gap-1.5">
                                <template v-for="client in clients" :key="client.id">
                                    <Link v-if="client.can_view" :href="`/clients/${client.id}`" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-0.5 text-xs text-zinc-300 hover:text-blue-400">
                                        {{ client.name }}
                                    </Link>
                                    <span v-else class="inline-flex items-center gap-1 rounded-md border border-zinc-700 bg-zinc-800 px-2 py-0.5 text-xs text-zinc-500">
                                        {{ client.name }} <Lock class="h-3 w-3" />
                                    </span>
                                </template>
                            </div>
                            <p v-else class="text-sm text-zinc-500">Клиенты не привязаны</p>
                        </template>
                    </section>

                    <!-- Наблюдатели -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-zinc-100">Наблюдатели</h3>
                            <Button v-if="canManageObservers && !editingObservers" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-zinc-200" @click="startObserversEdit">
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>
                        </div>

                        <template v-if="editingObservers">
                            <ObserverManager v-model="observerDraft" :users="availableUsers" :exclude-ids="observerExcludeIds" />
                            <InputError :message="pageErrors.observers" />
                            <div class="mt-3 flex justify-end gap-2">
                                <Button variant="outline" size="sm" @click="editingObservers = false">Отмена</Button>
                                <Button size="sm" @click="saveObservers">Сохранить</Button>
                            </div>
                        </template>
                        <template v-else>
                            <div v-if="task.observers?.length" class="flex flex-wrap gap-1.5">
                                <span v-for="observer in task.observers" :key="observer.id" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-0.5 text-xs text-zinc-300">
                                    {{ observer.name }}
                                </span>
                            </div>
                            <p v-else class="text-sm text-zinc-500">Наблюдателей нет</p>
                        </template>
                    </section>

                    <!-- Вложения -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <h3 class="mb-3 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                            <Paperclip class="h-5 w-5 text-zinc-500" /> Вложения
                        </h3>
                        <form v-if="canAttach" class="mb-3 flex items-center gap-2" @submit.prevent="submitAttachments">
                            <input ref="fileInput" type="file" multiple @change="onFiles" class="block text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-800 file:px-3 file:py-1.5 file:text-sm file:text-zinc-200" />
                            <Button type="submit" size="sm" :disabled="attachForm.processing || !attachForm.files.length"><Upload class="h-4 w-4" /></Button>
                        </form>
                        <div class="space-y-2">
                            <div v-for="attachment in attachments" :key="attachment.id" class="flex items-center gap-2 rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                                <component :is="attachmentKind(attachment).icon" class="h-5 w-5 shrink-0" :class="attachmentKind(attachment).cls" />
                                <a :href="attachment.url" :download="attachment.name" target="_blank" class="min-w-0 flex-1 truncate text-sm text-zinc-200 hover:text-blue-400">{{ attachment.name }}</a>
                                <span class="text-xs text-zinc-500">{{ fmtSize(attachment.size) }}</span>
                                <template v-if="deletingAttachmentId === attachment.id">
                                    <span class="text-xs text-zinc-400">Удалить?</span>
                                    <Button variant="destructive" size="sm" @click="deleteAttachment(attachment.id)">Да</Button>
                                    <Button variant="outline" size="sm" @click="deletingAttachmentId = null">Нет</Button>
                                </template>
                                <Button v-else-if="attachment.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deletingAttachmentId = attachment.id">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
