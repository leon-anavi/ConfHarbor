<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import EventFields from '../../Components/EventFields.vue';
import { shared, t, url } from '../../lib';

defineProps<{ events: any[]; timezones: string[] }>();
const form = useForm({ name: '', slug: '', venue: '', timezone: 'UTC', starts_on: '', ends_on: '', cfp_opens_at: '', cfp_closes_at: '', description: '', is_public: false });
</script>

<template>
    <h1>{{ t('Events') }}</h1>
    <p v-if="!events.length" class="card mb-4">{{ t('No events yet.') }}</p>
    <Link
        v-for="e in events"
        :key="e.slug"
        :href="url(`cfp/admin/events/${e.slug}/proposals`)"
        class="card mb-2 flex justify-between gap-4 hover:border-harbor"
    >
        <span><strong>{{ e.name }}</strong><br /><span class="text-sm text-slate-500">{{ e.starts_on }} – {{ e.ends_on }}</span></span>
        <span class="text-sm">{{ t('Proposals') }}: {{ e.proposals_count }}</span>
    </Link>

    <template v-if="shared().auth?.is_admin">
        <details class="card mt-6" :open="!events.length">
            <summary class="cursor-pointer font-semibold">{{ t('New event') }}</summary>
            <form class="mt-4" @submit.prevent="form.post(url('cfp/admin/events'))">
                <EventFields :form="form" :timezones="timezones" />
                <button class="btn" :disabled="form.processing">{{ t('Create event') }}</button>
            </form>
        </details>
        <p class="mt-6 text-sm text-slate-500">
            {{ t('After uploading a new version, update the database:') }}
            <button class="btn-light ml-2" @click="router.post(url('cfp/admin/upgrade'))">{{ t('Update database') }}</button>
        </p>
    </template>
</template>
