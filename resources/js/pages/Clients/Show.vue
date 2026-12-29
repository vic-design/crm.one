<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import InputError from '@/components/InputError.vue';
import CommentItem from '@/components/clients/CommentItem.vue';
import ClientEditDialog from './Partials/ClientEditDialog.vue';
import ClientDeleteDialog from './Partials/ClientDeleteDialog.vue';
import clients from '@/routes/clients';
import { clientTypeMeta, clientRoleMeta, contactIcon } from '@/lib/client-meta';
import { attachmentKind } from '@/lib/file-meta';
import type {
    Client,
    ClientDetailType,
    ContactTypeInfo,
    ClientComment,
    ClientAttachment,
    Tag,
} from '@/types';
import {
    ArrowLeft, Pencil, Trash2, Building2, Briefcase, Users, Crown, Calendar,
    CheckCircle2, XCircle, Phone, Lock, Tag as TagIcon, MessageSquare,
    Paperclip, Upload, Download, StickyNote,
} from 'lucide-vue-next';
import TagLink from '@/components/TagLink.vue';

const props = defineProps<{
    client: Client;
    availableTypes: Record<string, string>;
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
    availableTags: Tag[];
    canUpdate: boolean;
    canDelete: boolean;
    comments: ClientComment[];
    attachments: ClientAttachment[];
}>();

const breadcrumbs = [
    { title: 'Клиенты', href: clients.index().url },
    { title: props.client.name, href: clients.show({ client: props.client.id }).url },
];

const editRef = ref<InstanceType<typeof ClientEditDialog> | null>(null);
const deleteRef = ref<InstanceType<typeof ClientDeleteDialog> | null>(null);

const goBack = () => {
    window.history.length > 1 ? window.history.back() : router.visit(clients.index().url);
};

const meta = computed(() => clientTypeMeta(props.client.type));

const effectiveOwnerId = computed(() => {
    const ms = props.client.managers ?? [];
    return (ms.find((m) => m.pivot?.role === 'owner') ?? ms.find((m) => m.pivot?.role === 'creator'))?.id ?? null;
});

const sortedManagers = computed(() => {
    const order: Record<string, number> = { creator: 0, owner: 1, observer: 2 };
    return [...(props.client.managers ?? [])].sort(
        (a, b) => (order[a.pivot?.role ?? 'observer'] ?? 3) - (order[b.pivot?.role ?? 'observer'] ?? 3),
    );
});

const contacts = computed(() => props.client.profile?.contacts ?? []);
const details = computed(() => props.client.profile?.details ?? []);
const children = computed(() => props.client.children ?? []);
const tags = computed(() => props.client.tags ?? []);

const commentCount = computed(() => {
    const count = (list: ClientComment[]): number =>
        list.reduce((n, c) => n + 1 + count(c.replies ?? []), 0);
    return count(props.comments);
});

const contactLabel = (v: string) => props.availableContactTypes.find((t) => t.value === v)?.label ?? v;
const detailName = (d: any) => d.type?.name ?? d.custom_type_name ?? 'Характеристика';
const fmtDate = (s?: string | null) =>
    s ? new Date(s).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
const fmtSize = (b: number) =>
    b < 1024 ? `${b} Б` : b < 1048576 ? `${(b / 1024).toFixed(1)} КБ` : `${(b / 1048576).toFixed(1)} МБ`;
const showUrl = (id: number) => clients.show({ client: id }).url;

const commentForm = useForm({ body: '', parent_id: null as number | null });
const submitComment = () => commentForm.post(`/clients/${props.client.id}/comments`, {
    preserveScroll: true,
    onSuccess: () => commentForm.reset('body'),
});

const attachForm = useForm({ files: [] as File[] });
const attachErrors = computed(() => attachForm.errors as Record<string, string | undefined>);
const fileInput = ref<HTMLInputElement | null>(null);
const deletingAttachmentId = ref<number | null>(null);
const onFiles = (e: Event) => {
    const i = e.target as HTMLInputElement;
    attachForm.files = i.files ? Array.from(i.files) : [];
};
const submitAttachments = () => {
    if (!attachForm.files.length) return;
    attachForm.post(`/clients/${props.client.id}/attachments`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            attachForm.reset('files');
            if (fileInput.value) fileInput.value.value = '';
        },
    });
};
const deleteAttachment = (id: number) => {
    router.delete(`/attachments/${id}`, { preserveScroll: true });
    deletingAttachmentId.value = null;
};
</script>

<template>
    <Head :title="client.name" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Шапка -->
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Button variant="outline" size="icon" @click="goBack">
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                    <h1 class="text-2xl font-bold text-zinc-100">{{ client.name }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <Button v-if="canUpdate" variant="outline" class="gap-2" @click="editRef?.openDialog(client)">
                        <Pencil class="h-4 w-4" /> Редактировать
                    </Button>
                    <Button v-if="canDelete" variant="destructive" class="gap-2" @click="deleteRef?.openDialog(client.id, client.name)">
                        <Trash2 class="h-4 w-4" /> Удалить
                    </Button>
                </div>
            </div>

            <!-- Герой -->
            <div class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-6">
                <div class="flex flex-col gap-6 md:flex-row md:items-center">
                    <img v-if="client.avatar_url" :src="client.avatar_url"
                        class="h-24 w-24 rounded-full border-2 border-zinc-700 object-cover" />
                    <div v-else class="flex h-24 w-24 items-center justify-center rounded-full border-2 border-zinc-700 bg-zinc-800 text-zinc-500">
                        <component :is="meta.icon" class="h-10 w-10" />
                    </div>
                    <div class="flex-1 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-bold text-zinc-100">{{ client.name }}</h2>
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="meta.badge">
                                {{ meta.label }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="client.is_active ? 'bg-green-500/10 text-green-400 border-green-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20'">
                                <component :is="client.is_active ? CheckCircle2 : XCircle" class="h-3 w-3" />
                                {{ client.is_active ? 'Активен' : 'Неактивен' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-zinc-400">
                            <div v-if="client.parent" class="flex items-center gap-2">
                                <Building2 class="h-4 w-4 text-zinc-500" />
                                <Link v-if="client.parent.can_view" :href="showUrl(client.parent.id)" class="text-blue-400 hover:underline">
                                    {{ client.parent.name }}
                                </Link>
                                <span v-else class="inline-flex items-center gap-1">
                                    {{ client.parent.name }} <Lock class="h-3 w-3 text-zinc-600" />
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4 text-zinc-500" /> Создан {{ fmtDate(client.created_at) }}
                            </div>
                        </div>
                        <div v-if="tags.length" class="flex flex-wrap gap-1.5">
                            <TagLink v-for="tag in tags" :key="tag.id" :tag="tag">
                                <TagIcon class="h-3 w-3" />
                            </TagLink>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Сетка -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <Users class="h-5 w-5 text-zinc-500" /> Менеджеры
                    </h3>
                    <div v-if="sortedManagers.length" class="space-y-2">
                        <div v-for="m in sortedManagers" :key="m.id"
                            class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                            <span class="flex items-center gap-2 text-sm text-zinc-200">
                                <Crown v-if="m.id === effectiveOwnerId" class="h-4 w-4 text-amber-400" /> {{ m.name }}
                            </span>
                            <span class="rounded border px-2 py-0.5 text-xs" :class="clientRoleMeta(m.pivot?.role).badge">
                                {{ clientRoleMeta(m.pivot?.role).label }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Менеджеры не назначены</p>
                </section>

                <section v-if="client.type === 'legal'" class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <Briefcase class="h-5 w-5 text-zinc-500" /> Сотрудники
                    </h3>
                    <div v-if="children.length" class="space-y-1.5">
                        <template v-for="child in children" :key="child.id">
                            <Link v-if="child.can_view" :href="showUrl(child.id)"
                                class="flex items-center gap-2 rounded-md border border-transparent px-3 py-2 text-sm text-zinc-200 transition-colors hover:border-zinc-700 hover:bg-zinc-800">
                                <Briefcase class="h-4 w-4 text-zinc-500" /> {{ child.name }}
                            </Link>
                            <span v-else class="flex items-center gap-2 px-3 py-2 text-sm text-zinc-500">
                                <Briefcase class="h-4 w-4 text-zinc-600" /> {{ child.name }} <Lock class="h-3 w-3 text-zinc-600" />
                            </span>
                        </template>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Нет сотрудников</p>
                </section>

                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <Phone class="h-5 w-5 text-zinc-500" /> Контакты
                    </h3>
                    <div v-if="contacts.length" class="space-y-2">
                        <div v-for="(c, i) in contacts" :key="i"
                            class="flex items-start gap-3 rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                            <component :is="contactIcon(c.type)" class="mt-0.5 h-4 w-4 shrink-0 text-zinc-500" />
                            <div class="min-w-0">
                                <div class="text-xs text-zinc-500">{{ contactLabel(c.type) }}</div>
                                <div class="truncate text-sm text-zinc-200">{{ c.value }}</div>
                                <div v-if="c.description" class="text-xs italic text-zinc-500">{{ c.description }}</div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Контакты не добавлены</p>
                </section>

                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <TagIcon class="h-5 w-5 text-zinc-500" /> Характеристики
                    </h3>
                    <div v-if="details.length" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div v-for="d in details" :key="d.id" class="rounded-md border border-zinc-800 bg-zinc-950/40 p-3">
                            <div class="text-xs uppercase tracking-wider text-zinc-500">{{ detailName(d) }}</div>
                            <div class="mt-1 text-sm text-zinc-200">{{ d.value }}</div>
                            <div v-if="d.details" class="mt-1 text-xs italic text-zinc-500">{{ d.details }}</div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Характеристики не добавлены</p>
                </section>
            </div>

            <!-- Описание -->
            <section v-if="client.profile?.bio" class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                <h3 class="mb-2 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                    <StickyNote class="h-5 w-5 text-zinc-500" /> Описание
                </h3>
                <p class="whitespace-pre-line text-sm text-zinc-300">{{ client.profile.bio }}</p>
            </section>

            <!-- Вложения -->
            <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <Paperclip class="h-5 w-5 text-zinc-500" /> Вложения
                        <span class="text-sm font-normal text-zinc-500">({{ attachments.length }})</span>
                    </h3>
                    <form class="flex items-center gap-2" @submit.prevent="submitAttachments">
                        <input ref="fileInput" type="file" multiple @change="onFiles"
                            class="block text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-800 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-zinc-200 hover:file:bg-zinc-700" />
                        <Button type="submit" size="sm" class="gap-2" :disabled="attachForm.processing || !attachForm.files.length">
                            <Upload class="h-4 w-4" /> {{ attachForm.processing ? 'Загрузка...' : 'Загрузить' }}
                        </Button>
                    </form>
                </div>
                <InputError :message="attachErrors.files || attachErrors['files.0']" />
                <div v-if="attachments.length" class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="a in attachments" :key="a.id"
                        class="flex items-center gap-3 rounded-md border border-zinc-800 bg-zinc-950/40 p-3">
                        <component :is="attachmentKind(a).icon" class="h-8 w-8 shrink-0" :class="attachmentKind(a).cls" />
                        <div class="min-w-0 flex-1">
                            <a :href="a.url" :download="a.name" target="_blank"
                                class="block truncate text-sm text-zinc-200 hover:text-blue-400 hover:underline">{{ a.name }}</a>
                            <div class="text-xs text-zinc-500">{{ fmtSize(a.size) }} · {{ fmtDate(a.created_at) }}</div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <template v-if="deletingAttachmentId === a.id">
                                <span class="text-xs text-zinc-400">Удалить?</span>
                                <Button type="button" variant="destructive" size="sm" @click="deleteAttachment(a.id)">Да</Button>
                                <Button type="button" variant="outline" size="sm" @click="deletingAttachmentId = null">Нет</Button>
                            </template>
                            <template v-else>
                                <a :href="a.url" :download="a.name" target="_blank" class="rounded p-1.5 text-zinc-500 hover:text-zinc-200">
                                    <Download class="h-4 w-4" />
                                </a>
                                <Button v-if="a.can_delete" variant="ghost" size="icon"
                                    class="h-8 w-8 text-zinc-500 hover:text-red-500"
                                    @click="deletingAttachmentId = a.id">
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </template>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-zinc-500">Вложений пока нет — загрузите документы, изображения, видео или аудио</p>
            </section>

            <!-- Комментарии -->
            <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                    <MessageSquare class="h-5 w-5 text-zinc-500" /> Комментарии
                    <span class="text-sm font-normal text-zinc-500">({{ commentCount }})</span>
                </h3>
                <form class="mb-5 space-y-2" @submit.prevent="submitComment">
                    <textarea v-model="commentForm.body" rows="3"
                        class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                        placeholder="Написать комментарий..."></textarea>
                    <InputError :message="commentForm.errors.body" />
                    <div class="flex justify-end">
                        <Button type="submit" size="sm" :disabled="commentForm.processing || !commentForm.body.trim()">Отправить</Button>
                    </div>
                </form>
                <div v-if="comments.length" class="space-y-3">
                    <CommentItem v-for="c in comments" :key="c.id" :comment="c" :client-id="client.id" :depth="0" />
                </div>
                <p v-else class="text-sm text-zinc-500">Комментариев пока нет</p>
            </section>
        </div>

        <ClientEditDialog
            ref="editRef"
            :available-types="availableTypes"
            :available-detail-types="availableDetailTypes"
            :available-contact-types="availableContactTypes"
            :available-companies="availableCompanies"
            :available-owners="availableOwners"
            :available-users="availableUsers"
            :available-tags="availableTags"
        />
        <ClientDeleteDialog ref="deleteRef" />
    </AppLayout>
</template>
