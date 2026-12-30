<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { t, url } from '../lib';

export interface Column {
    key: string;
    label: string;
    type?: string;
    default?: string | number;
}

const props = defineProps<{ slug: string; kind: string; title: string; columns: Column[]; items: any[] }>();

const form = useForm<Record<string, any>>(Object.fromEntries(props.columns.map((c) => [c.key, c.default ?? ''])));
const path = (id?: number) => url(`cfp/admin/events/${props.slug}/setup/${props.kind}${id ? `/${id}` : ''}`);

function save(item: any) {
    router.put(path(item.id), Object.fromEntries(props.columns.map((c) => [c.key, item[c.key]])), { preserveScroll: true });
}

function remove(item: any) {
    if (confirm(t('Delete “:name”?', { name: item.name }))) {
        router.delete(path(item.id), { preserveScroll: true });
    }
}
</script>

<template>
    <section class="card mb-4">
        <h2>{{ title }}</h2>
        <form v-for="item in items" :key="item.id" class="mb-2 flex flex-wrap items-end gap-2" @submit.prevent="save(item)">
            <label v-for="c in columns" :key="c.key" class="grow text-xs">{{ c.label }}<input v-model="item[c.key]" :type="c.type ?? 'text'" class="input" /></label>
            <button class="btn-light">{{ t('Save') }}</button>
            <button type="button" class="btn-danger" @click="remove(item)">{{ t('Delete') }}</button>
        </form>
        <form class="flex flex-wrap items-end gap-2 border-t border-slate-200 pt-2" @submit.prevent="form.post(path(), { preserveScroll: true, onSuccess: () => form.reset() })">
            <label v-for="c in columns" :key="c.key" class="grow text-xs">{{ c.label }}<input v-model="form[c.key]" :type="c.type ?? 'text'" class="input" /></label>
            <button class="btn" :disabled="form.processing">{{ t('Add') }}</button>
        </form>
        <p v-for="(error, key) in form.errors" :key="key" class="text-sm text-red-700">{{ error }}</p>
    </section>
</template>
