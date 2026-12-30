<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { t, url } from '../../lib';

defineProps<{ events: any[] }>();
</script>

<template>
    <h1>{{ t('Call for Papers') }}</h1>
    <p v-if="!events.length" class="card">{{ t('There are no upcoming events at the moment.') }}</p>
    <article v-for="e in events" :key="e.slug" class="card mb-4">
        <h2>{{ e.name }}</h2>
        <p class="text-sm text-slate-500">{{ e.starts_on }} – {{ e.ends_on }} <span v-if="e.venue">· {{ e.venue }}</span></p>
        <p class="my-2 whitespace-pre-line">{{ e.description }}</p>
        <template v-if="e.open">
            <p class="mb-2 text-sm">{{ t('Submissions close on :date (:zone).', { date: e.cfp_closes_at, zone: e.timezone }) }}</p>
            <Link :href="url(`cfp/events/${e.slug}/submit`)" class="btn">{{ t('Submit a proposal') }}</Link>
        </template>
        <p v-else class="text-sm font-medium">{{ t('The call for papers is closed.') }}</p>
    </article>
</template>
