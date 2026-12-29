<script setup lang="ts" generic="T extends number | string">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Check, ChevronDown, Search } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        modelValue: T | null;
        options?: { value: T; label: string }[];
        placeholder?: string;
        searchPlaceholder?: string;
        disabled?: boolean;
        emptyText?: string;
        allowEmpty?: boolean;
        emptyLabel?: string;
    }>(),
    {
        placeholder: 'Выберите...',
        searchPlaceholder: 'Поиск...',
        disabled: false,
        emptyText: 'Ничего не найдено',
        allowEmpty: false,
        emptyLabel: 'Не выбрано',
        options: () => [],
    },
);

const emit = defineEmits<{ (e: 'update:modelValue', value: T | null): void }>();

const isOpen = ref(false);
const query = ref('');
const highlight = ref(0);
const rootRef = ref<HTMLElement | null>(null);
const panelRef = ref<HTMLElement | null>(null);
const searchRef = ref<HTMLInputElement | null>(null);
const coords = ref({ top: 0, left: 0, width: 0 });

const selectedLabel = computed(
    () => (props.options ?? []).find((o) => o.value === props.modelValue)?.label ?? null,
);

const list = computed<{ value: T | null; label: string }[]>(() => {
    const q = query.value.trim().toLowerCase();
    const base = q ? (props.options ?? []).filter((o) => o.label.toLowerCase().includes(q)) : (props.options ?? []);
    return props.allowEmpty ? [{ value: null, label: props.emptyLabel }, ...base] : base;
});

const updateCoords = () => {
    const el = rootRef.value;
    if (!el) return;
    const r = el.getBoundingClientRect();
    coords.value = { top: r.bottom + 4, left: r.left, width: r.width };
};

const open = async () => {
    if (props.disabled) return;
    updateCoords();
    isOpen.value = true;
    query.value = '';
    highlight.value = Math.max(0, list.value.findIndex((o) => o.value === props.modelValue));
    await nextTick();
    searchRef.value?.focus();
    const h = panelRef.value?.offsetHeight ?? 0;
    const r = rootRef.value!.getBoundingClientRect();
    if (coords.value.top + h > window.innerHeight - 8) {
        coords.value = { ...coords.value, top: Math.max(8, r.top - h - 4) };
    }
    window.addEventListener('scroll', updateCoords, true);
    window.addEventListener('resize', updateCoords);
};

const close = () => {
    isOpen.value = false;
    window.removeEventListener('scroll', updateCoords, true);
    window.removeEventListener('resize', updateCoords);
};

const toggle = () => (isOpen.value ? close() : open());

const select = (opt: { value: T | null; label: string }) => {
    emit('update:modelValue', opt.value);
    close();
};

const onKeydown = (e: KeyboardEvent) => {
    if (!['ArrowDown', 'ArrowUp', 'Enter', 'Escape'].includes(e.key)) return;
    e.stopPropagation();
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlight.value = Math.min(highlight.value + 1, list.value.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlight.value = Math.max(highlight.value - 1, 0);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const opt = list.value[highlight.value];
        if (opt) select(opt);
    } else if (e.key === 'Escape') {
        close();
    }
};

watch(query, () => {
    highlight.value = 0;
});

watch(highlight, async () => {
    await nextTick();
    panelRef.value?.querySelector('[data-highlighted="true"]')?.scrollIntoView({ block: 'nearest' });
});

const onDocMousedown = (e: MouseEvent) => {
    const t = e.target as Node;
    if (rootRef.value?.contains(t) || panelRef.value?.contains(t)) return;
    close();
};

onMounted(() => document.addEventListener('mousedown', onDocMousedown));
onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onDocMousedown);
    close();
});
</script>

<template>
    <div ref="rootRef" class="relative">
        <button
            type="button"
            :disabled="disabled"
            class="flex w-full items-center justify-between rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-zinc-700 disabled:cursor-not-allowed disabled:opacity-60"
            :class="selectedLabel ? 'text-zinc-100' : 'text-zinc-500'"
            @click="toggle"
        >
            <span class="truncate">{{ selectedLabel ?? placeholder }}</span>
            <ChevronDown
                class="h-4 w-4 shrink-0 text-zinc-500 transition-transform"
                :class="{ 'rotate-180': isOpen }"
            />
        </button>

        <Teleport to="body">
            <div
                v-if="isOpen"
                ref="panelRef"
                data-searchable-panel
                class="pointer-events-auto fixed z-100 rounded-md border border-zinc-800 bg-zinc-900 shadow-xl shadow-black/50"
                :style="{ top: coords.top + 'px', left: coords.left + 'px', width: coords.width + 'px' }"
                @pointerdown.stop
                @pointerup.stop
                @mousedown.stop
                @mouseup.stop
                @click.stop
                @focusin.stop
                @wheel.stop
            >
                <div class="flex items-center gap-2 border-b border-zinc-800 px-3 py-2">
                    <Search class="h-4 w-4 shrink-0 text-zinc-500" />
                    <input
                        ref="searchRef"
                        v-model="query"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full bg-transparent text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none"
                        @keydown="onKeydown"
                    />
                </div>
                <ul class="max-h-60 overflow-y-auto p-1">
                    <li v-if="list.length === 0" class="px-3 py-2 text-sm italic text-zinc-500">
                        {{ emptyText }}
                    </li>
                    <li
                        v-for="(opt, i) in list"
                        :key="String(opt.value)"
                        :data-highlighted="i === highlight"
                        class="flex cursor-pointer items-center justify-between rounded-sm px-3 py-2 text-sm text-zinc-100"
                        :class="{ 'bg-zinc-800': i === highlight }"
                        @mouseenter="highlight = i"
                        @click="select(opt)"
                    >
                        <span class="truncate">{{ opt.label }}</span>
                        <Check v-if="opt.value === modelValue" class="h-4 w-4 shrink-0 text-zinc-400" />
                    </li>
                </ul>
            </div>
        </Teleport>
    </div>
</template>
