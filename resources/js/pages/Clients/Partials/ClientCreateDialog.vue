<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import InputError from '@/components/InputError.vue';
import clients from '@/routes/clients';
import { Plus, Trash2 } from 'lucide-vue-next';
import type {
    ClientType,
    ClientDetailType,
    ClientDetailTypeScope,
    ContactTypeInfo,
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

const form = useForm({
    name: '',
    type: 'individual' as ClientType,
    parent_id: null as number | null,
    is_active: true,
    bio: '',
    details: [] as {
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
    owner_id: null as number | null,
    observers: [] as number[],
});

const avatarPreview = computed(() => {
    return form.avatar ? URL.createObjectURL(form.avatar) : null;
});

const openDialog = () => {
    form.reset();
    form.clearErrors();
    form.contacts = [createEmptyContact()];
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

const filteredDetailTypes = computed(() => {
    return props.availableDetailTypes.filter(
        (t) => t.client_type === form.type || t.client_type === ('both' as ClientDetailTypeScope)
    );
});

const getContactTypeInfo = (value: string): ContactTypeInfo | undefined => {
    return props.availableContactTypes.find((t) => t.value === value);
};

const submit = () => {
    form.transform((data) => ({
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
    }))
    .post(clients.store.url(), {
        forceFormData: true,
        onSuccess: () => {
            isOpen.value = false;
            form.reset();
        },
    });
};

const page = usePage();
const authUserId = computed(() => (page.props as any).auth?.user?.id as number | undefined);

const ownerOptions = computed(() =>
  props.availableOwners.map((u) => ({
    id: u.id,
    label: u.id === authUserId.value ? `Я (${u.name})` : u.name,
  })),
);

const observerOptions = computed(() =>
  props.availableUsers.filter((u) => u.id !== authUserId.value && u.id !== form.owner_id),
);

defineExpose({ openDialog });
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent class="sm:max-w-175 bg-zinc-950 border-zinc-800 text-zinc-100 max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Создать клиента</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4 py-4">
                <!-- Секция: Основное -->
                <div class="space-y-4">
                    <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Основное</h3>

                    <div class="space-y-2">
                        <Label>Аватар / Логотип</Label>
                        <div class="flex items-center gap-4">
                            <img v-if="avatarPreview" :src="avatarPreview" class="w-16 h-16 rounded-full object-cover border border-zinc-700" />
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

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="owner_id">Владелец *</Label>
                            <select id="owner_id" v-model="form.owner_id"
                            class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                            <option :value="null" disabled>Выберите владельца</option>
                            <option v-for="u in ownerOptions" :key="u.id" :value="u.id">{{ u.label }}</option>
                            </select>
                            <InputError :message="form.errors.owner_id" />
                        </div>

                        <div class="space-y-2">
                            <Label for="observers">Наблюдатели</Label>
                            <select id="observers" v-model="form.observers" multiple size="4"
                            class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700">
                            <option v-for="u in observerOptions" :key="u.id" :value="u.id">{{ u.name }}</option>
                            </select>
                            <InputError :message="form.errors.observers" />
                        </div>
                    </div>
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
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="text-zinc-500 hover:text-red-500"
                                    @click="removeContact(index)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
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
                                <select
                                    v-model="detail.client_detail_type_id"
                                    class="w-1/3 rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                                >
                                    <option :value="null">Выберите тип</option>
                                    <option
                                        v-for="type in filteredDetailTypes"
                                        :key="type.id"
                                        :value="type.id"
                                    >
                                        {{ type.name }}
                                    </option>
                                    <option value="custom">+ Свой вариант...</option>
                                </select>

                                <Input
                                    v-model="detail.value"
                                    placeholder="Значение"
                                    class="flex-1"
                                />

                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="text-zinc-500 hover:text-red-500"
                                    @click="removeDetail(index)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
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

                <p class="text-xs text-zinc-500 mt-2">Все поля, отмеченные звёздочкой, обязательны для заполнения.</p>

                <DialogFooter class="pt-4 border-t border-zinc-800 justify-between sm:justify-between">
                    <Button type="button" variant="outline" @click="isOpen = false">Отмена</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Создание...' : 'Создать' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
