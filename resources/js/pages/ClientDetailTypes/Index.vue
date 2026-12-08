<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, ClientDetailType, ClientDetailTypeScope } from '@/types';
import clientDetailTypes from '@/routes/management/client-detail-types/index.js';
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
import { Pencil, Plus, Trash, ArrowUp, ArrowDown, ArrowUpDown, X, Lock } from 'lucide-vue-next';
import { usePermission } from '@/composables/usePermission';
import { useTable } from '@/composables/useTable';
import Pagination from '@/components/pagination/Index.vue';

import ClientDetailTypeCreateDialog from './Partials/ClientDetailTypeCreateDialog.vue';
import ClientDetailTypeEditDialog from './Partials/ClientDetailTypeEditDialog.vue';
import ClientDetailTypeDeleteDialog from './Partials/ClientDetailTypeDeleteDialog.vue';

const props = defineProps<{
    typeList: {
        data: ClientDetailType[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
        per_page: number;
        current_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    availableClientTypes: Record<string, string>;
    filters?: {
        search?: string;
        client_type?: ClientDetailTypeScope;
        sort?: string;
        direction?: 'asc' | 'desc';
        per_page?: number;
    };
    perPageOptions?: number[];
}>();

const { can } = usePermission();

const breadCrumbs: BreadcrumbItem[] = [
    { title: 'Типы характеристик', href: clientDetailTypes.index().url },
];

const {
    filters,
    sortColumn,
    sortDirection,
    toggleSort,
    resetFilters,
} = useTable(clientDetailTypes.index().url, props.filters);

const selectedClientType = ref<ClientDetailTypeScope | ''>(props.filters?.client_type ?? '');
const currentPerPage = ref(props.typeList.per_page || 20);

watch(selectedClientType, (newVal) => {
    filters.value.client_type = newVal || undefined;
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
    return filters.value.search || selectedClientType.value;
});

const resetAllFilters = () => {
    selectedClientType.value = '';
    resetFilters();
};

const scopeColorMap: Record<ClientDetailTypeScope, string> = {
    individual: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    legal: 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
    employee: 'bg-amber-500/10 text-amber-400 border-amber-500/20',
    both: 'bg-green-500/10 text-green-400 border-green-500/20',
};

const getScopeLabel = (scope: ClientDetailTypeScope) => {
    return props.availableClientTypes[scope] || scope;
};

const createDialogRef = ref<InstanceType<typeof ClientDetailTypeCreateDialog> | null>(null);
const editDialogRef = ref<InstanceType<typeof ClientDetailTypeEditDialog> | null>(null);
const deleteDialogRef = ref<InstanceType<typeof ClientDetailTypeDeleteDialog> | null>(null);

const openEdit = (type: ClientDetailType) => {
    editDialogRef.value?.openDialog(type);
};

const openDelete = (type: ClientDetailType) => {
    deleteDialogRef.value?.openDialog(type.id, type.name);
};

const getPageNumber = (index: number) => {
    return (props.typeList.current_page - 1) * props.typeList.per_page + index + 1;
};
</script>

<template>
    <Head title="Типы характеристик" />
    <AppLayout :breadcrumbs="breadCrumbs">
        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h1 class="text-2xl font-bold text-white">Типы характеристик</h1>
                <Button v-if="can('manage client detail types')" @click="createDialogRef?.openDialog()">
                    <Plus class="mr-2 h-4 w-4" />
                    Создать тип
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
                        v-model="selectedClientType"
                        class="h-9 rounded-md border border-zinc-700 bg-zinc-800 px-3 py-1 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-600"
                    >
                        <option value="">Все области</option>
                        <option v-for="(label, value) in availableClientTypes" :key="value" :value="value">
                            {{ label }}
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
                        <TableHead>Область применения</TableHead>
                        <TableHead>Системный</TableHead>
                        <TableHead class="text-right w-30">Действия</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="(type, index) in typeList.data" :key="type.id">
                        <TableCell class="font-medium text-zinc-400">
                            {{ getPageNumber(index) }}
                        </TableCell>
                        <TableCell class="font-medium text-white">
                            {{ type.name }}
                        </TableCell>
                        <TableCell>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border"
                                :class="scopeColorMap[type.client_type]"
                            >
                                {{ getScopeLabel(type.client_type) }}
                            </span>
                        </TableCell>
                        <TableCell>
                            <Lock v-if="type.is_system" class="h-4 w-4 text-zinc-500" />
                            <span v-else class="text-zinc-600 text-xs">—</span>
                        </TableCell>
                        <TableCell class="text-right whitespace-nowrap space-x-2">
                            <Button
                                v-if="can('manage client detail types') && !type.is_system"
                                type="button"
                                variant="outline"
                                size="icon"
                                class="h-8 w-8"
                                @click="openEdit(type)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button
                                v-if="can('manage client detail types') && !type.is_system"
                                type="button"
                                variant="destructive"
                                size="icon"
                                class="h-8 w-8"
                                @click="openDelete(type)"
                            >
                                <Trash class="h-4 w-4" />
                            </Button>
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="typeList.data.length === 0">
                        <TableCell colspan="5" class="h-24 text-center text-zinc-500">
                            Типы характеристик не найдены
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <Pagination
                v-model:per-page="currentPerPage"
                :total="typeList.total"
                :current-page="typeList.current_page"
                :links="typeList.links"
                :prev-page-url="typeList.prev_page_url"
                :next-page-url="typeList.next_page_url"
                :per-page-options="perPageOptions || [20, 30, 50]"
            />

            <ClientDetailTypeCreateDialog ref="createDialogRef" :available-client-types="availableClientTypes" />
            <ClientDetailTypeEditDialog ref="editDialogRef" :available-client-types="availableClientTypes" />
            <ClientDetailTypeDeleteDialog ref="deleteDialogRef" />
        </div>
    </AppLayout>
</template>
