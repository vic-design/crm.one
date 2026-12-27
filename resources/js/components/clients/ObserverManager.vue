<script setup lang="ts">
import { computed, ref } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';
import Button from '@/components/ui/button/Button.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';

const props = defineProps<{
    modelValue: number[];
    users: { id: number; name: string }[];
    excludeIds?: number[];
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: number[]): void;
}>();

const pendingId = ref<number | null>(null);

const excluded = computed(
    () => new Set<number>([...(props.excludeIds ?? []), ...props.modelValue]),
);

const availableToAdd = computed(() =>
    props.users
        .map((u) => ({ id: Number(u.id), name: u.name }))
        .filter((u) => !excluded.value.has(u.id)),
);

const addOptions = computed(() =>
    availableToAdd.value.map((u) => ({ value: u.id, label: u.name })),
);

const selected = computed(() =>
    props.modelValue.map((id) => {
        const u = props.users.find((x) => Number(x.id) === id);
        return { id, name: u?.name ?? `#${id}` };
    }),
);

const add = () => {
    if (pendingId.value === null) return;
    emit('update:modelValue', [...props.modelValue, pendingId.value]);
    pendingId.value = null;
};

const remove = (id: number) => {
    emit('update:modelValue', props.modelValue.filter((x) => x !== id));
};
</script>

<template>
    <div class="space-y-2">
        <div v-if="selected.length === 0" class="text-sm italic text-zinc-500">
            Наблюдатели не добавлены
        </div>

        <div
            v-for="obs in selected"
            :key="obs.id"
            class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2"
        >
            <span class="text-sm text-zinc-100">{{ obs.name }}</span>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="text-zinc-500 hover:text-red-500"
                @click="remove(obs.id)"
            >
                <Trash2 class="h-4 w-4" />
            </Button>
        </div>

        <div class="flex gap-2">
            <SearchableSelect
                v-model="pendingId"
                :options="addOptions"
                :disabled="availableToAdd.length === 0"
                :placeholder="availableToAdd.length ? 'Выберите пользователя' : 'Больше некого добавить'"
                class="flex-1"
            />
            <Button
                type="button"
                variant="outline"
                size="icon"
                :disabled="pendingId === null"
                @click="add"
            >
                <Plus class="h-4 w-4" />
            </Button>
        </div>
    </div>
</template>
