<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';
import ObserverManager from '@/components/clients/ObserverManager.vue';
import TagSelector from '@/components/TagSelector.vue';
import clients from '@/routes/clients';
import { Plus, Trash2 } from 'lucide-vue-next';
import type { ClientType, ClientDetailType, ContactTypeInfo, Tag } from '@/types';
import { createEmptyContact } from '@/types/contacts';

const props = defineProps<{
    availableTypes: Record<string, string>;
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
    availableTags: Tag[];
}>();

const isOpen = ref(false);
const deletingContactIndex = ref<number | null>(null);
const deletingDetailIndex = ref<number | null>(null);

const form = useForm({
    name: '',
    type: 'individual' as ClientType,
    parent_id: null as number | null,
    is_active: true,
    bio: '',
    details: [] as { client_detail_type_id: number | string | null; custom_type_name: string; value: string; details: string }[],
    contacts: [] as { type: string; value: string; description: string }[],
    avatar: null as File | null,
    owner_id: null as number | null,
    observers: [] as number[],
    tags: [] as number[],
});

const page = usePage();
const authUserId = computed(() => (page.props as any).auth?.user?.id as number | undefined);
const avatarPreview = computed(() => form.avatar ? URL.createObjectURL(form.avatar) : null);

const ownerOptions = computed(() => props.availableOwners.map((u) => ({
    value: Number(u.id),
    label: Number(u.id) === authUserId.value ? `Я (${u.name})` : u.name,
})));
const createExcludeIds = computed(() => [authUserId.value, form.owner_id].filter((x): x is number => x != null));

const filteredDetailTypes = computed(() =>
    props.availableDetailTypes.filter((type) => type.client_types.includes(form.type)),
);
const detailTypeOptions = computed(() => [
    ...filteredDetailTypes.value.map((t) => ({ value: t.id as number | string, label: t.name })),
    { value: 'custom' as number | string, label: '+ Свой вариант...' },
]);

const getContactTypeInfo = (v: string) => props.availableContactTypes.find((t) => t.value === v);
const guardSelectDismiss = (e: Event) => {
    const t = e.target as HTMLElement | null;
    if (t?.closest?.('[data-searchable-panel]')) e.preventDefault();
};

const openDialog = () => {
    form.reset();
    form.clearErrors();
    form.contacts = [createEmptyContact()];
    deletingContactIndex.value = null;
    deletingDetailIndex.value = null;
    isOpen.value = true;
};

const handleFileChange = (e: Event) => {
    const t = e.target as HTMLInputElement;
    if (t.files && t.files[0]) form.avatar = t.files[0];
};
const addDetail = () => form.details.push({ client_detail_type_id: null, custom_type_name: '', value: '', details: '' });
const removeDetail = (i: number) => form.details.splice(i, 1);
const addContact = () => form.contacts.push(createEmptyContact());
const removeContact = (i: number) => form.contacts.splice(i, 1);

const submit = () => {
    form.transform((data) => ({
        ...data,
        contacts: data.contacts.filter((c: any) => c.value.trim() !== '').map((c: any) => ({ ...c, description: c.description || null })),
        details: data.details.map((d: any) => ({
            ...d,
            client_detail_type_id: d.client_detail_type_id === 'custom' ? null : d.client_detail_type_id,
            custom_type_name: d.custom_type_name || null,
            details: d.details || null,
        })),
    })).post(clients.store.url(), {
        forceFormData: true,
        onSuccess: () => { isOpen.value = false; form.reset(); },
    });
};

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen" :modal="false">
        <DialogContent
            :trap-focus="false"
            @pointer-down-outside="guardSelectDismiss"
            @focus-outside="guardSelectDismiss"
            @interact-outside="guardSelectDismiss"
            class="sm:max-w-5xl flex flex-col gap-0 p-0 bg-zinc-950 border-zinc-800 text-zinc-100 max-h-[90vh]"
        >
            <DialogHeader class="shrink-0 border-b border-zinc-800 px-6 py-4">
                <DialogTitle>Создать клиента</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submit" class="flex flex-1 flex-col overflow-hidden">
                <div class="flex-1 overflow-y-auto px-6 py-4">
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Левая колонка -->
                        <div class="space-y-6">
                            <section class="space-y-3">
                                <h3 class="text-sm font-semibold uppercase tracking-wider text-zinc-400">Основное</h3>
                                <div class="flex items-center gap-4">
                                    <img v-if="avatarPreview" :src="avatarPreview" class="h-16 w-16 rounded-full border border-zinc-700 object-cover" />
                                    <div v-else class="flex h-16 w-16 items-center justify-center rounded-full border border-zinc-700 bg-zinc-800 text-xs text-zinc-500">Нет</div>
                                    <input type="file" @change="handleFileChange" accept="image/*" class="block w-full text-sm text-zinc-400 file:mr-4 file:rounded-md file:border-0 file:bg-zinc-800 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-zinc-200 hover:file:bg-zinc-700" />
                                </div>
                                <InputError :message="form.errors.avatar" />
                                <div class="space-y-2">
                                    <Label for="name">Название / ФИО</Label>
                                    <Input id="name" v-model="form.name" placeholder="Иванов И.И." />
                                    <InputError :message="form.errors.name" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="type">Тип клиента</Label>
                                    <select id="type" v-model="form.type" class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                                        <option v-for="(label, value) in availableTypes" :key="value" :value="value">{{ label }}</option>
                                    </select>
                                    <InputError :message="form.errors.type" />
                                </div>
                                <div v-if="form.type === 'employee'" class="space-y-2">
                                    <Label for="parent_id">Компания (работодатель)</Label>
                                    <select id="parent_id" v-model="form.parent_id" class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                                        <option :value="null">Не выбрана</option>
                                        <option v-for="c in availableCompanies" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                    <InputError :message="form.errors.parent_id" />
                                </div>
                                <div class="flex items-center space-x-2">
                                    <input id="is_active" type="checkbox" v-model="form.is_active" class="rounded border-zinc-700 bg-zinc-900 text-blue-600 focus:ring-blue-600" />
                                    <Label for="is_active" class="cursor-pointer">Активный клиент</Label>
                                </div>
                            </section>

                            <section class="space-y-3 border-t border-zinc-800 pt-4">
                                <h3 class="text-sm font-semibold uppercase tracking-wider text-zinc-400">Менеджеры</h3>
                                <div class="space-y-2">
                                    <Label>Владелец *</Label>
                                    <SearchableSelect v-model="form.owner_id" :options="ownerOptions" placeholder="Выберите владельца" />
                                    <InputError :message="form.errors.owner_id" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Наблюдатели</Label>
                                    <ObserverManager v-model="form.observers" :users="availableUsers" :exclude-ids="createExcludeIds" />
                                    <InputError :message="form.errors.observers" />
                                </div>
                            </section>

                            <section class="space-y-2 border-t border-zinc-800 pt-4">
                                <Label>Теги</Label>
                                <TagSelector v-model="form.tags" :options="availableTags" />
                                <InputError :message="form.errors.tags" />
                            </section>

                            <section class="space-y-2 border-t border-zinc-800 pt-4">
                                <Label for="bio">Описание</Label>
                                <textarea id="bio" v-model="form.bio" rows="4" class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-700" placeholder="Описание клиента..."></textarea>
                                <InputError :message="form.errors.bio" />
                            </section>
                        </div>

                        <!-- Правая колонка -->
                        <div class="space-y-6">
                            <section class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-zinc-400">Контакты</h3>
                                    <Button type="button" variant="ghost" size="sm" class="h-8 gap-1" @click="addContact"><Plus class="h-4 w-4" /> Добавить</Button>
                                </div>
                                <div v-for="(contact, index) in form.contacts" :key="index" class="space-y-2">
                                    <div class="flex items-start gap-2">
                                        <select v-model="contact.type" class="w-1/3 rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                                            <option v-for="t in availableContactTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                                        </select>
                                        <Input v-model="contact.value" :placeholder="getContactTypeInfo(contact.type)?.placeholder || 'Значение'" class="flex-1" />
                                        <Button v-if="deletingContactIndex !== index" type="button" variant="ghost" size="icon" class="text-zinc-500 hover:text-red-500" @click="deletingContactIndex = index"><Trash2 class="h-4 w-4" /></Button>
                                        <div v-else class="ml-auto flex items-center gap-2">
                                            <span class="text-xs text-zinc-400">Удалить?</span>
                                            <Button type="button" variant="destructive" size="sm" @click="removeContact(index); deletingContactIndex = null">Да</Button>
                                            <Button type="button" variant="outline" size="sm" @click="deletingContactIndex = null">Нет</Button>
                                        </div>
                                    </div>
                                    <div class="ml-[33.33%]">
                                        <Input v-model="contact.description" :placeholder="getContactTypeInfo(contact.type)?.needsDescription ? 'Обязательно: LinkedIn, рабочий и т.д.' : 'Комментарий (необязательно)'" class="text-xs" :class="{ 'border-yellow-600 focus:ring-yellow-600': getContactTypeInfo(contact.type)?.needsDescription && !contact.description }" />
                                        <InputError :message="form.errors[`contacts.${index}.description`]" />
                                    </div>
                                </div>
                            </section>

                            <section class="space-y-3 border-t border-zinc-800 pt-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-zinc-400">Характеристики</h3>
                                    <Button type="button" variant="ghost" size="sm" class="h-8 gap-1" @click="addDetail"><Plus class="h-4 w-4" /> Добавить</Button>
                                </div>
                                <div v-if="form.details.length === 0" class="text-sm italic text-zinc-500">Характеристики не добавлены</div>
                                <div v-for="(detail, index) in form.details" :key="index" class="space-y-2 rounded-lg border border-zinc-700/50 bg-zinc-800/50 p-3">
                                    <div class="flex items-start gap-2">
                                        <SearchableSelect
                                            v-model="detail.client_detail_type_id"
                                            :options="detailTypeOptions"
                                            allow-empty
                                            empty-label="Выберите тип"
                                            placeholder="Выберите тип"
                                            class="w-1/3"
                                        />

                                        <Input
                                            v-if="detail.client_detail_type_id === 'custom'"
                                            v-model="detail.custom_type_name"
                                            placeholder="Название новой характеристики"
                                            class="flex-1"
                                        />
                                        <Input
                                            v-else
                                            v-model="detail.value"
                                            placeholder="Значение"
                                            class="flex-1"
                                        />

                                        <Button
                                            v-if="deletingDetailIndex !== index"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="text-zinc-500 hover:text-red-500"
                                            @click="deletingDetailIndex = index"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                        <div v-else class="ml-auto flex items-center gap-2">
                                            <span class="text-xs text-zinc-400">Удалить?</span>
                                            <Button type="button" variant="destructive" size="sm" @click="removeDetail(index); deletingDetailIndex = null">Да</Button>
                                            <Button type="button" variant="outline" size="sm" @click="deletingDetailIndex = null">Нет</Button>
                                        </div>
                                    </div>
                                    <div v-if="detail.client_detail_type_id === 'custom'" class="ml-[33.33%]">
                                        <Input v-model="detail.value" placeholder="Значение" class="text-xs" />
                                    </div>

                                    <div class="ml-[33.33%]">
                                        <Input v-model="detail.details" placeholder="Примечание (необязательно)" class="text-xs" />
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>

                <DialogFooter class="shrink-0 justify-between border-t border-zinc-800 px-6 py-4 sm:justify-between">
                    <Button type="button" variant="outline" @click="isOpen = false">Отмена</Button>
                    <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Создание...' : 'Создать' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
