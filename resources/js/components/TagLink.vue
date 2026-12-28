<script setup lang="ts">
import tags from '@/routes/tags';
import type { Tag } from '@/types';

const props = defineProps<{ tag: Tag }>();

const href = tags.show({ tag: props.tag.id }).url;
const base = props.tag.color || '#3f3f46';
</script>

<template>
    <a
        :href="href"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium transition-opacity hover:opacity-80"
        :style="{ backgroundColor: base + '20', borderColor: base + '50', color: tag.color || '#d4d4d8' }"
        :title="`Открыть просмотр по тегу «${tag.name}»`"
    >
        <slot />
        {{ tag.name }}
    </a>
</template>
