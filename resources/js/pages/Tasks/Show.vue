<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';
import RichText from '@/components/RichText.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import tasks from '@/routes/tasks';
import { taskStatusMeta, formatMinutes, TASK_STATUS_META } from '@/lib/task-meta';
import { attachmentKind } from '@/lib/file-meta';
import type { Task, TaskComment, TaskWorklog, TaskAttachment, TaskStatus } from '@/types/tasks';
import { ArrowLeft, Trash2, Eye, EyeOff, Pencil, Download, MessageSquare, Clock, Paperclip, Upload, Lock } from 'lucide-vue-next';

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
    isObserving: boolean;
}>();

const breadcrumbs = [
    { title: 'Задачи', href: tasks.index().url },
    { title: props.task.title, href: tasks.show.url({ task: props.task.id }) },
];

const userOptions = computed(() => props.availableUsers.map((user) => ({ value: user.id, label: user.name })));
const statusOptions = computed(() => (Object.keys(TASK_STATUS_META) as TaskStatus[]).map((value) => ({ value, label: TASK_STATUS_META[value].label })));

const assigneeId = ref<number | null>(props.task.assignee_id);
const changeAssignee = (value: number | null) => {
    if (value === null) return;
    router.patch(tasks.assignee.url({ task: props.task.id }), { assignee_id: value }, { preserveScroll: true });
};

const changeStatus = (value: TaskStatus) => {
    router.patch(tasks.status.url({ task: props.task.id }), { status: value }, { preserveScroll: true });
};

const toggleActive = () => {
    router.patch(tasks.update.url({ task: props.task.id }), {
        title: props.task.title,
        description: props.task.description,
        deadline: props.task.deadline,
        is_active: !props.task.is_active,
        client_ids: props.clients.map((client) => client.id),
    }, { preserveScroll: true });
};

const toggleObserve = () => {
    if (props.isObserving) router.delete(tasks.unobserve.url({ task: props.task.id }), { preserveScroll: true });
    else router.post(tasks.observe.url({ task: props.task.id }), {}, { preserveScroll: true });
};

// Редактирование описания
const editingDescription = ref(false);
const descriptionForm = useForm({ description: props.task.description ?? '' });

const startEditDescription = () => {
    descriptionForm.description = props.task.description ?? '';
    descriptionForm.clearErrors();
    editingDescription.value = true;
};

const saveDescription = () => {
    descriptionForm
        .transform((data) => ({
            ...data,
            title: props.task.title,
            deadline: props.task.deadline,
            is_active: props.task.is_active,
            client_ids: props.clients.map((client) => client.id),
        }))
        .patch(tasks.update.url({ task: props.task.id }), {
            preserveScroll: true,
            onSuccess: () => { editingDescription.value = false; },
        });
};

// Комментарии (плоские, ответ ссылкой)
const replyTo = ref<number | null>(null);
const commentForm = useForm({ body: '', reply_to_id: null as number | null });
const submitComment = () => {
    commentForm.reply_to_id = replyTo.value;
    commentForm.post(`/tasks/${props.task.id}/comments`, {
        preserveScroll: true,
        onSuccess: () => { commentForm.reset('body'); replyTo.value = null; },
    });
};
const deleteComment = (id: number) => router.delete(`/task-comments/${id}`, { preserveScroll: true });
const scrollToComment = (id: number) => {
    document.getElementById(`comment-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

// Отчётность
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
const deleteWorklog = (id: number) => router.delete(`/task-worklogs/${id}`, { preserveScroll: true });

// Вложения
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
        onSuccess: () => { attachForm.reset('files'); if (fileInput.value) fileInput.value.value = ''; },
    });
};
const deleteAttachment = (id: number) => router.delete(`/task-attachments/${id}`, { preserveScroll: true });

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
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Button variant="outline" size="icon" @click="router.visit(tasks.index().url)"><ArrowLeft class="h-4 w-4" /></Button>
                    <h1 class="text-2xl font-bold text-zinc-100">{{ task.title }}</h1>
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="taskStatusMeta(task.status).badge">
                        {{ taskStatusMeta(task.status).label }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" class="gap-2" @click="toggleObserve">
                        <component :is="isObserving ? EyeOff : Eye" class="h-4 w-4" />
                        {{ isObserving ? 'Не наблюдать' : 'Наблюдать' }}
                    </Button>
                    <Button v-if="canUpdate" variant="outline" class="gap-2" @click="toggleActive">
                        {{ task.is_active ? 'Деактивировать' : 'Активировать' }}
                    </Button>
                    <Button v-if="canDelete" variant="destructive" class="gap-2" @click="router.delete(tasks.destroy.url({ task: task.id }))">
                        <Trash2 class="h-4 w-4" /> Удалить
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <!-- Описание -->
                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-zinc-100">Описание</h3>
                            <Button v-if="canUpdate" variant="ghost" size="sm" class="gap-1" @click="editingDescription ? (editingDescription = false) : startEditDescription()">
                                <Pencil class="h-4 w-4" /> {{ editingDescription ? 'Отмена' : 'Редактировать' }}
                            </Button>
                        </div>
                        <RichTextEditor v-if="editingDescription" v-model="descriptionForm.description" />
                        <div v-if="editingDescription" class="mt-3 flex justify-end">
                            <Button size="sm" :disabled="descriptionForm.processing" @click="saveDescription">Сохранить</Button>
                        </div>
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
                                        <Button v-if="comment.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deleteComment(comment.id)">
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>
                                <RichText :html="comment.body" class="mt-2" />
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
                            <div class="sm:col-span-3 flex justify-end">
                                <Button type="submit" size="sm" :disabled="worklogForm.processing">Добавить запись</Button>
                            </div>
                        </form>

                        <div class="space-y-2">
                            <div v-for="worklog in worklogs" :key="worklog.id" class="flex items-start justify-between gap-3 rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                                <div>
                                    <div class="text-xs text-zinc-500">{{ fmtDate(worklog.date) }} · {{ worklog.author.name }} · {{ formatMinutes(worklog.minutes) }}</div>
                                    <div class="text-sm text-zinc-200">{{ worklog.description }}</div>
                                </div>
                                <Button v-if="worklog.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deleteWorklog(worklog.id)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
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
                            <div class="text-zinc-500">Дедлайн</div>
                            <div class="text-zinc-200">{{ fmtDate(task.deadline) }}</div>
                        </div>
                    </section>

                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <h3 class="mb-3 text-lg font-semibold text-zinc-100">Клиенты</h3>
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
                    </section>

                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <h3 class="mb-3 text-lg font-semibold text-zinc-100">Наблюдатели</h3>
                        <div v-if="task.observers?.length" class="flex flex-wrap gap-1.5">
                            <span v-for="observer in task.observers" :key="observer.id" class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-0.5 text-xs text-zinc-300">
                                {{ observer.name }}
                            </span>
                        </div>
                        <p v-else class="text-sm text-zinc-500">Наблюдателей нет</p>
                    </section>

                    <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="flex items-center gap-2 text-lg font-semibold text-zinc-100"><Paperclip class="h-5 w-5 text-zinc-500" /> Вложения</h3>
                        </div>
                        <form v-if="canAttach" class="mb-3 flex items-center gap-2" @submit.prevent="submitAttachments">
                            <input ref="fileInput" type="file" multiple @change="onFiles" class="block text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-800 file:px-3 file:py-1.5 file:text-sm file:text-zinc-200" />
                            <Button type="submit" size="sm" :disabled="attachForm.processing || !attachForm.files.length"><Upload class="h-4 w-4" /></Button>
                        </form>
                        <div class="space-y-2">
                            <div v-for="attachment in attachments" :key="attachment.id" class="flex items-center gap-2 rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                                <component :is="attachmentKind(attachment).icon" class="h-5 w-5 shrink-0" :class="attachmentKind(attachment).cls" />
                                <a :href="attachment.url" :download="attachment.name" target="_blank" class="min-w-0 flex-1 truncate text-sm text-zinc-200 hover:text-blue-400">{{ attachment.name }}</a>
                                <span class="text-xs text-zinc-500">{{ fmtSize(attachment.size) }}</span>
                                <Button v-if="attachment.can_delete" variant="ghost" size="icon" class="h-7 w-7 text-zinc-500 hover:text-red-500" @click="deleteAttachment(attachment.id)">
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
