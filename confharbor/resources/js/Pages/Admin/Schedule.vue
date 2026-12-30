<script setup lang="ts">
// AI-Generated: Uses OpenCode (Claude)
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EventNav from '../../Components/EventNav.vue';
import Field from '../../Components/Field.vue';
import { t, url } from '../../lib';

interface Slot { id: number; room_id: number | null; proposal_id: number | null; title: string | null; starts_at: string; ends_at: string }
interface Talk { id: number; title: string; speakers: string; color: string; duration: number }

const props = defineProps<{
    event: any;
    published: boolean;
    isPublic: boolean;
    days: string[];
    rooms: { id: number; name: string }[];
    talks: Talk[];
    slots: Slot[];
    conflicts: { type: 'room' | 'speaker'; slots: number[]; detail: string }[];
}>();

const base = `cfp/admin/events/${props.event.slug}`;
const PX = 2; // pixels per minute
const day = ref(props.days[0]);

const minutes = (value: string) => Number(value.slice(11, 13)) * 60 + Number(value.slice(14, 16));
const clock = (m: number) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;

const daySlots = computed(() => props.slots.filter((s) => s.starts_at.startsWith(day.value)));
const unscheduled = computed(() => props.talks.filter((talk) => !props.slots.some((s) => s.proposal_id === talk.id)));
const first = computed(() => Math.min(9, ...daySlots.value.map((s) => Math.floor(minutes(s.starts_at) / 60))) * 60);
const last = computed(() => Math.max(18, ...daySlots.value.map((s) => Math.ceil(minutes(s.ends_at) / 60))) * 60);
const hours = computed(() => Array.from({ length: (last.value - first.value) / 60 }, (_, i) => first.value + i * 60));
const columns = computed(() => (props.rooms.length ? props.rooms : [{ id: null, name: t('All rooms') }]));

const talk = (id: number | null) => props.talks.find((x) => x.id === id);
const label = (s: Slot) => talk(s.proposal_id)?.title ?? s.title ?? '';
const conflicting = computed(() => new Set(props.conflicts.flatMap((c) => c.slots)));
const describe = (c: (typeof props.conflicts)[number]) => {
    const names = c.slots.map((id) => {
        const s = props.slots.find((x) => x.id === id)!;
        return `“${label(s)}” (${s.starts_at.replace('T', ' ')})`;
    });
    const params = { first: names[0], second: names[1], detail: c.detail };
    return c.type === 'room' ? t('Room conflict :detail: :first and :second', params) : t('Speaker :detail is in two places: :first and :second', params);
};

const form = useForm({ id: null as number | null, proposal_id: null as number | null, title: '', room_id: null as number | null, date: props.days[0], start: '09:00', end: '09:30' });

function send(id: number | null, data: Record<string, any>) {
    const options = { preserveScroll: true, preserveState: true, onSuccess: () => reset(), onError: (errors: Record<string, string>) => alert(Object.values(errors).join('\n')) };
    if (id) {
        router.put(url(`${base}/slots/${id}`), data, options);
    } else {
        router.post(url(`${base}/slots`), data, options);
    }
}

function reset() {
    form.reset();
    form.date = day.value;
}

function edit(s: Slot) {
    Object.assign(form, { id: s.id, proposal_id: s.proposal_id, title: s.title ?? '', room_id: s.room_id, date: s.starts_at.slice(0, 10), start: s.starts_at.slice(11), end: s.ends_at.slice(11) });
}

function pick(x: Talk) {
    Object.assign(form, { id: null, proposal_id: x.id, title: '', room_id: props.rooms[0]?.id ?? null, date: day.value, start: '09:00', end: clock(540 + x.duration) });
}

function submit() {
    send(form.id, { proposal_id: form.proposal_id, title: form.title, room_id: form.room_id, starts_at: `${form.date}T${form.start}`, ends_at: `${form.date}T${form.end}` });
}

function remove() {
    router.delete(url(`${base}/slots/${form.id}`), { preserveScroll: true, preserveState: true, onSuccess: reset });
}

let dragged: { slot?: Slot; talk?: Talk; offset: number } | null = null;

function drag(event: DragEvent, item: { slot?: Slot; talk?: Talk }) {
    dragged = { ...item, offset: item.slot ? event.offsetY : 0 };
    event.dataTransfer?.setData('text/plain', '');
}

function drop(event: DragEvent, roomId: number | null) {
    if (!dragged) return;
    const { slot, talk: x, offset } = dragged;
    dragged = null;
    const top = (event.currentTarget as HTMLElement).getBoundingClientRect().top;
    const start = Math.max(0, Math.round((first.value + (event.clientY - top - offset) / PX) / 5) * 5);
    const duration = slot ? minutes(slot.ends_at) - minutes(slot.starts_at) : x!.duration;
    send(slot?.id ?? null, {
        proposal_id: slot ? slot.proposal_id : x!.id,
        title: slot?.title ?? null,
        // Slots spanning all rooms stay that way when moved.
        room_id: slot && slot.room_id === null ? null : roomId,
        starts_at: `${day.value}T${clock(start)}`,
        ends_at: `${day.value}T${clock(start + duration)}`,
    });
}

const style = (s: Slot) => ({
    top: `${(minutes(s.starts_at) - first.value) * PX}px`,
    height: `${(minutes(s.ends_at) - minutes(s.starts_at)) * PX}px`,
    borderLeftColor: talk(s.proposal_id)?.color ?? '#ffa600',
});
const inColumn = (roomId: number | null) => daySlots.value.filter((s) => s.room_id === roomId || s.room_id === null);

function publish(value: boolean) {
    router.post(url(`${base}/publish`), { publish: value }, { preserveScroll: true });
}
</script>

<template>
    <EventNav :event="event" />
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <button v-for="d in days" :key="d" :class="d === day ? 'btn' : 'btn-light'" @click="(day = d), reset()">{{ d }}</button>
        <span class="grow"></span>
        <span class="text-sm">{{ published && isPublic ? t('The schedule is public.') : t('The schedule is not public.') }}</span>
        <button class="btn" @click="publish(true)">{{ t('Publish schedule') }}</button>
        <button v-if="published" class="btn-light" @click="publish(false)">{{ t('Unpublish') }}</button>
    </div>

    <ul v-if="conflicts.length" role="alert" class="mb-3 list-disc rounded-md bg-red-100 p-3 pl-8 text-sm text-red-900">
        <li v-for="(c, i) in conflicts" :key="i">{{ describe(c) }}</li>
    </ul>
    <p v-if="!rooms.length" class="mb-3 rounded-md bg-amber-100 p-3">{{ t('Add rooms in the settings first.') }}</p>

    <div class="grid gap-4 lg:grid-cols-4">
        <aside>
            <section class="card mb-4">
                <h2>{{ t('Unscheduled talks') }} ({{ unscheduled.length }})</h2>
                <p class="mb-2 text-xs text-slate-500">{{ t('Drag a talk onto the grid, or click it.') }}</p>
                <button
                    v-for="x in unscheduled"
                    :key="x.id"
                    draggable="true"
                    class="mb-2 block w-full cursor-grab rounded border border-l-4 border-slate-200 bg-white p-2 text-left text-sm"
                    :style="{ borderLeftColor: x.color }"
                    @dragstart="drag($event, { talk: x })"
                    @click="pick(x)"
                >
                    {{ x.title }}<span class="block text-xs text-slate-500">{{ x.speakers }} · {{ x.duration }} min</span>
                </button>
            </section>
            <form class="card" @submit.prevent="submit">
                <h2>{{ form.id ? t('Edit slot') : form.proposal_id ? t('Schedule talk') : t('Add break or other item') }}</h2>
                <p v-if="form.proposal_id" class="mb-2 font-medium">{{ talk(form.proposal_id)?.title }}</p>
                <Field v-else :label="t('Title')"><input v-model="form.title" class="input" required /></Field>
                <Field :label="t('Room')">
                    <select v-model="form.room_id" class="input">
                        <option :value="null">{{ t('All rooms') }}</option>
                        <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                </Field>
                <Field :label="t('Day')">
                    <select v-model="form.date" class="input"><option v-for="d in days" :key="d">{{ d }}</option></select>
                </Field>
                <div class="grid gap-x-2 sm:grid-cols-2 lg:grid-cols-1">
                    <Field :label="t('Start')"><input v-model="form.start" type="time" class="input" required /></Field>
                    <Field :label="t('End')"><input v-model="form.end" type="time" class="input" required /></Field>
                </div>
                <div class="flex gap-2">
                    <button class="btn">{{ t('Save') }}</button>
                    <button type="button" class="btn-light" @click="reset">{{ t('Cancel') }}</button>
                    <button v-if="form.id" type="button" class="btn-danger" @click="remove">{{ t('Unschedule') }}</button>
                </div>
            </form>
        </aside>

        <div class="card overflow-x-auto lg:col-span-3">
            <div class="flex min-w-fit">
                <div class="w-14 shrink-0 pt-8">
                    <div v-for="h in hours" :key="h" class="text-xs text-slate-500" :style="{ height: `${60 * PX}px` }">{{ clock(h) }}</div>
                </div>
                <div v-for="room in columns" :key="room.id ?? 0" class="min-w-44 flex-1 border-l border-slate-200">
                    <div class="h-8 truncate px-2 font-semibold">{{ room.name }}</div>
                    <div
                        class="relative"
                        :data-room="room.name"
                        :style="{ height: `${(last - first) * PX}px`, backgroundImage: `repeating-linear-gradient(#e2e8f0 0 1px, transparent 1px ${30 * PX}px)` }"
                        @dragover.prevent
                        @drop.prevent="drop($event, room.id)"
                    >
                        <button
                            v-for="s in inColumn(room.id)"
                            :key="s.id"
                            draggable="true"
                            class="absolute inset-x-1 cursor-grab overflow-hidden rounded border border-l-4 border-slate-300 p-1 text-left text-xs"
                            :class="conflicting.has(s.id) ? 'bg-red-100 ring-2 ring-red-500' : s.proposal_id ? 'bg-white' : 'bg-amber-50'"
                            :style="style(s)"
                            @dragstart="drag($event, { slot: s })"
                            @click="edit(s)"
                        >
                            <strong>{{ s.starts_at.slice(11) }}–{{ s.ends_at.slice(11) }}</strong> {{ label(s) }}
                            <span class="block text-slate-500">{{ talk(s.proposal_id)?.speakers }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
