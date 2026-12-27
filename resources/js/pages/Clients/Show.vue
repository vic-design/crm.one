<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import ClientEditDialog from './Partials/ClientEditDialog.vue';
import ClientDeleteDialog from './Partials/ClientDeleteDialog.vue';
import clients from '@/routes/clients';
import type { Client, ClientDetailType, ContactTypeInfo } from '@/types';
import {
    ArrowLeft, Pencil, Trash2, Building2, User, Briefcase, Users, Crown,
    Calendar, CheckCircle2, XCircle, Phone, Mail, MessageCircle, Globe,
    MapPin, Send, Lock, Tag as TagIcon,
} from 'lucide-vue-next';

const props = defineProps<{
    client: Client;
    availableTypes: Record<string, string>;
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
    canUpdate: boolean;
    canDelete: boolean;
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

const typeMeta: Record<string, { label: string; icon: any; cls: string }> = {
    legal: { label: 'Организация', icon: Building2, cls: 'bg-blue-500/10 text-blue-400 border-blue-500/20' },
    individual: { label: 'Физлицо', icon: User, cls: 'bg-violet-500/10 text-violet-400 border-violet-500/20' },
    employee: { label: 'Сотрудник', icon: Briefcase, cls: 'bg-teal-500/10 text-teal-400 border-teal-500/20' },
};

const roleMeta: Record<string, { label: string; cls: string }> = {
    creator: { label: 'Создатель', cls: 'bg-zinc-700/50 text-zinc-300 border-zinc-600' },
    owner: { label: 'Владелец', cls: 'bg-amber-500/10 text-amber-400 border-amber-500/20' },
    observer: { label: 'Наблюдатель', cls: 'bg-zinc-800 text-zinc-400 border-zinc-700' },
};

const contactIcons: Record<string, any> = {
    phone: Phone, email: Mail, whatsapp: MessageCircle, telegram: Send,
    website: Globe, address: MapPin,
};

const meta = computed(() => typeMeta[props.client.type ?? ''] ?? typeMeta.individual);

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

const contactLabel = (v: string) => props.availableContactTypes.find((t) => t.value === v)?.label ?? v;
const contactIcon = (v: string) => contactIcons[v] ?? MessageCircle;

const detailName = (d: any) => d.type?.name ?? d.custom_type_name ?? 'Характеристика';

const fmtDate = (s?: string | null) =>
    s ? new Date(s).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';

const showUrl = (id: number) => clients.show({ client: id }).url;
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

            <!-- Карточка-герой -->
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
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="meta.cls">
                                {{ meta.label }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="client.is_active ? 'bg-green-500/10 text-green-400 border-green-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20'">
                                <component :is="client.is_active ? CheckCircle2 : XCircle" class="h-3 w-3" />
                                {{ client.is_active ? 'Активен' : 'Неактивен' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-zinc-400">
                            <!-- Компания-родитель: ссылка только при can_view -->
                            <div v-if="client.parent" class="flex items-center gap-2">
                                <Building2 class="h-4 w-4 text-zinc-500" />
                                <Link v-if="client.parent.can_view" :href="showUrl(client.parent.id)"
                                    class="text-blue-400 hover:underline">{{ client.parent.name }}</Link>
                                <span v-else class="inline-flex items-center gap-1 text-zinc-400">
                                    {{ client.parent.name }} <Lock class="h-3 w-3 text-zinc-600" />
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4 text-zinc-500" />
                                <span>Создан {{ fmtDate(client.created_at) }}</span>
                            </div>
                        </div>

                        <div v-if="tags.length" class="flex flex-wrap gap-1.5">
                            <span v-for="tag in tags" :key="tag.id"
                                class="inline-flex items-center gap-1 rounded-md border border-zinc-700 bg-zinc-800 px-2 py-0.5 text-xs text-zinc-300">
                                <TagIcon class="h-3 w-3" /> {{ tag.name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Сетка секций -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Менеджеры -->
                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <Users class="h-5 w-5 text-zinc-500" /> Менеджеры
                    </h3>
                    <div v-if="sortedManagers.length" class="space-y-2">
                        <div v-for="m in sortedManagers" :key="m.id"
                            class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-950/40 px-3 py-2">
                            <span class="flex items-center gap-2 text-sm text-zinc-200">
                                <Crown v-if="m.id === effectiveOwnerId" class="h-4 w-4 text-amber-400" />
                                {{ m.name }}
                            </span>
                            <span class="rounded border px-2 py-0.5 text-xs" :class="roleMeta[m.pivot?.role ?? 'observer'].cls">
                                {{ roleMeta[m.pivot?.role ?? 'observer'].label }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Менеджеры не назначены</p>
                </section>

                <!-- Сотрудники / иерархия -->
                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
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
                                <Briefcase class="h-4 w-4 text-zinc-600" /> {{ child.name }}
                                <Lock class="h-3 w-3 text-zinc-600" />
                            </span>
                        </template>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Нет сотрудников</p>
                </section>

                <!-- Контакты -->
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

                <!-- Характеристики -->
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

            <!-- Комментарий -->
            <section v-if="client.profile?.bio" class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                <h3 class="mb-2 text-lg font-semibold text-zinc-100">Комментарий</h3>
                <p class="whitespace-pre-line text-sm text-zinc-300">{{ client.profile.bio }}</p>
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
        />
        <ClientDeleteDialog ref="deleteRef" />
    </AppLayout>
</template>
