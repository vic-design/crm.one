<script setup lang="ts">
import axios from 'axios';
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/ui/SearchableSelect.vue';
import ObserverManager from '@/components/clients/ObserverManager.vue';
import clients from '@/routes/clients';
import { Plus, Trash2, Lock } from 'lucide-vue-next';
import type {
    Client,
    ClientType,
    ClientDetailType,
    ClientDetailTypeScope,
    ContactTypeInfo,
    ClientManagerItem,
} from '@/types';
import { createEmptyContact } from '@/types/contacts';

const props = defineProps<{
    availableTypes: Record<string, string>;
    availableDetailTypes: ClientDetailType[];
    availableContactTypes: ContactTypeInfo[];
    availableCompanies: { id: number; name: string }[];
    availableOwners: { id: number; name: string }[];
    availableUsers: { id: number; name: string }[];
}>();

const isOpen = ref(false);
const currentClient = ref<Client | null>(null);
const canEditCreator = ref(false);
const canManageManagers = ref(false);
const loadedManagers = ref<ClientManagerItem[]>([]);

const form = useForm({
    name: '',
    type: 'individual' as ClientType,
    parent_id: null as number | null,
    is_active: true,
    bio: '',
    details: [] as {
        id?: number;
        client_detail_type_id: number | string | null;
        custom_type_name: string;
        value: string;
        details: string;
    }[],
    contacts: [] as {
        type: string;
        value: string;
        description: string;
    }[],
    avatar: null as File | null,
    creator_id: null as number | null,
    owner_id: null as number | null,
    observers: [] as number[],
});

const page = usePage();
const authUserId = computed(() => (page.props as any).auth?.user?.id as number | undefined);


const ownerOptions = computed(() =>
    props.availableOwners.map((u) => ({
        id: u.id,
        label: u.id === authUserId.value ? `Я (${u.name})` : u.name,
    })),
);

// 'managers' — серверный ключ ошибки, не поле формы: FormDataErrors его не знает
const serverErrors = computed(() => form.errors as Record<string, string | undefined>);

const avatarPreview = computed(() => {
    return form.avatar ? URL.createObjectURL(form.avatar) : null;
});

const openDialog = async (client: Client) => {
    currentClient.value = client;

    form.name = client.name;
    form.type = client.type;
    form.parent_id = client.parent_id;
    form.is_active = client.is_active;
    form.bio = '';
    form.details = [];
    form.contacts = [];
    form.avatar = null;
    form.creator_id = null;
    form.owner_id = null;
    form.observers = [];

    try {
        const { data } = await axios.get(`/api/clients/${client.id}/edit-data`);
        const profile = data.profile;

        form.bio = profile?.bio || '';
        form.details = profile?.details?.length
            ? profile.details.map((d: any) => ({
                id: d.id,
                client_detail_type_id: d.client_detail_type_id,
                custom_type_name: d.custom_type_name || '',
                value: d.value,
                details: d.details || '',
                }))
            : [];
        form.contacts = profile?.contacts?.length
            ? profile.contacts.map((c: any) => ({
                type: c.type,
                value: c.value,
                description: c.description || '',
                }))
            : [createEmptyContact()];

        const managers = data.managers as ClientManagerItem[];
        loadedManagers.value = managers;

        const creator = managers.find((m) => m.role === 'creator');
        form.creator_id = creator ? Number(creator.id) : null;
        form.owner_id = data.effective_owner_id != null ? Number(data.effective_owner_id) : null;
        form.observers = managers.filter((m) => m.role === 'observer').map((m) => Number(m.id));
        canManageManagers.value = data.can_manage_managers;
        canEditCreator.value = data.can_edit_creator;
    } catch (e) {
        form.bio = '';
        form.details = [];
        form.contacts = [createEmptyContact()];
    }

    form.clearErrors();
    isOpen.value = true;
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.avatar = target.files[0];
    }
};

const addDetail = () => {
    form.details.push({
        client_detail_type_id: null,
        custom_type_name: '',
        value: '',
        details: '',
    });
};

const removeDetail = (index: number) => {
    form.details.splice(index, 1);
};

const addContact = () => {
    form.contacts.push(createEmptyContact());
};

const removeContact = (index: number) => {
    form.contacts.splice(index, 1);
};

const guardSelectDismiss = (e: Event) => {
    const t = e.target as HTMLElement | null;
    if (t?.closest?.('[data-searchable-panel]')) e.preventDefault();
};

const filteredDetailTypes = computed(() => {
    return props.availableDetailTypes.filter(
        (t) => t.client_type === form.type || t.client_type === ('both' as ClientDetailTypeScope)
    );
});

const getContactTypeInfo = (value: string): ContactTypeInfo | undefined => {
    return props.availableContactTypes.find((t) => t.value === value);
};

const submit = () => {
    if (!currentClient.value) return;

    form
        .transform((data) => ({
            ...data,
            contacts: data.contacts
                .filter((c: any) => c.value.trim() !== '')
                .map((c: any) => ({ ...c, description: c.description || null })),
            details: data.details.map((d: any) => ({
                ...d,
                client_detail_type_id: d.client_detail_type_id === 'custom' ? null : d.client_detail_type_id,
                custom_type_name: d.custom_type_name || null,
                details: d.details || null,
            })),
            ...(canManageManagers.value
                ? {
                    managers: [
                    { user_id: data.creator_id, role: 'creator' as const },
                    ...(data.owner_id !== data.creator_id
                        ? [{ user_id: data.owner_id, role: 'owner' as const }]
                        : []),
                    ...data.observers
                        .filter((id: number) => id !== data.creator_id && id !== data.owner_id)
                        .map((id: number) => ({ user_id: id, role: 'observer' as const })),
                    ],
                }
                : {}),
            }))
            .put(clients.update.url({ client: currentClient.value.id }), {
            onSuccess: () => {
                isOpen.value = false;
                form.reset();
            },
        });
};

const deletingContactIndex = ref<number | null>(null);
const deletingDetailIndex = ref<number | null>(null);

const getDetailTypeName = (typeId: number | string | null): string | null => {
    if (!typeId) return null;
    const type = props.availableDetailTypes.find(t => t.id === Number(typeId));
    return type?.name || null;
};

const creatorOptions = computed(() => {
    const list = props.availableUsers.map((u) => ({ value: Number(u.id), label: u.name }));
    if (form.creator_id !== null && !list.some((u) => u.value === form.creator_id)) {
        const m = loadedManagers.value.find((x) => Number(x.id) === form.creator_id);
        list.unshift({ value: form.creator_id, label: m?.name ?? `#${form.creator_id}` });
    }
    return list;
});

const ownerSelectOptions = computed(() => {
    const list = props.availableOwners.map((u) => ({
        value: Number(u.id),
        label: Number(u.id) === authUserId.value ? `Я (${u.name})` : u.name,
    }));
    if (form.owner_id !== null && !list.some((u) => u.value === form.owner_id)) {
        const m = loadedManagers.value.find((x) => Number(x.id) === form.owner_id);
        list.unshift({ value: form.owner_id, label: m?.name ?? `#${form.owner_id}` });
    }
    return list;
});

const detailTypeOptions = computed(() => [
    ...filteredDetailTypes.value.map((t) => ({ value: t.id as number | string, label: t.name })),
    { value: 'custom' as number | string, label: '+ Свой вариант...' },
]);

const observerOptions = computed(() =>
    props.availableUsers
        .map((u) => ({ id: Number(u.id), name: u.name }))
        .filter((u) => u.id !== form.creator_id && u.id !== form.owner_id),
);

const editExcludeIds = computed(() =>
    [form.creator_id, form.owner_id].filter((x): x is number => x !== null),
);

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen" :modal="false">
        <DialogContent
            :trap-focus="false"
            @pointer-down-outside="guardSelectDismiss"
            @focus-outside="guardSelectDismiss"
            @interact-outside="guardSelectDismiss"
            class="sm:max-w-175 bg-zinc-950 border-zinc-800 text-zinc-100 max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Редактировать клиента</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4 py-4">
                <!-- Секция: Основное -->
                <div class="space-y-4">
                    <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Основное</h3>

                    <div class="space-y-2">
                        <Label>Аватар / Логотип</Label>
                        <div class="flex items-center gap-4">
                            <img v-if="avatarPreview" :src="avatarPreview" class="w-16 h-16 rounded-full object-cover border border-zinc-700" />
                            <img v-else-if="currentClient?.avatar_url" :src="currentClient.avatar_url" class="w-16 h-16 rounded-full object-cover border border-zinc-700" />
                            <div v-else class="w-16 h-16 rounded-full bg-zinc-800 flex items-center justify-center text-zinc-500 border border-zinc-700">
                                <span class="text-xs">Нет</span>
                            </div>
                            <input type="file" @change="handleFileChange" accept="image/*" class="block w-full text-sm text-zinc-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-zinc-800 file:text-zinc-200 hover:file:bg-zinc-700" />
                        </div>
                        <InputError :message="form.errors.avatar" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="name">Название / ФИО</Label>
                            <Input id="name" v-model="form.name" type="text" placeholder="Иванов И.И." />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="space-y-2">
                            <Label for="type">Тип клиента</Label>
                            <select
                                id="type"
                                v-model="form.type"
                                class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                            >
                                <option v-for="(label, value) in availableTypes" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                            <InputError :message="form.errors.type" />
                        </div>
                    </div>

                    <!-- Показывается только для сотрудников -->
                    <div v-if="form.type === 'employee'" class="space-y-2">
                        <Label for="parent_id">Компания (работодатель)</Label>
                        <select
                            id="parent_id"
                            v-model="form.parent_id"
                            class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                        >
                            <option :value="null">Не выбрана</option>
                            <option v-for="company in availableCompanies" :key="company.id" :value="company.id">
                                {{ company.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.parent_id" />
                    </div>

                    <div class="flex items-center space-x-2">
                        <input
                            id="is_active"
                            type="checkbox"
                            v-model="form.is_active"
                            class="rounded border-zinc-700 bg-zinc-900 text-blue-600 focus:ring-blue-600"
                        />
                        <Label for="is_active" class="cursor-pointer">Активный клиент</Label>
                    </div>

                    <fieldset :disabled="!canManageManagers" class="space-y-4 pt-4 border-t border-zinc-800"
                        :class="{ 'opacity-50 pointer-events-none': !canManageManagers }">
                        <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Менеджеры</h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5">
                                    <Lock class="h-3.5 w-3.5 text-zinc-500" /> Создатель
                                </Label>
                                <SearchableSelect v-model="form.creator_id" :options="creatorOptions" :disabled="!canEditCreator" placeholder="Нет создателя" />
                            </div>

                            <div class="space-y-2">
                                <Label>Владелец *</Label>
                                <SearchableSelect v-model="form.owner_id" :options="ownerSelectOptions" placeholder="Выберите владельца" />
                                <InputError :message="form.errors.owner_id" />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <Label>Наблюдатели</Label>
                            <ObserverManager v-model="form.observers" :users="availableUsers" :exclude-ids="editExcludeIds" />
                        </div>

                        <InputError :message="serverErrors.managers" />
                    </fieldset>

                </div>

                <!-- Секция: Контакты -->
                <div class="space-y-4 pt-4 border-t border-zinc-800">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Контакты</h3>
                        <Button type="button" variant="ghost" size="sm" class="h-8 gap-1" @click="addContact">
                            <Plus class="h-4 w-4" /> Добавить
                        </Button>
                    </div>

                    <div class="space-y-3">
                        <div v-for="(contact, index) in form.contacts" :key="index" class="space-y-2">
                            <div class="flex gap-2 items-start">
                                <select
                                    v-model="contact.type"
                                    class="w-1/3 rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                                >
                                    <option v-for="type in availableContactTypes" :key="type.value" :value="type.value">
                                        {{ type.label }}
                                    </option>
                                </select>
                                <Input
                                    v-model="contact.value"
                                    :placeholder="getContactTypeInfo(contact.type)?.placeholder || 'Значение'"
                                    class="flex-1"
                                />
                                <Button
                                    v-if="deletingContactIndex !== index"
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="text-zinc-500 hover:text-red-500"
                                    @click="deletingContactIndex = index"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                                <div v-else class="flex items-center gap-2 ml-auto">
                                    <span class="text-xs text-zinc-400">Удалить?</span>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        @click="removeContact(index); deletingContactIndex = null"
                                    >
                                        Да
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="deletingContactIndex = null"
                                    >
                                        Нет
                                    </Button>
                                </div>
                            </div>
                            <div class="ml-[33.33%]">
                                <Input
                                    v-model="contact.description"
                                    :placeholder="getContactTypeInfo(contact.type)?.needsDescription ? 'Обязательно: LinkedIn, рабочий и т.д.' : 'Комментарий (необязательно)'"
                                    class="text-xs"
                                    :class="{
                                        'border-yellow-600 focus:ring-yellow-600': getContactTypeInfo(contact.type)?.needsDescription && !contact.description
                                    }"
                                />
                                <InputError :message="form.errors[`contacts.${index}.description`]" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Секция: Характеристики -->
                <div class="space-y-4 pt-4 border-t border-zinc-800">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Характеристики</h3>
                        <Button type="button" variant="ghost" size="sm" class="h-8 gap-1" @click="addDetail">
                            <Plus class="h-4 w-4" /> Добавить
                        </Button>
                    </div>

                    <div v-if="form.details.length === 0" class="text-sm text-zinc-500 italic">
                        Характеристики не добавлены
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="(detail, index) in form.details"
                            :key="index"
                            class="space-y-2 p-3 bg-zinc-800/50 rounded-lg border border-zinc-700/50"
                        >
                            <div class="flex gap-2 items-start">
                                <div v-if="detail.id" class="w-1/3 flex items-center gap-2 px-3 py-2 text-sm text-zinc-100">
                                    <Lock class="h-3.5 w-3.5 text-zinc-100" />
                                    <span>{{ getDetailTypeName(detail.client_detail_type_id) || detail.custom_type_name || 'Неизвестный тип' }}</span>
                                </div>

                                <SearchableSelect
                                    v-else
                                    v-model="detail.client_detail_type_id"
                                    :options="detailTypeOptions"
                                    allow-empty
                                    empty-label="Выберите тип"
                                    placeholder="Выберите тип"
                                    class="w-1/3"
                                />

                                <Input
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
                                <div v-else class="flex items-center gap-2 ml-auto">
                                    <span class="text-xs text-zinc-400">Удалить?</span>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        @click="removeDetail(index); deletingDetailIndex = null"
                                    >
                                        Да
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="deletingDetailIndex = null"
                                    >
                                        Нет
                                    </Button>
                                </div>
                            </div>

                            <!-- Поле для кастомного названия -->
                            <div v-if="detail.client_detail_type_id === 'custom'" class="ml-[33.33%]">
                                <Input
                                    v-model="detail.custom_type_name"
                                    placeholder="Название новой характеристики"
                                    class="text-xs"
                                />
                            </div>

                            <div class="ml-[33.33%]">
                                <Input
                                    v-model="detail.details"
                                    placeholder="Примечание (необязательно)"
                                    class="text-xs"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Секция: Описание -->
                <div class="space-y-2 pt-4 border-t border-zinc-800">
                    <Label for="bio">Комментарий / Примечание</Label>
                    <textarea
                        id="bio"
                        v-model="form.bio"
                        rows="3"
                        class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                        placeholder="Введите дополнительную информацию..."
                    ></textarea>
                    <InputError :message="form.errors.bio" />
                </div>

                <DialogFooter class="pt-4 border-t border-zinc-800 justify-between sm:justify-between">
                    <Button type="button" variant="outline" @click="isOpen = false">Отмена</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Сохранение...' : 'Сохранить' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
