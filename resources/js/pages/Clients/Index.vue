<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Client, ClientListResponse, ClientFilters, ClientType, ClientDetailType, ContactTypeInfo, Tag } from '@/types';
import clients from '@/routes/clients';
import Input from '@/components/ui/input/Input.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import Button from '@/components/ui/button/Button.vue';
import { Pencil, Plus, Trash, ArrowUp, ArrowDown, ArrowUpDown, X, Lock } from 'lucide-vue-next';
import { usePermission } from '@/composables/usePermission';
import { useTable } from '@/composables/useTable';
import { clientTypeMeta } from '@/lib/client-meta';
import TagFilter from '@/components/filters/TagFilter.vue';
import TagLink from '@/components/TagLink.vue';
import Pagination from '@/components/pagination/Index.vue';
import ClientCreateDialog from './Partials/ClientCreateDialog.vue';
import ClientEditDialog from './Partials/ClientEditDialog.vue';
import ClientDeleteDialog from './Partials/ClientDeleteDialog.vue';

const props = defineProps<{
    clientList: ClientListResponse;
    availableTypes: Record<string, string>;
    availableManagers: { id: number; name: string }[];
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
    availableTags: Tag[];
    filters?: ClientFilters;
    perPageOptions?: number[];
}>();

const { can } = usePermission();

const breadCrumbs: BreadcrumbItem[] = [{ title: 'Клиенты', href: clients.index().url }];

const { filters, sortColumn, sortDirection, toggleSort, resetFilters } =
    useTable<ClientFilters>(clients.index().url, props.filters);

const selectedType = ref<ClientType | ''>(props.filters?.type ?? '');
const selectedManagerId = ref<number | null>(props.filters?.manager_id ?? null);
const selectedTags = ref<number[]>(props.filters?.tags ?? []);
const currentPerPage = ref(props.clientList.per_page || 20);

watch(selectedType, (v) => { filters.value.type = v || undefined; });
watch(selectedManagerId, (v) => { filters.value.manager_id = v ?? undefined; });
watch(selectedTags, (v) => { filters.value.tags = v.length > 0 ? v : undefined; });
watch(currentPerPage, (v) => { filters.value.per_page = v; });
watch(() => props.filters?.per_page, (v) => { if (v && v !== currentPerPage.value) currentPerPage.value = v; });

const hasActiveFilters = computed(() =>
    filters.value.search || selectedType.value || selectedManagerId.value || selectedTags.value.length > 0);

const resetAllFilters = () => {
    selectedType.value = '';
    selectedManagerId.value = null;
    selectedTags.value = [];
    resetFilters();
};

const createDialogRef = ref<InstanceType<typeof ClientCreateDialog> | null>(null);
const editDialogRef = ref<InstanceType<typeof ClientEditDialog> | null>(null);
const deleteDialogRef = ref<InstanceType<typeof ClientDeleteDialog> | null>(null);

const openEdit = (client: Client) => editDialogRef.value?.openDialog(client);
const getPageNumber = (i: number) => (props.clientList.current_page - 1) * props.clientList.per_page + i + 1;
const showUrl = (id: number) => clients.show({ client: id }).url;
</script>

<template>
    <Head title="Клиенты" />
    <AppLayout :breadcrumbs="breadCrumbs">
        <div class="space-y-6 p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-bold text-white">Клиенты</h1>
                <Button v-if="can('create clients')" @click="createDialogRef?.openDialog()">
                    <Plus class="mr-2 h-4 w-4" /> Создать
                </Button>
            </div>

            <div class="flex w-full flex-col items-start gap-3 sm:flex-row sm:items-center">
                <div class="w-full max-w-md sm:flex-1">
                    <Input v-model="filters.search" type="text" placeholder="Поиск по названию..." class="h-9 w-full" />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select v-model="selectedType" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                        <option value="">Все типы</option>
                        <option v-for="(label, key) in availableTypes" :key="key" :value="key">{{ label }}</option>
                    </select>
                    <select v-model="selectedManagerId" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                        <option :value="null">Все менеджеры</option>
                        <option v-for="m in availableManagers" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </select>
                    <TagFilter v-model="selectedTags" :options="availableTags" label="Теги" />
                    <Button v-if="hasActiveFilters" variant="ghost" size="sm" class="h-9 text-zinc-400 hover:text-zinc-100" @click="resetAllFilters">
                        <X class="mr-1.5 h-3.5 w-3.5" /> Сбросить всё
                    </Button>
                </div>
            </div>
            <div class="overflow-x-auto rounded-lg border border-zinc-800">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-16">№</TableHead>
                            <TableHead class="cursor-pointer select-none transition-colors hover:bg-zinc-800/50" @click="toggleSort('name')">
                                <div class="flex items-center gap-2">
                                    Клиент
                                    <ArrowUpDown v-if="sortColumn !== 'name'" class="h-4 w-4 text-zinc-500" />
                                    <ArrowUp v-else-if="sortDirection === 'asc'" class="h-4 w-4 text-blue-500" />
                                    <ArrowDown v-else class="h-4 w-4 text-blue-500" />
                                </div>
                            </TableHead>
                            <TableHead>Тип</TableHead>
                            <TableHead>Компания</TableHead>
                            <TableHead>Менеджеры</TableHead>
                            <TableHead>Теги</TableHead>
                            <TableHead class="w-30 text-right">Действия</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(client, index) in clientList.data" :key="client.id" class="transition-colors hover:bg-zinc-900/40">
                            <TableCell class="font-medium text-zinc-400">{{ getPageNumber(index) }}</TableCell>
                            <TableCell class="font-medium text-white">
                                <div class="flex items-center gap-3">
                                    <img v-if="client.avatar_url" :src="client.avatar_url" class="h-8 w-8 rounded-full object-cover" />
                                    <div v-else class="flex h-8 w-8 items-center justify-center rounded-full bg-zinc-700 text-xs text-zinc-400">
                                        {{ client.name.slice(0, 2).toUpperCase() }}
                                    </div>
                                    <Link :href="showUrl(client.id)" class="transition-colors hover:text-blue-400">{{ client.name }}</Link>
                                </div>
                            </TableCell>
                            <TableCell>
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium" :class="clientTypeMeta(client.type).badge">
                                    {{ clientTypeMeta(client.type).label }}
                                </span>
                            </TableCell>
                            <TableCell class="max-w-45 text-zinc-300">
                                <template v-if="client.parent">
                                    <Link v-if="client.parent.can_view" :href="showUrl(client.parent.id)" class="block truncate hover:text-blue-400" :title="client.parent.name">{{ client.parent.name }}</Link>
                                    <span v-else class="flex items-center gap-1 truncate text-zinc-500" :title="client.parent.name">{{ client.parent.name }} <Lock class="h-3 w-3 shrink-0" /></span>
                                </template>
                                <span v-else class="text-zinc-500">—</span>
                            </TableCell>
                            <TableCell class="max-w-55 align-middle">
                                <div v-if="client.managers?.length" class="flex flex-col gap-0.5">
                                    <span
                                        v-for="m in client.managers"
                                        :key="m.id"
                                        class="truncate text-sm text-zinc-300"
                                        :title="m.name"
                                    >{{ m.name }}</span>
                                </div>
                                <span v-else class="text-zinc-500">—</span>
                            </TableCell>
                            <TableCell>
                                <div class="flex flex-wrap gap-1">
                                    <TagLink v-for="tag in client.tags" :key="tag.id" :tag="tag" />
                                    <span v-if="!client.tags?.length" class="text-xs italic text-zinc-500">Нет тегов</span>
                                </div>
                            </TableCell>
                            <TableCell class="space-x-2 whitespace-nowrap text-right">
                                <Button v-if="can('edit clients')" type="button" variant="outline" size="icon" class="h-8 w-8" @click="openEdit(client)">
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button v-if="can('delete clients')" type="button" variant="destructive" size="icon" class="h-8 w-8" @click="deleteDialogRef?.openDialog(client.id, client.name)">
                                    <Trash class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="clientList.data.length === 0">
                            <TableCell colspan="7" class="h-24 text-center text-zinc-500">Клиенты не найдены</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <Pagination
                v-model:per-page="currentPerPage"
                :total="clientList.total"
                :current-page="clientList.current_page"
                :links="clientList.links"
                :prev-page-url="clientList.prev_page_url"
                :next-page-url="clientList.next_page_url"
                :per-page-options="perPageOptions || [20, 30, 50]"
            />

            <ClientCreateDialog ref="createDialogRef" :available-types="availableTypes" :available-detail-types="availableDetailTypes" :available-contact-types="availableContactTypes" :available-companies="availableCompanies" :available-owners="availableOwners" :available-users="availableUsers" :available-tags="availableTags" />
            <ClientEditDialog ref="editDialogRef" :available-types="availableTypes" :available-detail-types="availableDetailTypes" :available-contact-types="availableContactTypes" :available-companies="availableCompanies" :available-owners="availableOwners" :available-users="availableUsers" :available-tags="availableTags" />
            <ClientDeleteDialog ref="deleteDialogRef" />
        </div>
    </AppLayout>
</template>
