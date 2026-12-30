<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';
import ObserverManager from '@/components/clients/ObserverManager.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import tasks from '@/routes/tasks';

const props = defineProps<{
    availableUsers: { id: number; name: string }[];
    availableClients: { id: number; name: string }[];
}>();

const isOpen = ref(false);
const clientSearch = ref('');

const form = useForm({
    title: '',
    description: '',
    assignee_id: null as number | null,
    deadline: '',
    is_active: true,
    client_ids: [] as number[],
    observers: [] as number[],
});

const userOptions = computed(() => props.availableUsers.map((user) => ({ value: user.id, label: user.name })));

const filteredClients = computed(() =>
    props.availableClients.filter((client) =>
        client.name.toLowerCase().includes(clientSearch.value.toLowerCase()),
    ),
);

const toggleClient = (clientId: number) => {
    form.client_ids = form.client_ids.includes(clientId)
        ? form.client_ids.filter((id) => id !== clientId)
        : [...form.client_ids, clientId];
};

const openDialog = () => {
    form.reset();
    form.clearErrors();
    clientSearch.value = '';
    isOpen.value = true;
};

const submit = () => {
    form.post(tasks.store.url(), {
        onSuccess: () => {
            isOpen.value = false;
            form.reset();
        },
    });
};

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen" :modal="false">
        <DialogContent class="sm:max-w-2xl bg-zinc-950 border-zinc-800 text-zinc-100 max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Создать задачу</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4 py-4">
                <div class="space-y-2">
                    <Label for="title">Название</Label>
                    <Input id="title" v-model="form.title" placeholder="Что нужно сделать" />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label>Исполнитель *</Label>
                        <SearchableSelect v-model="form.assignee_id" :options="userOptions" placeholder="Выберите исполнителя" />
                        <InputError :message="form.errors.assignee_id" />
                    </div>
                    <div class="space-y-2">
                        <Label for="deadline">Дедлайн</Label>
                        <Input id="deadline" v-model="form.deadline" type="date" />
                        <InputError :message="form.errors.deadline" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label>Описание</Label>
                    <RichTextEditor v-model="form.description" placeholder="Описание задачи..." />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="space-y-2">
                    <Label>Клиенты</Label>
                    <Input v-model="clientSearch" placeholder="Поиск клиента..." class="h-9" />
                    <div class="max-h-40 space-y-1 overflow-y-auto rounded-md border border-zinc-800 bg-zinc-900/50 p-2">
                        <label v-for="client in filteredClients" :key="client.id" class="flex cursor-pointer items-center gap-2 text-sm text-zinc-300">
                            <input type="checkbox" :checked="form.client_ids.includes(client.id)" class="rounded border-zinc-700 bg-zinc-900 text-blue-600" @change="toggleClient(client.id)" />
                            {{ client.name }}
                        </label>
                    </div>
                    <InputError :message="form.errors.client_ids" />
                </div>

                <div class="space-y-2">
                    <Label>Наблюдатели</Label>
                    <ObserverManager v-model="form.observers" :users="availableUsers" />
                </div>

                <div class="flex items-center gap-2">
                    <input id="is_active" type="checkbox" v-model="form.is_active" class="rounded border-zinc-700 bg-zinc-900 text-blue-600" />
                    <Label for="is_active" class="cursor-pointer">Активная задача</Label>
                </div>

                <DialogFooter class="justify-between border-t border-zinc-800 pt-4 sm:justify-between">
                    <Button type="button" variant="outline" @click="isOpen = false">Отмена</Button>
                    <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Создание...' : 'Создать' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
