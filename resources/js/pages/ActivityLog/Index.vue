<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, DateRange } from '@/types';
import type { ActivityLogEntry, ActivityLogListResponse, ActivityLogFilters, ActivityLogChange } from '@/types/activity-log';
import Button from '@/components/ui/button/Button.vue';
import DateRangeFilter from '@/components/filters/DateRangeFilter.vue';
import LogTypeFilter from '@/components/filters/LogTypeFilter.vue';
import ExportButton from '@/components/ExportButton.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { ArrowLeft, Eye } from 'lucide-vue-next';
import { formatDate, getLogTypeLabel, getLogTypeColor, getLogChanges, formatLogValue } from '@/lib/utils';
import LogDetailDialog from './Partials/LogDetailDialog.vue';
import Pagination from '@/components/pagination/Index.vue';

const props = defineProps<{
    logs: ActivityLogListResponse;
    selectedLog: ActivityLogEntry | null;
    filters?: ActivityLogFilters;
    availableTypes: string[];
    perPageOptions?: number[];
}>();

const breadCrumbs: BreadcrumbItem[] = [
    { title: 'Журнал действий', href: '#' },
];

const isDialogOpen = ref(false);
const dateRange = ref<DateRange>({ from: props.filters?.from ?? '', to: props.filters?.to ?? '' });
const logType = ref<string>(props.filters?.type ?? '');
const currentPerPage = ref(props.filters?.per_page || 20);

// getLogChanges один раз на строку, а не на каждый v-if/v-for
const rows = computed<{ log: ActivityLogEntry; changes: ActivityLogChange[] }[]>(() =>
    props.logs.data.map((log) => ({ log, changes: getLogChanges(log) })));

const updateUrl = () => {
    const url = new URL(window.location.href);
    if (dateRange.value.from) url.searchParams.set('from', dateRange.value.from); else url.searchParams.delete('from');
    if (dateRange.value.to) url.searchParams.set('to', dateRange.value.to); else url.searchParams.delete('to');
    if (logType.value) url.searchParams.set('type', logType.value); else url.searchParams.delete('type');
    url.searchParams.delete('page');
    router.get(url.pathname + url.search, {}, { preserveState: true, preserveScroll: true, replace: true });
};

// debounce, чтобы не слать запрос на каждый ввод даты
let dateTimer: ReturnType<typeof setTimeout>;
watch(dateRange, () => { clearTimeout(dateTimer); dateTimer = setTimeout(updateUrl, 350); }, { deep: true });
watch(logType, updateUrl);

watch(currentPerPage, (newVal) => {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', newVal.toString());
    url.searchParams.delete('page');
    router.get(url.pathname + url.search, {}, { preserveState: true, preserveScroll: true, replace: true });
});

watch(() => props.filters?.per_page, (newVal) => {
    if (newVal && newVal !== currentPerPage.value) currentPerPage.value = newVal;
});

const goBack = () => {
    if (window.history.length > 1) window.history.back();
    else router.visit('/');
};

const openLogDetail = (id: number) => {
    const url = new URL(window.location.href);
    url.searchParams.set('log_id', id.toString());
    router.get(url.pathname + url.search, {}, { preserveState: true, preserveScroll: true });
};

const closeLogDetail = () => {
    const url = new URL(window.location.href);
    url.searchParams.delete('log_id');
    router.get(url.pathname + url.search, {}, { preserveState: true, preserveScroll: true });
};

watch(() => props.selectedLog, (newLog) => { isDialogOpen.value = !!newLog; }, { immediate: true });
</script>

<template>
    <Head title="Журнал действий" />
    <AppLayout :breadcrumbs="breadCrumbs">
        <div class="space-y-6 p-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-center gap-4">
                    <Button variant="outline" size="icon" @click="goBack"><ArrowLeft class="h-4 w-4" /></Button>
                    <h1 class="text-2xl font-bold text-white">Журнал действий</h1>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <div v-if="availableTypes.length > 0" class="flex flex-col gap-3 sm:flex-row">
                        <LogTypeFilter v-model="logType" :options="availableTypes" label="Тип:" />
                        <DateRangeFilter v-model="dateRange" label="Период:" />
                    </div>
                    <ExportButton :filters="filters" />
                </div>
            </div>

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-[60px]"></TableHead>
                        <TableHead>Дата и время</TableHead>
                        <TableHead>Пользователь</TableHead>
                        <TableHead>Тип</TableHead>
                        <TableHead>Действие</TableHead>
                        <TableHead class="text-right">Детали изменений</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="rows.length > 0">
                        <TableRow v-for="row in rows" :key="row.log.id">
                            <TableCell>
                                <Button variant="ghost" size="icon" class="h-8 w-8" @click="openLogDetail(row.log.id)">
                                    <Eye class="h-4 w-4 text-zinc-400 hover:text-white" />
                                </Button>
                            </TableCell>
                            <TableCell class="text-zinc-400">{{ formatDate(row.log.created_at) }}</TableCell>
                            <TableCell class="text-white">{{ row.log.causer?.name || 'Система' }}</TableCell>
                            <TableCell>
                                <span class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium" :class="getLogTypeColor(row.log.log_name)">
                                    {{ getLogTypeLabel(row.log.log_name) }}
                                </span>
                            </TableCell>
                            <TableCell class="max-w-xs truncate text-zinc-300" :title="row.log.description">{{ row.log.description }}</TableCell>
                            <TableCell class="text-right">
                                <div v-if="row.changes.length" class="space-y-1">
                                    <template v-for="change in row.changes" :key="change.key">
                                        <div v-if="change.oldValue !== undefined" class="flex items-start justify-end gap-2 text-xs text-red-400">
                                            <span class="max-w-50 truncate text-right">{{ change.key }}: {{ formatLogValue(change.oldValue) }}</span>
                                            <span class="mt-0.5 select-none">-</span>
                                        </div>
                                        <div v-if="change.newValue !== undefined" class="flex items-start justify-end gap-2 text-xs text-green-400">
                                            <span class="max-w-50 truncate text-right">{{ change.key }}: {{ formatLogValue(change.newValue) }}</span>
                                            <span class="mt-0.5 select-none">+</span>
                                        </div>
                                    </template>
                                </div>
                                <div v-else class="text-xs italic text-zinc-500">Нет данных</div>
                            </TableCell>
                        </TableRow>
                    </template>
                    <TableRow v-else>
                        <TableCell colspan="6" class="h-24 text-center text-zinc-500">Записи не найдены</TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <Pagination
                v-model:per-page="currentPerPage"
                :total="logs.total"
                :current-page="logs.current_page"
                :links="logs.links"
                :prev-page-url="logs.prev_page_url"
                :next-page-url="logs.next_page_url"
                :per-page-options="perPageOptions || [20, 30, 50]"
            />

            <LogDetailDialog
                v-if="selectedLog"
                :log="selectedLog"
                :open="isDialogOpen"
                @update:open="(val) => { if (!val) closeLogDetail(); }"
            />
        </div>
    </AppLayout>
</template>
