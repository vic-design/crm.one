<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Client, ContactTypeInfo, ClientType, ClientDetailType } from '@/types';
import clients from '@/routes/clients';
import Button from '@/components/ui/button/Button.vue';
import FloatingBackButton from '@/components/FloatingBackButton.vue';
import ClientEditDialog from './Partials/ClientEditDialog.vue';
import {
    Pencil,
    ArrowLeft,
    Building2,
    User,
    Briefcase,
    Calendar,
    CheckCircle2,
    XCircle,
    Users
} from 'lucide-vue-next';
import { formatDate } from '@/lib/utils.js';

const props = defineProps<{
    client: Client;
    availableContactTypes: ContactTypeInfo[];
    availableDetailTypes: ClientDetailType[];
    availableCompanies: { id: number; name: string }[];
}>();

const breadcrumbs = [
    { title: 'Клиенты', href: clients.index().url },
    { title: props.client.name, href: clients.show({ client: props.client.id }).url }
];

const editDialogRef = ref<InstanceType<typeof ClientEditDialog> | null>(null);

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(clients.index().url);
    }
};

const openEdit = () => {
    editDialogRef.value?.openDialog(props.client);
};

const getContactLabel = (type: string) => {
    const found = props.availableContactTypes.find(t => t.value === type);
    return found ? found.label : type;
};

const typeIconMap: Record<ClientType, typeof User> = {
    legal: Building2,
    employee: Briefcase,
    individual: User,
};

const typeLabelMap: Record<ClientType, string> = {
    legal: 'Юридическое лицо',
    individual: 'Физическое лицо',
    employee: 'Сотрудник',
};

const typeColorMap: Record<ClientType, string> = {
    legal: 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
    employee: 'bg-amber-500/10 text-amber-400 border-amber-500/20',
    individual: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
};

const managerRoleLabelMap: Record<string, string> = {
    owner: 'Основной менеджер',
    observer: 'Наблюдатель',
};

const managerRoleColorMap: Record<string, string> = {
    owner: 'bg-blue-500/20 text-blue-400',
    observer: 'bg-zinc-700 text-zinc-400',
};
</script>

<template>
    <Head :title="`Клиент: ${client.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <!-- Верхняя панель -->
            <div class="flex items-center gap-4">
                <Button variant="outline" size="icon" @click="goBack">
                    <ArrowLeft class="h-4 w-4" />
                </Button>
                <h1 class="text-2xl font-bold text-white">Профиль клиента</h1>
            </div>

            <!-- Основная карточка -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-6">
                <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
                    <img
                        v-if="client.avatar_url"
                        :src="client.avatar_url"
                        class="w-24 h-24 rounded-full object-cover border-2 border-zinc-700"
                    />
                    <div v-else class="w-24 h-24 rounded-full bg-zinc-800 flex items-center justify-center text-zinc-500 border-2 border-zinc-700">
                        <component :is="typeIconMap[client.type]" class="h-10 w-10" />
                    </div>

                    <div class="flex-1 space-y-2">
                        <div class="flex items-center gap-3 flex-wrap">
                            <h2 class="text-2xl font-bold text-white">{{ client.name }}</h2>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                                :class="typeColorMap[client.type]"
                            >
                                {{ typeLabelMap[client.type] }}
                            </span>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                                :class="client.is_active ? 'bg-green-500/10 text-green-400 border-green-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20'"
                            >
                                <component :is="client.is_active ? CheckCircle2 : XCircle" class="mr-1 h-3 w-3" />
                                {{ client.is_active ? 'Активен' : 'Неактивен' }}
                            </span>
                        </div>

                        <div v-if="client.parent" class="flex items-center gap-2 text-zinc-400 text-sm">
                            <Building2 class="h-4 w-4" />
                            <span>Входит в состав: </span>
                            <a :href="clients.show({ client: client.parent.id }).url" class="text-blue-400 hover:underline">
                                {{ client.parent.name }}
                            </a>
                        </div>

                        <div class="flex items-center gap-2 text-zinc-400 text-sm">
                            <Calendar class="h-4 w-4" />
                            <span>Создан: {{ formatDate(client.created_at) }}</span>
                        </div>
                    </div>

                    <Button variant="outline" class="gap-2" @click="openEdit">
                        <Pencil class="h-4 w-4" />
                        Редактировать
                    </Button>
                </div>
            </div>

            <!-- Менеджеры и Структура -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                        <Users class="h-5 w-5" />
                        Менеджеры
                        <span class="text-sm font-normal text-zinc-400">({{ client.managers?.length || 0 }})</span>
                    </h3>
                    <div v-if="client.managers?.length" class="flex flex-wrap gap-2">
                        <div
                            v-for="manager in client.managers"
                            :key="manager.id"
                            class="inline-flex items-center px-3 py-1.5 rounded-md text-sm font-medium bg-zinc-800 text-zinc-200 border border-zinc-700"
                        >
                            {{ manager.name }}
                            <span
                                v-if="manager.pivot.role"
                                class="ml-2 text-xs px-1.5 py-0.5 rounded"
                                :class="managerRoleColorMap[manager.pivot.role]"
                            >
                                {{ managerRoleLabelMap[manager.pivot.role] }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-zinc-500 text-sm">Менеджеры не назначены</p>
                </div>

                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                        <Building2 class="h-5 w-5" />
                        Структура
                    </h3>
                    <div v-if="client.children?.length" class="space-y-2">
                        <a
                            v-for="child in client.children"
                            :key="child.id"
                            :href="clients.show({ client: child.id }).url"
                            class="flex items-center gap-2 p-2 rounded-md hover:bg-zinc-800/50 transition-colors border border-transparent hover:border-zinc-700"
                        >
                            <Briefcase class="h-4 w-4 text-zinc-500" />
                            <span class="text-zinc-200 text-sm">{{ child.name }}</span>
                        </a>
                    </div>
                    <p v-else class="text-zinc-500 text-sm">
                        {{ client.type === 'legal' ? 'Нет привязанных сотрудников' : 'Нет дочерних записей' }}
                    </p>
                </div>
            </div>

            <!-- Профиль, характеристики и контакты -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                    <User class="h-5 w-5" />
                    Профиль и контакты
                </h3>

                <!-- Характеристики -->
                <div v-if="client.profile?.details?.length" class="mb-6">
                    <h4 class="text-zinc-400 text-sm mb-3 font-medium uppercase tracking-wider">Характеристики</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="detail in client.profile.details"
                            :key="detail.id"
                            class="p-3 bg-zinc-950/50 rounded-md border border-zinc-800"
                        >
                            <div class="text-xs text-zinc-500 mb-1">
                                {{ detail.type?.name || detail.custom_type_name || 'Не указано' }}
                            </div>
                            <div class="text-sm text-zinc-200 font-medium wrap-break-word">
                                {{ detail.value }}
                            </div>
                            <div v-if="detail.details" class="text-xs text-zinc-500 mt-1 italic">
                                {{ detail.details }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Контакты -->
                <div v-if="client.profile?.contacts?.length" class="mb-6">
                    <h4 class="text-zinc-400 text-sm mb-3 font-medium uppercase tracking-wider">Контакты</h4>
                    <div class="space-y-1">
                        <div
                            v-for="contact in client.profile.contacts"
                            :key="contact.id"
                            class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3 py-2 border-b border-zinc-800 last:border-0"
                        >
                            <span class="text-zinc-400 text-sm w-32 shrink-0">
                                {{ getContactLabel(contact.type) }}:
                            </span>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-white font-mono text-sm break-all">
                                    {{ contact.value }}
                                </span>
                                <span
                                    v-if="contact.description"
                                    class="text-zinc-500 text-xs bg-zinc-800/50 border border-zinc-700 px-2 py-0.5 rounded-md"
                                >
                                    {{ contact.description }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Комментарий -->
                <div v-if="client.profile?.bio" class="pt-2">
                    <h4 class="text-zinc-400 text-sm mb-2 font-medium uppercase tracking-wider">Комментарий</h4>
                    <div class="text-zinc-300 bg-zinc-950 p-3 rounded-md border border-zinc-800 whitespace-pre-wrap text-sm">
                        {{ client.profile.bio }}
                    </div>
                </div>

                <p v-if="!client.profile?.details?.length && !client.profile?.contacts?.length && !client.profile?.bio" class="text-zinc-500 text-sm">
                    Профиль не заполнен
                </p>
            </div>

            <!-- Системная информация -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-white mb-4">Системная информация</h3>
                <dl class="space-y-3">
                    <div class="flex justify-between py-2 border-b border-zinc-800">
                        <dt class="text-zinc-400">ID</dt>
                        <dd class="text-white font-mono">{{ client.id }}</dd>
                    </div>
                    <div class="flex justify-between py-2 border-b border-zinc-800">
                        <dt class="text-zinc-400">Тип</dt>
                        <dd class="text-white">{{ typeLabelMap[client.type] }}</dd>
                    </div>
                    <div class="flex justify-between py-2">
                        <dt class="text-zinc-400">Обновлён</dt>
                        <dd class="text-white">{{ formatDate(client.updated_at) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Диалог редактирования -->
        <ClientEditDialog
            ref="editDialogRef"
            :available-types="typeLabelMap"
            :available-detail-types="availableDetailTypes"
            :available-contact-types="availableContactTypes"
            :available-companies="availableCompanies"
        />

        <!-- Плавающая кнопка назад -->
        <FloatingBackButton :fallback-url="clients.index().url" />
    </AppLayout>
</template>
