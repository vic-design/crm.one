<script setup lang="ts">
defineProps<{ html: string | null }>();
</script>

<template>
    <div class="rich-text text-sm text-zinc-200" v-html="html ?? ''"></div>
</template>

<style scoped>
.rich-text :is(h2, h3) { font-weight: 600; margin: 0.5em 0; }
.rich-text ul { list-style: disc; padding-left: 1.25em; }
.rich-text ol { list-style: decimal; padding-left: 1.25em; }
.rich-text blockquote { border-left: 2px solid #52525b; padding-left: 0.75em; color: #a1a1aa; }
.rich-text a { color: #60a5fa; text-decoration: underline; }
.rich-text p { margin: 0.25em 0; }
</style>
