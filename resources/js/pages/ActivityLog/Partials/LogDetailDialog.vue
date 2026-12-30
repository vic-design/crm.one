<script setup lang="ts">
import { computed } from 'vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/components/ui/dialog';
import { Badge } from '@/components/ui/badge';
import { formatDate, getLogChanges, formatLogValue } from '@/lib/utils';
import { getLogTypeLabel, getLogTypeColor } from '@/lib/log-meta';
import { User, Calendar, FileText } from 'lucide-vue-next';
import type { ActivityLogEntry } from '@/types/activity-log';

const props = defineProps<{
    open: boolean;
    log: ActivityLogEntry | null;
}>();

const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const changes = computed(() => (props.log ? getLogChanges(props.log) : []));
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-150 bg-zinc-950 border-zinc-800 text-zinc-100 max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <FileText class="h-5 w-5 text-zinc-400" /> Детали действия
                </DialogTitle>
                <DialogDescription class="text-zinc-400">
                    Подробная информация о выбранном событии в системе.
                </DialogDescription>
            </DialogHeader>

            <div v-if="log" class="space-y-6 py-4">
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-zinc-500"><Calendar class="h-4 w-4" /> Дата и время</div>
                        <div class="font-medium text-white">{{ formatDate(log.created_at) }}</div>
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-zinc-500"><User class="h-4 w-4" /> Инициатор</div>
                        <div class="font-medium text-white">{{ log.causer?.name || 'Система' }}</div>
                    </div>
                </div>

                <div class="space-y-2 rounded-lg border border-zinc-800 bg-zinc-900/50 p-4">
                    <div class="mb-2 flex items-center gap-2">
                        <Badge :class="getLogTypeColor(log.log_name)">{{ getLogTypeLabel(log.log_name) }}</Badge>
                    </div>
                    <p class="text-zinc-200">{{ log.description }}</p>
                    <p v-if="log.subject_type" class="mt-2 font-mono text-xs text-zinc-500">
                        Объект: {{ log.subject_type }} #{{ log.subject_id }}
                    </p>
                </div>

                <div v-if="changes.length" class="space-y-3">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-300">Измененные данные</h4>
                    <div class="space-y-2">
                        <div v-for="change in changes" :key="change.key" class="rounded-md border border-zinc-800 bg-zinc-900 p-3">
                            <div class="mb-2 text-xs font-semibold uppercase text-zinc-500">{{ change.key }}</div>
                            <div v-if="change.oldValue !== undefined" class="flex items-start gap-2 font-mono text-sm text-red-400">
                                <span class="mt-0.5 select-none">-</span>
                                <span class="break-all">{{ formatLogValue(change.oldValue) }}</span>
                            </div>
                            <div v-if="change.newValue !== undefined" class="flex items-start gap-2 font-mono text-sm text-green-400">
                                <span class="mt-0.5 select-none">+</span>
                                <span class="break-all">{{ formatLogValue(change.newValue) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-lg border border-dashed border-zinc-800 py-8 text-center text-sm text-zinc-500">
                    Детальные данные об изменениях отсутствуют
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
