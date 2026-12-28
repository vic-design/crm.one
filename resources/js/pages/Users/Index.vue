<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, User, UserListResponse, UserFilters, Tag, ContactTypeInfo } from '@/types';
import users from '@/routes/management/users';
import Input from '@/components/ui/input/Input.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import Button from '@/components/ui/button/Button.vue';
import { Pencil, Plus, Trash, ArrowUp, ArrowDown, ArrowUpDown, X } from 'lucide-vue-next';
import { usePermission } from '@/composables/usePermission';
import { useTable } from '@/composables/useTable';
import { roleBadge } from '@/lib/role-meta';
import RoleFilter from '@/components/filters/RoleFilter.vue';
import TagFilter from '@/components/filters/TagFilter.vue';
import UserCreateDialog from './Partials/UserCreateDialog.vue';
import UserEditDialog from './Partials/UserEditDialog.vue';
import UserDeleteDialog from './Partials/UserDeleteDialog.vue';
import Pagination from '@/components/pagination/Index.vue';

const props = defineProps<{
    userList: UserListResponse;
    availableRoles: { id: number; name: string }[];
    availableTags: Tag[];
    availableContactTypes: ContactTypeInfo[];
    filters?: UserFilters;
    perPageOptions?: number[];
}>();

const { can } = usePermission();

const breadCrumbs: BreadcrumbItem[] = [
    { title: 'Пользователи', href: users.index().url },
];

const { filters, sortColumn, sortDirection, toggleSort, resetFilters } =
    useTable<UserFilters>(users.index().url, props.filters);

const selectedRoles = ref<string[]>(props.filters?.roles ?? []);
const selectedTags = ref<number[]>(props.filters?.tags ?? []);
const currentPerPage = ref(props.userList.per_page || 20);
const currentUser = ref<User | null>(null);

watch(selectedRoles, (v) => { filters.value.roles = v.length > 0 ? v : undefined; });
watch(selectedTags, (v) => { filters.value.tags = v.length > 0 ? v : undefined; });
watch(currentPerPage, (v) => { filters.value.per_page = v; });
watch(() => props.filters?.per_page, (v) => { if (v && v !== currentPerPage.value) currentPerPage.value = v; });

const hasActiveFilters = computed(() =>
    filters.value.search || selectedRoles.value.length > 0 || selectedTags.value.length > 0);

const resetAllFilters = () => {
    selectedRoles.value = [];
    selectedTags.value = [];
    resetFilters();
};

const createDialogRef = ref<InstanceType<typeof UserCreateDialog> | null>(null);
const editDialogRef = ref<InstanceType<typeof UserEditDialog> | null>(null);
const deleteDialogRef = ref<InstanceType<typeof UserDeleteDialog> | null>(null);

const openEdit = (user: User) => {
    currentUser.value = user;
    editDialogRef.value?.openDialog(user);
};

const getPageNumber = (index: number) =>
    (props.userList.current_page - 1) * props.userList.per_page + index + 1;
</script>

<template>
    <Head title="Пользователи" />
    <AppLayout :breadcrumbs="breadCrumbs">
        <div class="space-y-6 p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-bold text-white">Пользователи</h1>
                <Button v-if="can('create users')" @click="createDialogRef?.openDialog()">
                    <Plus class="mr-2 h-4 w-4" /> Создать
                </Button>
            </div>

            <div class="flex w-full flex-col items-start gap-3 sm:flex-row sm:items-center">
                <div class="w-full max-w-md sm:w-auto sm:flex-1">
                    <Input v-model="filters.search" type="text" placeholder="Поиск по имени или email..." class="h-9 w-full" />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <RoleFilter v-model="selectedRoles" :options="availableRoles" label="Роли" />
                    <TagFilter v-model="selectedTags" :options="availableTags" label="Теги" />
                    <Button v-if="hasActiveFilters" variant="ghost" size="sm" class="h-9 text-zinc-400 hover:text-zinc-100" @click="resetAllFilters">
                        <X class="mr-1.5 h-3.5 w-3.5" /> Сбросить всё
                    </Button>
                </div>
            </div>

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-20">№</TableHead>
                        <TableHead class="cursor-pointer select-none transition-colors hover:bg-zinc-800/50" @click="toggleSort('name')">
                            <div class="flex items-center gap-2">
                                Имя
                                <ArrowUpDown v-if="sortColumn !== 'name'" class="h-4 w-4 text-zinc-500" />
                                <ArrowUp v-else-if="sortDirection === 'asc'" class="h-4 w-4 text-blue-500" />
                                <ArrowDown v-else class="h-4 w-4 text-blue-500" />
                            </div>
                        </TableHead>
                        <TableHead class="cursor-pointer select-none transition-colors hover:bg-zinc-800/50" @click="toggleSort('email')">
                            <div class="flex items-center gap-2">
                                Email
                                <ArrowUpDown v-if="sortColumn !== 'email'" class="h-4 w-4 text-zinc-500" />
                                <ArrowUp v-else-if="sortDirection === 'asc'" class="h-4 w-4 text-blue-500" />
                                <ArrowDown v-else class="h-4 w-4 text-blue-500" />
                            </div>
                        </TableHead>
                        <TableHead>Роли</TableHead>
                        <TableHead>Теги</TableHead>
                        <TableHead class="w-30 text-right">Действия</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="(user, index) in userList.data" :key="user.id" class="transition-colors hover:bg-zinc-900/40">
                        <TableCell class="font-medium text-zinc-400">{{ getPageNumber(index) }}</TableCell>
                        <TableCell class="font-medium text-white">
                            <Link :href="users.show({ user: user.id }).url" class="transition-colors hover:text-blue-400">
                                {{ user.name }}
                            </Link>
                        </TableCell>
                        <TableCell class="text-zinc-300">{{ user.email }}</TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <span v-for="role in user.roles" :key="role.id"
                                    class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium"
                                    :class="roleBadge(role.name)">
                                    {{ role.name }}
                                </span>
                                <span v-if="!user.roles || user.roles.length === 0" class="text-xs italic text-zinc-500">Нет ролей</span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <span v-for="tag in user.tags" :key="tag.id"
                                    class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium"
                                    :style="{
                                        backgroundColor: tag.color ? tag.color + '20' : '#3f3f46',
                                        color: tag.color || '#d4d4d8',
                                        borderColor: tag.color ? tag.color + '50' : '#52525b',
                                    }">
                                    {{ tag.name }}
                                </span>
                                <span v-if="!user.tags || user.tags.length === 0" class="text-xs italic text-zinc-500">Нет тегов</span>
                            </div>
                        </TableCell>
                        <TableCell class="space-x-2 whitespace-nowrap text-right">
                            <Button v-if="can('edit users')" type="button" variant="outline" size="icon" class="h-8 w-8" @click="openEdit(user)">
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button v-if="can('delete users')" type="button" variant="destructive" size="icon" class="h-8 w-8" @click="deleteDialogRef?.openDialog(user.id, user.name)">
                                <Trash class="h-4 w-4" />
                            </Button>
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="userList.data.length === 0">
                        <TableCell colspan="6" class="h-24 text-center text-zinc-500">
                            Пользователи не найдены
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <Pagination
                v-model:per-page="currentPerPage"
                :total="userList.total"
                :current-page="userList.current_page"
                :links="userList.links"
                :prev-page-url="userList.prev_page_url"
                :next-page-url="userList.next_page_url"
                :per-page-options="perPageOptions || [20, 30, 50]"
            />

            <UserCreateDialog
                ref="createDialogRef"
                :available-roles="availableRoles"
                :available-tags="availableTags"
                :available-contact-types="availableContactTypes"
            />
            <UserEditDialog
                ref="editDialogRef"
                :available-roles="availableRoles"
                :available-tags="availableTags"
                :available-contact-types="availableContactTypes"
            />
            <UserDeleteDialog ref="deleteDialogRef" />
        </div>
    </AppLayout>
</template>
