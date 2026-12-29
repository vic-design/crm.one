<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Tag } from '@/types';
import { TAGGABLE_ROUTE_MODULES } from '@/types/tags';
import tags from '@/routes/tags';
import { ArrowLeft } from 'lucide-vue-next';
import { useBack } from '@/composables/useBack';
import FloatingBackButton from '@/components/FloatingBackButton.vue';

const props = defineProps<{
    tag: Tag;
    sections: {
        type: string;
        label: string;
        items: {
            id: number;
            name: string;
            avatar_url: string | null;
            subtitle: string | null;
        }[];
    }[];
}>();

const breadcrumbs = [
    { title: 'Теги', href: tags.index().url },
    { title: props.tag.name, href: tags.show({ tag: props.tag.id }).url }
];

const { goBack } = useBack(tags.index().url);

const itemHref = (type: string, id: number): string =>
    TAGGABLE_ROUTE_MODULES[type].show({ [type]: id }).url;

</script>

<template>
    <Head :title="`Тег: ${tag.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">

            <!-- Заголовок тега -->
            <div class="flex items-center gap-4">
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-md border border-zinc-700 bg-zinc-800 h-10 w-10 text-zinc-300 hover:bg-zinc-700"
                    @click="goBack"
                >
                    <ArrowLeft class="h-4 w-4" />
                </button>
                <div
                    class="w-12 h-12 rounded-lg border"
                    :style="{
                        backgroundColor: tag.color + '20',
                        borderColor: tag.color + '50'
                    }"
                ></div>
                <div>
                    <h1 class="text-2xl font-bold text-white">{{ tag.name }}</h1>
                    <p class="text-sm text-zinc-400">Slug: {{ tag.slug }}</p>
                </div>
            </div>

            <!-- Динамические секции из enum -->
            <div
                v-for="section in sections"
                :key="section.type"
                class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4"
            >
                <h2 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                    {{ section.label }}
                    <span class="text-sm font-normal text-zinc-400">({{ section.items.length }})</span>
                </h2>

                <div v-if="section.items.length" class="space-y-2">
                    <Link
                        v-for="item in section.items"
                        :key="item.id"
                        :href="itemHref(section.type, item.id)"
                        class="flex items-center gap-3 p-3 bg-zinc-900 rounded-lg hover:bg-zinc-800 transition-colors"
                    >
                        <img
                            v-if="item.avatar_url"
                            :src="item.avatar_url"
                            class="w-10 h-10 rounded-full object-cover"
                        />
                        <div
                            v-else
                            class="w-10 h-10 rounded-full bg-zinc-800 flex items-center justify-center text-zinc-500 text-sm font-medium"
                        >
                            {{ item.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="flex-1">
                            <p class="font-medium text-white">{{ item.name }}</p>
                            <p v-if="item.subtitle" class="text-sm text-zinc-400">{{ item.subtitle }}</p>
                        </div>
                        <span class="text-blue-400 text-sm">Перейти →</span>
                    </Link>
                </div>
                <p v-else class="text-zinc-500 text-sm">
                    {{ section.label }} не найдены
                </p>
            </div>

        </div>

        <FloatingBackButton :fallback-url="tags.index().url" :show-after="0" />
    </AppLayout>
</template>
