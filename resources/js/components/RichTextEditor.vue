<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Bold, Italic, Underline, Strikethrough, List, ListOrdered, Quote, Link2, Eraser, Heading2 } from 'lucide-vue-next';

const props = defineProps<{
    modelValue: string | null;
    placeholder?: string;
}>();

const emit = defineEmits<{ (e: 'update:modelValue', value: string): void }>();

const editor = ref<HTMLDivElement | null>(null);

onMounted(() => {
    if (editor.value) {
        editor.value.innerHTML = props.modelValue ?? '';
    }
});

watch(() => props.modelValue, (value) => {
    if (editor.value && document.activeElement !== editor.value) {
        editor.value.innerHTML = value ?? '';
    }
});

const onInput = () => {
    emit('update:modelValue', editor.value?.innerHTML ?? '');
};

const exec = (command: string, value?: string) => {
    editor.value?.focus();
    document.execCommand(command, false, value);
    onInput();
};

const addLink = () => {
    const url = window.prompt('URL ссылки');
    if (url) exec('createLink', url);
};
</script>

<template>
    <div class="rounded-md border border-zinc-800 bg-zinc-900">
        <div class="flex flex-wrap items-center gap-1 border-b border-zinc-800 px-2 py-1.5">
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('bold')"><Bold class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('italic')"><Italic class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('underline')"><Underline class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('strikeThrough')"><Strikethrough class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('formatBlock', 'h2')"><Heading2 class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('insertUnorderedList')"><List class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('insertOrderedList')"><ListOrdered class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('formatBlock', 'blockquote')"><Quote class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="addLink"><Link2 class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100" @click="exec('removeFormat')"><Eraser class="h-4 w-4" /></button>
        </div>
        <div
            ref="editor"
            contenteditable="true"
            class="rich-text min-h-30 px-3 py-2 text-sm text-zinc-100 focus:outline-none"
            :data-placeholder="placeholder ?? 'Текст...'"
            @input="onInput"
        ></div>
    </div>
</template>

<style scoped>
.rich-text:empty::before {
    content: attr(data-placeholder);
    color: #71717a;
    pointer-events: none;
}
.rich-text :is(h2, h3) {
    font-weight: 600;
    margin: 0.5em 0;
}
.rich-text ul {
    list-style: disc;
    padding-left: 1.25em;
}
.rich-text ol {
    list-style: decimal;
    padding-left: 1.25em;
}
.rich-text blockquote {
    border-left: 2px solid #52525b;
    padding-left: 0.75em;
    color: #a1a1aa;
}
.rich-text a {
    color: #60a5fa;
    text-decoration: underline;
}
</style>
