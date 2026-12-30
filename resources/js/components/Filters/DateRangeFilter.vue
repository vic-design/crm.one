<script setup lang="ts">
import { computed } from 'vue';
import type { DateRange } from '@/types';

const props = defineProps<{ modelValue: DateRange; label?: string }>();
const emit = defineEmits<{ (e: 'update:modelValue', v: DateRange): void }>();

const from = computed({
    get: () => props.modelValue.from ?? '',
    set: (v) => emit('update:modelValue', { ...props.modelValue, from: v }),
});
const to = computed({
    get: () => props.modelValue.to ?? '',
    set: (v) => emit('update:modelValue', { ...props.modelValue, to: v }),
});
</script>

<template>
    <div class="flex items-center gap-2">
        <span v-if="label" class="text-sm text-zinc-400">{{ label }}</span>
        <input v-model="from" type="date" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-700" />
        <span class="text-zinc-500">—</span>
        <input v-model="to" type="date" class="h-9 rounded-md border border-zinc-800 bg-zinc-900 px-3 text-sm text-zinc-200 focus:outline-none focus:ring-1 focus:ring-zinc-700" />
    </div>
</template>
