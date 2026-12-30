<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { config, get, type EventDetail, type Slot, type Speaker, type Talk } from './api';

const props = defineProps<{ slug: string; route: string[] }>();

const event = ref<EventDetail | null>(null);
const slots = ref<Slot[]>([]);
const talks = ref<Talk[]>([]);
const speakers = ref<Speaker[]>([]);
const error = ref('');

const day = ref('');
const track = ref('');
const room = ref('');
const type = ref('');
const search = ref('');

onMounted(async () => {
    const base = `events/${encodeURIComponent(props.slug)}`;
    try {
        [event.value, slots.value, talks.value, speakers.value] = await Promise.all([
            get<EventDetail>(base),
            get<Slot[]>(`${base}/schedule`),
            get<Talk[]>(`${base}/talks`),
            get<Speaker[]>(`${base}/speakers`),
        ]);
        document.title = event.value.name;
    } catch (e) {
        error.value = (e as Error).message;
    }
});

const section = computed(() => props.route[0] ?? 'schedule');
const talk = computed(() => (section.value === 'talks' ? talks.value.find((x) => x.id === Number(props.route[1])) : undefined));
const speaker = computed(() => (section.value === 'speakers' ? speakers.value.find((x) => x.id === Number(props.route[1])) : undefined));

// Times are shown in the event's time zone, exactly as delivered by the API.
const date = (value: string) => value.slice(0, 10);
const time = (value: string) => value.slice(11, 16);
const dayName = (value: string) => new Date(`${value}T12:00:00Z`).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' });

const days = computed(() => [...new Set(slots.value.map((s) => date(s.starts_at)))]);

const matches = (x: Talk) => {
    const needle = search.value.trim().toLowerCase();
    return (
        (!track.value || x.track?.id === Number(track.value)) &&
        (!type.value || x.type?.id === Number(type.value)) &&
        (!needle || [x.title, x.abstract, ...x.speakers.map((s) => s.name)].join(' ').toLowerCase().includes(needle))
    );
};
const filtering = computed(() => track.value || type.value || search.value.trim());

const programme = computed(() =>
    days.value
        .filter((d) => !day.value || d === day.value)
        .map((d) => ({
            day: d,
            slots: slots.value.filter(
                (s) =>
                    date(s.starts_at) === d &&
                    (!room.value || !s.room || s.room.id === Number(room.value)) &&
                    (s.talk ? matches(s.talk) : !filtering.value),
            ),
        }))
        .filter((d) => d.slots.length),
);
const unscheduled = computed(() => talks.value.filter((x) => !x.starts_at && !day.value && !room.value && matches(x)));

const link = (path: string) => `#/${props.slug}${path}`;
const exportUrl = (format: string) => `${config.apiBase}/events/${props.slug}/export.${format}`;
const print = () => window.print();
</script>

<template>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-else-if="!event">Loading…</p>
    <template v-else>
        <h1>{{ event.name }}</h1>
        <p class="text-sm text-slate-500">{{ event.starts_on }} – {{ event.ends_on }} <template v-if="event.venue">· {{ event.venue }}</template> · {{ event.timezone }}</p>
        <nav class="my-4 flex gap-4 border-b border-slate-200 pb-2 print:hidden">
            <a :href="link('')" class="link" :class="{ 'font-bold': section === 'schedule' }">Schedule</a>
            <a :href="link('/speakers')" class="link" :class="{ 'font-bold': section === 'speakers' }">Speakers</a>
        </nav>

        <article v-if="talk" class="card">
            <h1>{{ talk.title }}</h1>
            <p class="text-sm text-slate-500">
                <template v-if="talk.starts_at">{{ dayName(date(talk.starts_at)) }}, {{ time(talk.starts_at) }}–{{ time(talk.ends_at!) }} · </template>
                {{ [talk.room?.name, talk.track?.name, talk.type?.name, talk.language].filter(Boolean).join(' · ') }}
            </p>
            <p class="my-3">
                <template v-for="(s, i) in talk.speakers" :key="s.id"><template v-if="i">, </template><a :href="link(`/speakers/${s.id}`)" class="link">{{ s.name }}</a></template>
            </p>
            <p class="mb-3 font-medium whitespace-pre-line">{{ talk.abstract }}</p>
            <p class="whitespace-pre-line">{{ talk.description }}</p>
            <p v-if="talk.slides" class="mt-3"><a :href="`${config.apiBase}/events/${slug}/talks/${talk.id}/slides`" class="link">Download slides (PDF)</a></p>
        </article>

        <article v-else-if="speaker" class="card">
            <h1>{{ speaker.name }}</h1>
            <p v-if="speaker.affiliation" class="text-slate-500">{{ speaker.affiliation }}</p>
            <p v-if="speaker.website && /^https?:\/\//.test(speaker.website)"><a :href="speaker.website" class="link" rel="noopener nofollow">{{ speaker.website }}</a></p>
            <p class="my-3 whitespace-pre-line">{{ speaker.bio }}</p>
            <h2>Talks</h2>
            <p v-for="x in speaker.talks" :key="x.id"><a :href="link(`/talks/${x.id}`)" class="link">{{ x.title }}</a></p>
        </article>

        <template v-else-if="section === 'speakers'">
            <p v-if="!speakers.length">The speakers will be announced soon.</p>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <a v-for="s in speakers" :key="s.id" :href="link(`/speakers/${s.id}`)" class="card !mb-0 hover:border-harbor">
                    <strong>{{ s.name }}</strong><span class="block text-sm text-slate-500">{{ s.affiliation }}</span>
                </a>
            </div>
        </template>

        <template v-else-if="!event.schedule_published">
            <p class="whitespace-pre-line">{{ event.description }}</p>
            <p class="mt-4">The programme has not been published yet.</p>
            <p v-if="event.cfp_open" class="mt-2"><a href="./cfp" class="link">Submit a talk proposal</a></p>
        </template>

        <template v-else>
            <p class="mb-4 whitespace-pre-line">{{ event.description }}</p>
            <div class="mb-4 flex flex-wrap gap-2 print:hidden">
                <input v-model="search" type="search" class="input grow" placeholder="Search talks and speakers" aria-label="Search" />
                <select v-model="day" class="input" aria-label="Day">
                    <option value="">All days</option>
                    <option v-for="d in days" :key="d" :value="d">{{ dayName(d) }}</option>
                </select>
                <select v-model="track" class="input" aria-label="Track">
                    <option value="">All tracks</option>
                    <option v-for="x in event.tracks" :key="x.id" :value="x.id">{{ x.name }}</option>
                </select>
                <select v-model="room" class="input" aria-label="Room">
                    <option value="">All rooms</option>
                    <option v-for="x in event.rooms" :key="x.id" :value="x.id">{{ x.name }}</option>
                </select>
                <select v-model="type" class="input" aria-label="Type">
                    <option value="">All types</option>
                    <option v-for="x in event.session_types" :key="x.id" :value="x.id">{{ x.name }}</option>
                </select>
            </div>
            <p class="mb-2 text-sm print:hidden">
                Export: <a :href="exportUrl('ics')" class="link">Calendar (ICS)</a> · <a :href="exportUrl('csv')" class="link">CSV</a> ·
                <a :href="exportUrl('json')" class="link">JSON</a> · <button class="link cursor-pointer" @click="print">Print</button>
            </p>

            <p v-if="!programme.length && !unscheduled.length">Nothing matches the filters.</p>
            <section v-for="d in programme" :key="d.day">
                <h2>{{ dayName(d.day) }}</h2>
                <div v-for="s in d.slots" :key="s.id" class="card flex gap-4 border-l-4" :style="{ borderLeftColor: s.talk?.track?.color ?? '#ffa600' }">
                    <div class="w-16 shrink-0 text-sm font-semibold">{{ time(s.starts_at) }}<span class="block font-normal text-slate-500">{{ time(s.ends_at) }}</span></div>
                    <div class="min-w-0">
                        <a v-if="s.talk" :href="link(`/talks/${s.talk.id}`)" class="link font-semibold">{{ s.title }}</a>
                        <strong v-else>{{ s.title }}</strong>
                        <p class="text-sm">{{ s.talk?.speakers.map((x) => x.name).join(', ') }}</p>
                        <p class="text-xs text-slate-500">{{ [s.room?.name, s.talk?.track?.name, s.talk?.type?.name].filter(Boolean).join(' · ') }}</p>
                    </div>
                </div>
            </section>
            <section v-if="unscheduled.length">
                <h2>To be scheduled</h2>
                <p v-for="x in unscheduled" :key="x.id" class="card"><a :href="link(`/talks/${x.id}`)" class="link">{{ x.title }}</a></p>
            </section>
        </template>
    </template>
</template>
