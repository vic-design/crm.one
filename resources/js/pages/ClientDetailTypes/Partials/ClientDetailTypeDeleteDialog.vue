<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter, DialogDescription } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import clientDetailTypes from '@/routes/management/client-detail-types';

const isOpen = ref(false);
const typeId = ref<number | null>(null);
const typeName = ref('');

const form = useForm({});

const openDialog = (id: number, name: string) => {
    typeId.value = id;
    typeName.value = name;
    isOpen.value = true;
};

const closeDialog = () => {
    isOpen.value = false;
    typeId.value = null;
    typeName.value = '';
};

const confirmDelete = () => {
    if (!typeId.value) return;

    form.delete(clientDetailTypes.destroy({ client_detail_type: typeId.value }).url, {
        onSuccess: () => {
            closeDialog();
        },
    });
};

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen" @update:open="closeDialog">
        <DialogContent class="sm:max-w-150 bg-zinc-950 border-zinc-800 text-zinc-100">
            <DialogHeader>
                <DialogTitle>Удаление типа характеристики</DialogTitle>
                <DialogDescription class="text-zinc-400">
                    Вы уверены, что хотите удалить тип <span class="font-semibold text-white">"{{ typeName }}"</span>?
                    Это действие нельзя отменить.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="justify-end gap-2">
                <Button type="button" variant="outline" @click="closeDialog" :disabled="form.processing">
                    Отмена
                </Button>
                <Button type="button" variant="destructive" @click="confirmDelete" :disabled="form.processing">
                    {{ form.processing ? 'Удаление...' : 'Удалить' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
