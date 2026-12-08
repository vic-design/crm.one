<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter, DialogDescription } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import clients from '@/routes/clients';

const isOpen = ref(false);
const clientId = ref<number | null>(null);
const clientName = ref('');

const form = useForm({});

const openDialog = (id: number, name: string) => {
    clientId.value = id;
    clientName.value = name;
    isOpen.value = true;
};

const closeDialog = () => {
    isOpen.value = false;
    clientId.value = null;
    clientName.value = '';
};

const confirmDelete = () => {
    if (!clientId.value) return;

    form.delete(clients.destroy({ client: clientId.value }).url, {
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
                <DialogTitle>Удаление клиента</DialogTitle>
                <DialogDescription class="text-zinc-400">
                    Вы уверены, что хотите удалить клиента <span class="font-semibold text-white">"{{ clientName }}"</span>?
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
