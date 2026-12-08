<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import type { ClientDetailType, ClientDetailTypeScope } from '@/types';
import clientDetailTypes from '@/routes/management/client-detail-types';

const props = defineProps<{
    availableClientTypes: Record<string, string>;
}>();

const isOpen = ref(false);
const currentTypeId = ref<number | null>(null);

const form = useForm({
    name: '',
    client_type: 'both' as ClientDetailTypeScope,
    is_system: false,
});

const openDialog = (type: ClientDetailType) => {
    currentTypeId.value = type.id;
    form.name = type.name;
    form.client_type = type.client_type;
    form.is_system = type.is_system;
    form.clearErrors();
    isOpen.value = true;
};

const submit = () => {
    if (!currentTypeId.value) return;

    form.post(clientDetailTypes.update({ client_detail_type: currentTypeId.value }).url, {
        onSuccess: () => {
            isOpen.value = false;
            form.reset();
        },
    });
};

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent class="sm:max-w-150 bg-zinc-950 border-zinc-800 text-zinc-100">
            <DialogHeader>
                <DialogTitle>Редактировать тип характеристики</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4 py-4">
                <div class="space-y-2">
                    <Label for="name">Название</Label>
                    <Input id="name" v-model="form.name" type="text" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-2">
                    <Label for="client_type">Область применения</Label>
                    <select
                        id="client_type"
                        v-model="form.client_type"
                        class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                    >
                        <option v-for="(label, value) in availableClientTypes" :key="value" :value="value">
                            {{ label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.client_type" />
                </div>

                <div class="flex items-center space-x-2">
                    <input
                        id="is_system"
                        type="checkbox"
                        v-model="form.is_system"
                        class="rounded border-zinc-700 bg-zinc-900 text-blue-600 focus:ring-blue-600"
                    />
                    <Label for="is_system" class="cursor-pointer">Системный (нельзя редактировать/удалять)</Label>
                </div>

                <DialogFooter class="justify-end gap-2">
                    <Button type="button" variant="outline" @click="isOpen = false">Отмена</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Сохранение...' : 'Сохранить' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
