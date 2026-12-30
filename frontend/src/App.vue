<script setup lang="ts">
// AI-Generated: Uses OpenCode (Claude)
// Hash based routing works on any static host without rewrite rules:
// #/<event>[/talks/<id>|/speakers[/<id>]]
import { computed, onMounted, ref, watch } from 'vue';
import { config, get, type EventInfo } from './api';
import EventPage from './EventPage.vue';

const logo = './confharbor-logo.svg';
const hash = ref(location.hash);
addEventListener('hashchange', () => (hash.value = location.hash));

const parts = computed(() => hash.value.replace(/^#\/?/, '').split('/').filter(Boolean));
const events = ref<EventInfo[]>([]);
const error = ref('');
const loaded = ref(false);

const slug = computed(() => config.event || parts.value[0] || (events.value.length === 1 ? events.value[0].slug : ''));
const route = computed(() => parts.value.slice(config.event && parts.value[0] !== config.event ? 0 : 1));

onMounted(async () => {
    try {
        events.value = await get<EventInfo[]>('events');
    } catch (e) {
        error.value = (e as Error).message;
    }
    loaded.value = true;
});

watch(parts, () => scrollTo(0, 0));
</script>

<template>
    <header class="border-b border-slate-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-2">
            <a href="#/"><img :src="logo" alt="ConfHarbor" class="h-12" /></a>
            <a href="./cfp" class="link">Call for Papers</a>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
        <p v-if="error" role="alert">{{ error }}</p>
        <p v-else-if="!loaded">Loading…</p>
        <EventPage v-else-if="slug" :key="slug" :slug="slug" :route="route" />
        <template v-else>
            <h1>Conferences</h1>
            <p v-if="!events.length">No conferences have been announced yet.</p>
            <a v-for="e in events" :key="e.slug" :href="`#/${e.slug}`" class="card hover:border-harbor">
                <strong>{{ e.name }}</strong>
                <span class="block text-sm text-slate-500">{{ e.starts_on }} – {{ e.ends_on }} <template v-if="e.venue">· {{ e.venue }}</template></span>
            </a>
        </template>
    </main>
    <footer class="py-6 text-center text-xs text-slate-500">
        Powered by <a class="link" href="https://github.com/leon-anavi/ConfHarbor">ConfHarbor</a> (AGPL-3.0)
    </footer>
</template>
