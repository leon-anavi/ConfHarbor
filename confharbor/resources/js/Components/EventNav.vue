<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { t, url } from '../lib';

defineProps<{ event: { slug: string; name: string; role: string } }>();
const page = usePage();
</script>

<template>
    <div class="mb-6">
        <h1>{{ event.name }}</h1>
        <nav v-if="event.role === 'organiser'" class="flex gap-1 border-b border-slate-200">
            <Link
                v-for="[path, label] in [['proposals', t('Proposals')], ['schedule', t('Schedule')], ['settings', t('Settings')]]"
                :key="path"
                :href="url(`cfp/admin/events/${event.slug}/${path}`)"
                class="border-b-2 px-4 py-2"
                :class="page.url.includes(`/${event.slug}/${path}`) ? 'border-harbor font-semibold' : 'border-transparent'"
                >{{ label }}</Link
            >
        </nav>
    </div>
</template>
