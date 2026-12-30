<script setup lang="ts">
// AI-Generated: Uses OpenCode (Claude)
import { ref } from 'vue';
import { t } from '../lib';

const props = defineProps<{ links: string[]; disabled?: boolean; error?: string }>();
const emit = defineEmits<{ change: [links: string[]] }>();
const draft = defineModel<string>('draft', { required: true });

const input = ref<HTMLInputElement>();
const dragged = ref<number | null>(null);

function add() {
    const link = draft.value.trim();
    if (!link || !input.value?.reportValidity()) return;
    emit('change', [...props.links, link]);
}

function move(from: number, to: number) {
    if (props.disabled || from === to || to < 0 || to >= props.links.length) return;
    const links = [...props.links];
    links.splice(to, 0, ...links.splice(from, 1));
    emit('change', links);
}

function start(event: DragEvent, index: number) {
    dragged.value = index;
    event.dataTransfer?.setData('text/plain', props.links[index]);
}

function drop(index: number) {
    if (dragged.value !== null) move(dragged.value, index);
    dragged.value = null;
}
</script>

<template>
    <div class="mb-4">
        <p class="text-sm font-medium">{{ t('Links to resources') }}</p>
        <p class="mb-2 text-xs text-slate-500">{{ t('Visible to speakers and the programme committee. Not published.') }}</p>
        <ol v-if="links.length" class="mb-2" data-links>
            <li
                v-for="(link, i) in links"
                :key="link"
                :draggable="!disabled"
                class="mb-1 flex items-center gap-2 rounded-md border border-slate-200 bg-white p-2"
                :class="{ 'cursor-grab': !disabled, 'opacity-50': dragged === i }"
                @dragstart="start($event, i)"
                @dragend="dragged = null"
                @dragover.prevent
                @drop.prevent="drop(i)"
            >
                <span v-if="!disabled" aria-hidden="true" class="text-slate-400">⠿</span>
                <a :href="link" target="_blank" rel="noopener noreferrer" draggable="false" class="link min-w-0 grow truncate text-sm">{{ link }}</a>
                <template v-if="!disabled">
                    <button type="button" class="btn-light" :disabled="i === 0" :aria-label="t('Move up')" :title="t('Move up')" @click="move(i, i - 1)">↑</button>
                    <button type="button" class="btn-light" :disabled="i === links.length - 1" :aria-label="t('Move down')" :title="t('Move down')" @click="move(i, i + 1)">↓</button>
                    <button type="button" class="btn-danger" @click="emit('change', links.filter((_, j) => j !== i))">{{ t('Remove') }}</button>
                </template>
            </li>
        </ol>
        <div v-if="!disabled && links.length < 20" class="flex items-start gap-2">
            <input ref="input" v-model="draft" type="url" maxlength="500" class="input !mt-0" placeholder="https://" :aria-label="t('New link')" @keydown.enter.prevent="add" />
            <button type="button" class="btn-light shrink-0 py-2" :disabled="!draft.trim()" @click="add">{{ t('Add') }}</button>
        </div>
        <p v-if="error" class="mt-1 text-sm text-red-700">{{ error }}</p>
    </div>
</template>
