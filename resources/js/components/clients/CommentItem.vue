<script setup lang="ts">
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import Button from '@/components/ui/button/Button.vue';
import InputError from '@/components/InputError.vue';
import type { ClientComment } from '@/types';
import { CornerDownRight, Trash2, Reply } from 'lucide-vue-next';

const props = defineProps<{ comment: ClientComment; clientId: number; depth?: number }>();

const replying = ref(false);
const confirmingDelete = ref(false);
const form = useForm({ body: '', parent_id: props.comment.id });

const submit = () => form.post(`/clients/${props.clientId}/comments`, {
    preserveScroll: true,
    onSuccess: () => { form.reset('body'); replying.value = false; },
});
const remove = () => {
    router.delete(`/comments/${props.comment.id}`, { preserveScroll: true });
    confirmingDelete.value = false;
};
const fmt = (s: string) => new Date(s).toLocaleString('ru-RU', {
    day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
});
</script>

<template>
    <div :class="(depth ?? 0) > 0 ? 'ml-4 border-l border-zinc-800 pl-4 sm:ml-6' : ''">
        <div class="rounded-md border border-zinc-800 bg-zinc-950/40 p-3">
            <div class="flex items-start justify-between gap-2">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-500">
                    <span class="font-medium text-zinc-300">{{ comment.author.name }}</span>
                    <span v-if="comment.reply_to_name" class="inline-flex items-center gap-1">
                        <CornerDownRight class="h-3 w-3" /> ответ на {{ comment.reply_to_name }}
                    </span>
                    <span>· {{ fmt(comment.created_at) }}</span>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Button variant="ghost" size="sm" class="h-7 gap-1 text-zinc-400" @click="replying = !replying">
                        <Reply class="h-3.5 w-3.5" /> Ответить
                    </Button>
                    <template v-if="confirmingDelete">
                        <span class="text-xs text-zinc-400">Удалить?</span>
                        <Button type="button" variant="destructive" size="sm" @click="remove">Да</Button>
                        <Button type="button" variant="outline" size="sm" @click="confirmingDelete = false">Нет</Button>
                    </template>
                    <Button
                        v-else-if="comment.can_delete"
                        variant="ghost" size="icon"
                        class="h-7 w-7 text-zinc-500 hover:text-red-500"
                        @click="confirmingDelete = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </Button>
                </div>
            </div>
            <p class="mt-2 whitespace-pre-line text-sm text-zinc-200">{{ comment.body }}</p>

            <form v-if="replying" class="mt-3 space-y-2" @submit.prevent="submit">
                <textarea v-model="form.body" rows="2"
                    class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-700"
                    :placeholder="`Ответ на ${comment.author.name}...`"></textarea>
                <InputError :message="form.errors.body" />
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" size="sm" @click="replying = false">Отмена</Button>
                    <Button type="submit" size="sm" :disabled="form.processing || !form.body.trim()">Ответить</Button>
                </div>
            </form>
        </div>

        <div v-if="comment.replies?.length" class="mt-2 space-y-2">
            <CommentItem v-for="r in comment.replies" :key="r.id" :comment="r" :client-id="clientId" :depth="(depth ?? 0) + 1" />
        </div>
    </div>
</template>
