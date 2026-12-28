<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    BreadcrumbItem,
    Client,
    ClientListResponse,
    ClientFilters,
    ClientType,
    ClientDetailType,
    ContactTypeInfo,
    Tag,
} from '@/types';
import clients from '@/routes/clients';
import Input from '@/components/ui/input/Input.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import Button from '@/components/ui/button/Button.vue';
import {
    Pencil,
    Plus,
    Trash,
    ArrowUp,
    ArrowDown,
    ArrowUpDown,
    X,
    User,
    Building2,
    Briefcase,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import { usePermission } from '@/composables/usePermission';
import { useTable } from '@/composables/useTable';
import Pagination from '@/components/pagination/Index.vue';

import ClientCreateDialog from './Partials/ClientCreateDialog.vue';
import ClientEditDialog from './Partials/ClientEditDialog.vue';
import ClientDeleteDialog from './Partials/ClientDeleteDialog.vue';
import TagLink from '@/components/TagLink.vue';

const props = defineProps<{
    clientList: ClientListResponse;
    availableTypes: Record<string, string>;
    availableManagers: { id: number; name: string }[];
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    filters?: ClientFilters;
    perPageOptions?: number[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
    availableTags: Tag[];
}>();

const { can } = usePermission();

const breadCrumbs: BreadcrumbItem[] = [
    { title: 'Клиенты', href: clients.index().url },
];

const {
    filters,
    sortColumn,
    sortDirection,
    toggleSort,
    resetFilters,
} = useTable<ClientFilters>(clients.index().url, props.filters);

const selectedType = ref<ClientType | ''>(props.filters?.type ?? '');
const selectedManagerId = ref<number | null>(props.filters?.manager_id ?? null);
const currentPerPage = ref(props.clientList.per_page || 20);

watch(selectedType, (newVal) => {
    filters.value.type = newVal || undefined;
});

watch(selectedManagerId, (newVal) => {
    filters.value.manager_id = newVal || undefined;
});

watch(currentPerPage, (newVal) => {
    filters.value.per_page = newVal;
});

watch(() => props.filters?.per_page, (newVal) => {
    if (newVal && newVal !== currentPerPage.value) {
        currentPerPage.value = newVal;
    }
});

const hasActiveFilters = computed(() => {
    return filters.value.search || selectedType.value || selectedManagerId.value;
});

const resetAllFilters = () => {
    selectedType.value = '';
    selectedManagerId.value = null;
    resetFilters();
};

const typeIconMap: Record<ClientType, Component> = {
    legal: Building2,
    employee: Briefcase,
    individual: User,
};

const typeColorMap: Record<ClientType, string> = {
    legal: 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
    employee: 'bg-amber-500/10 text-amber-400 border-amber-500/20',
    individual: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
};

const getTypeLabel = (type: ClientType) => {
    return props.availableTypes[type] || type;
};

const createDialogRef = ref<InstanceType<typeof ClientCreateDialog> | null>(null);
const editDialogRef = ref<InstanceType<typeof ClientEditDialog> | null>(null);
const deleteDialogRef = ref<InstanceType<typeof ClientDeleteDialog> | null>(null);

const openEdit = (client: Client) => {
    editDialogRef.value?.openDialog(client);
};

const getPageNumber = (index: number) => {
    return (props.clientList.current_page - 1) * props.clientList.per_page + index + 1;
};
</script>

<template>
    <Head title="Клиенты" />
    <AppLayout :breadcrumbs="breadCrumbs">
        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h1 class="text-2xl font-bold text-white">Клиенты</h1>
                <Button v-if="can('create clients')" @click="createDialogRef?.openDialog()">
                    <Plus class="mr-2 h-4 w-4" />
                    Создать клиента
                </Button>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 w-full">
                <div class="w-full sm:w-auto sm:flex-1 max-w-md">
                    <Input
                        v-model="filters.search"
                        type="text"
                        placeholder="Поиск по названию..."
                        class="w-full h-9"
                    />
                </div>

                <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
                    <select
                        v-model="selectedType"
                        class="h-9 rounded-md border border-zinc-700 bg-zinc-800 px-3 py-1 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-600"
                    >
                        <option value="">Все типы</option>
                        <option v-for="(label, value) in availableTypes" :key="value" :value="value">
                            {{ label }}
                        </option>
                    </select>

                    <select
                        v-model="selectedManagerId"
                        class="h-9 rounded-md border border-zinc-700 bg-zinc-800 px-3 py-1 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-600"
                    >
                        <option :value="null">Все менеджеры</option>
                        <option v-for="manager in availableManagers" :key="manager.id" :value="manager.id">
                            {{ manager.name }}
                        </option>
                    </select>

                    <Button
                        v-if="hasActiveFilters"
                        variant="ghost"
                        size="sm"
                        class="h-9 text-zinc-400 hover:text-zinc-100"
                        @click="resetAllFilters"
                    >
                        <X class="mr-1.5 h-3.5 w-3.5" />
                        Сбросить
                    </Button>
                </div>
            </div>

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-15">№</TableHead>
                        <TableHead
                            class="cursor-pointer select-none hover:bg-zinc-800/50 transition-colors"
                            @click="toggleSort('name')"
                        >
                            <div class="flex items-center gap-2">
                                Название
                                <ArrowUpDown v-if="sortColumn !== 'name'" class="h-4 w-4 text-zinc-500" />
                                <ArrowUp v-else-if="sortDirection === 'asc'" class="h-4 w-4 text-blue-500" />
                                <ArrowDown v-else class="h-4 w-4 text-blue-500" />
                            </div>
                        </TableHead>
                        <TableHead>Тип</TableHead>
                        <TableHead>Компания</TableHead>
                        <TableHead>Менеджеры</TableHead>
                        <TableHead>Теги</TableHead>
                        <TableHead class="text-right w-30">Действия</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="(client, index) in clientList.data" :key="client.id">
                        <TableCell class="font-medium text-zinc-400">
                            {{ getPageNumber(index) }}
                        </TableCell>
                        <TableCell class="font-medium text-white">
                            <div class="flex items-center gap-3">
                                <div
                                    v-if="client.avatar_url"
                                    class="h-8 w-8 rounded-full bg-zinc-700 flex items-center justify-center overflow-hidden"
                                >
                                    <img :src="client.avatar_url" class="h-full w-full object-cover" />
                                </div>
                                <div v-else class="h-8 w-8 rounded-full bg-zinc-800 flex items-center justify-center text-zinc-500">
                                    <component :is="typeIconMap[client.type]" class="h-4 w-4" />
                                </div>

                                <Link
                                    :href="clients.show({ client: client.id }).url"
                                    class="hover:text-blue-400 transition-colors"
                                >
                                    {{ client.name }}
                                </Link>
                            </div>
                        </TableCell>
                        <TableCell>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border"
                                :class="typeColorMap[client.type]"
                            >
                                {{ getTypeLabel(client.type) }}
                            </span>
                        </TableCell>
                        <TableCell class="text-zinc-300">
                            <span v-if="client.parent" class="text-zinc-400">
                                {{ client.parent.name }}
                            </span>
                            <span v-else class="text-zinc-600 italic text-xs">—</span>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="manager in client.managers"
                                    :key="manager.id"
                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-zinc-800 text-zinc-300 border border-zinc-700"
                                >
                                    {{ manager.name }}
                                </span>
                                <span v-if="!client.managers || client.managers.length === 0" class="text-zinc-600 text-xs italic">
                                    Нет
                                </span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <TagLink v-for="tag in client.tags" :key="tag.id" :tag="tag" />
                                <span v-if="!client.tags?.length" class="text-xs italic text-zinc-500">Нет тегов</span>
                            </div>
                        </TableCell>
                        <TableCell class="text-right whitespace-nowrap space-x-2">
                            <Button
                                v-if="can('edit clients')"
                                type="button"
                                variant="outline"
                                size="icon"
                                class="h-8 w-8"
                                @click="openEdit(client)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button
                                v-if="can('delete clients')"
                                type="button"
                                variant="destructive"
                                size="icon"
                                class="h-8 w-8"
                                @click="deleteDialogRef?.openDialog(client.id, client.name)"
                            >
                                <Trash class="h-4 w-4" />
                            </Button>
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="clientList.data.length === 0">
                        <TableCell colspan="6" class="h-24 text-center text-zinc-500">
                            Клиенты не найдены
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <Pagination
                v-model:per-page="currentPerPage"
                :total="clientList.total"
                :current-page="clientList.current_page"
                :links="clientList.links"
                :prev-page-url="clientList.prev_page_url"
                :next-page-url="clientList.next_page_url"
                :per-page-options="perPageOptions || [20, 30, 50]"
            />

            <ClientCreateDialog
                ref="createDialogRef"
                :available-types="availableTypes"
                :available-detail-types="availableDetailTypes"
                :available-contact-types="availableContactTypes"
                :available-companies="availableCompanies"
                :available-owners="availableOwners" :available-users="availableManagers"
                :available-tags="availableTags"
            />
            <ClientEditDialog
                ref="editDialogRef"
                :available-types="availableTypes"
                :available-detail-types="availableDetailTypes"
                :available-contact-types="availableContactTypes"
                :available-companies="availableCompanies"
                :available-owners="availableOwners" :available-users="availableManagers"
                :available-tags="availableTags"
            />
            <ClientDeleteDialog ref="deleteDialogRef" />
        </div>
    </AppLayout>
</template>
