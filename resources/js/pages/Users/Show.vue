<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/button/Button.vue';
import UserEditDialog from './Partials/UserEditDialog.vue';
import UserDeleteDialog from './Partials/UserDeleteDialog.vue';
import users from '@/routes/management/users';
import { contactIcon } from '@/lib/client-meta';
import { roleBadge } from '@/lib/role-meta.js';
import type { User, ContactTypeInfo, Tag } from '@/types';
import {
    ArrowLeft, Pencil, Trash2, Mail, Calendar, Phone, StickyNote, Tag as TagIcon, ShieldCheck,
} from 'lucide-vue-next';

const props = defineProps<{
    user: User;
    availableContactTypes: ContactTypeInfo[];
    availableRoles: { id: number; name: string }[];
    availableTags: Tag[];
    canUpdate: boolean;
    canDelete: boolean;
}>();

const breadcrumbs = [
    { title: 'Пользователи', href: users.index().url },
    { title: props.user.name, href: users.show({ user: props.user.id }).url },
];

const editRef = ref<InstanceType<typeof UserEditDialog> | null>(null);
const deleteRef = ref<InstanceType<typeof UserDeleteDialog> | null>(null);

const goBack = () => {
    window.history.length > 1 ? window.history.back() : router.visit(users.index().url);
};

const roles = computed(() => props.user.roles ?? []);
const tags = computed(() => props.user.tags ?? []);
const contacts = computed(() => props.user.profile?.contacts ?? []);

const initials = computed(() =>
    props.user.name.split(/\s+/).map((p) => p[0]).slice(0, 2).join('').toUpperCase());

const contactLabel = (v: string) => props.availableContactTypes.find((t) => t.value === v)?.label ?? v;
const fmtDate = (s?: string | null) =>
    s ? new Date(s).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
</script>

<template>
    <Head :title="user.name" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Button variant="outline" size="icon" @click="goBack"><ArrowLeft class="h-4 w-4" /></Button>
                    <h1 class="text-2xl font-bold text-zinc-100">{{ user.name }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <Button v-if="canUpdate" variant="outline" class="gap-2" @click="editRef?.openDialog(user)">
                        <Pencil class="h-4 w-4" /> Редактировать
                    </Button>
                    <Button v-if="canDelete" variant="destructive" class="gap-2" @click="deleteRef?.openDialog(user.id, user.name)">
                        <Trash2 class="h-4 w-4" /> Удалить
                    </Button>
                </div>
            </div>

            <!-- Герой -->
            <div class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-6">
                <div class="flex flex-col gap-6 md:flex-row md:items-center">
                    <img v-if="user.avatar_url" :src="user.avatar_url" class="h-24 w-24 rounded-full border-2 border-zinc-700 object-cover" />
                    <div v-else class="flex h-24 w-24 items-center justify-center rounded-full border-2 border-zinc-700 bg-zinc-800 text-2xl font-semibold text-zinc-400">
                        {{ initials }}
                    </div>
                    <div class="flex-1 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-bold text-zinc-100">{{ user.name }}</h2>
                            <span v-for="role in roles" :key="role.id"
                                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="roleBadge(role.name)">
                                <ShieldCheck class="h-3 w-3" /> {{ role.name }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-zinc-400">
                            <div class="flex items-center gap-2"><Mail class="h-4 w-4 text-zinc-500" /> {{ user.email }}</div>
                            <div class="flex items-center gap-2"><Calendar class="h-4 w-4 text-zinc-500" /> Создан {{ fmtDate(user.created_at) }}</div>
                        </div>
                        <div v-if="tags.length" class="flex flex-wrap gap-1.5">
                            <span v-for="tag in tags" :key="tag.id"
                                class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium"
                                :style="{
                                    backgroundColor: (tag.color || '#3f3f46') + '20',
                                    borderColor: (tag.color || '#3f3f46') + '50',
                                    color: tag.color || '#d4d4d8',
                                }">
                                <TagIcon class="h-3 w-3" /> {{ tag.name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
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

                <!-- Описание -->
                <section class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-5">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-zinc-100">
                        <StickyNote class="h-5 w-5 text-zinc-500" /> Описание
                    </h3>
                    <p v-if="user.profile?.bio" class="whitespace-pre-line text-sm text-zinc-300">{{ user.profile.bio }}</p>
                    <p v-else class="text-sm text-zinc-500">Описание не заполнено</p>
                </section>
            </div>
        </div>

        <UserEditDialog
            ref="editRef"
            :available-roles="availableRoles"
            :available-tags="availableTags"
            :available-contact-types="availableContactTypes"
        />
        <UserDeleteDialog ref="deleteRef" />
    </AppLayout>
</template>
