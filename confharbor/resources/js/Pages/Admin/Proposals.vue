<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EventNav from '../../Components/EventNav.vue';
import { statusClass, statusLabel, t, url } from '../../lib';

const props = defineProps<{ event: any; proposals: any[] }>();
const organiser = props.event.role === 'organiser';
const base = `cfp/admin/events/${props.event.slug}`;

const filter = ref('');
const sort = ref<'id' | 'score'>('id');
const selected = ref<number[]>([]);
const perProposal = ref(2);
const message = ref('');

const rows = computed(() =>
    props.proposals
        .filter((p) => !filter.value || p.status === filter.value)
        .sort((a, b) => (sort.value === 'score' ? (b.score ?? -1) - (a.score ?? -1) : a.id - b.id)),
);
const pending = computed(() => props.proposals.filter((p) => ['accepted', 'waitlisted', 'rejected'].includes(p.status) && !p.notified).length);

function decide(status: string) {
    router.post(url(`${base}/decide`), { ids: selected.value, status }, { preserveScroll: true, onSuccess: () => (selected.value = []) });
}

function notify() {
    if (confirm(t('Send the decisions by email to the speakers of :count proposals?', { count: pending.value }))) {
        router.post(url(`${base}/notify`), { message: message.value });
    }
}
</script>

<template>
    <EventNav :event="event" />
    <div class="mb-3 flex flex-wrap items-center gap-3 text-sm">
        <label>{{ t('Status') }}
            <select v-model="filter" class="rounded border border-slate-300 bg-white p-1">
                <option value="">{{ t('All') }}</option>
                <option v-for="s in ['submitted', 'accepted', 'waitlisted', 'rejected', 'withdrawn']" :key="s" :value="s">{{ statusLabel(s) }}</option>
            </select>
        </label>
        <label>{{ t('Sort by') }}
            <select v-model="sort" class="rounded border border-slate-300 bg-white p-1">
                <option value="id">{{ t('Submission order') }}</option>
                <option value="score">{{ t('Score') }}</option>
            </select>
        </label>
        <span class="grow"></span>
        <form v-if="organiser" class="flex items-center gap-2" @submit.prevent="router.post(url(`${base}/assign`), { per_proposal: perProposal })">
            <label>{{ t('Reviewers per proposal') }} <input v-model="perProposal" type="number" min="1" max="20" class="w-16 rounded border border-slate-300 p-1" /></label>
            <button class="btn-light">{{ t('Assign automatically') }}</button>
        </form>
    </div>

    <div class="card overflow-x-auto">
        <p v-if="!rows.length">{{ organiser ? t('No proposals.') : t('No proposals have been assigned to you.') }}</p>
        <table v-else class="table">
            <thead>
                <tr>
                    <th v-if="organiser"></th>
                    <th>{{ t('Title') }}</th>
                    <th>{{ t('Speakers') }}</th>
                    <th>{{ t('Topic') }}</th>
                    <th>{{ t('Reviews') }}</th>
                    <th>{{ t('Score') }}</th>
                    <th>{{ t('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="p in rows" :key="p.id">
                    <td v-if="organiser"><input v-model="selected" type="checkbox" :value="p.id" :disabled="p.status === 'withdrawn'" :aria-label="p.title" /></td>
                    <td><Link :href="url(`${base}/proposals/${p.id}`)" class="link">{{ p.title }}</Link></td>
                    <td>{{ p.speakers }}</td>
                    <td>{{ p.track }}</td>
                    <td>{{ p.reviews }}<template v-if="organiser"> / {{ p.assigned }}</template> <span v-if="p.reviewed" :title="t('You reviewed this')">✓</span></td>
                    <td>{{ p.score === null ? '—' : `${p.score}%` }}</td>
                    <td>
                        <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass[p.status]">{{ statusLabel(p.status) }}</span>
                        <span v-if="p.notified" :title="t('Speakers notified')"> ✉</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <template v-if="organiser">
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="text-sm">{{ t('Selected: :count', { count: selected.length }) }}</span>
            <button class="btn-light" :disabled="!selected.length" @click="decide('accepted')">{{ t('Accept') }}</button>
            <button class="btn-light" :disabled="!selected.length" @click="decide('waitlisted')">{{ t('Waiting list') }}</button>
            <button class="btn-light" :disabled="!selected.length" @click="decide('rejected')">{{ t('Reject') }}</button>
            <button class="btn-light" :disabled="!selected.length" @click="decide('submitted')">{{ t('Reset decision') }}</button>
        </div>
        <section v-if="pending" class="card mt-4">
            <h2>{{ t('Notifications') }}</h2>
            <p class="mb-2">{{ t(':count decisions have not been sent yet.', { count: pending }) }}</p>
            <textarea v-model="message" class="input mb-2" rows="3" maxlength="2000" :placeholder="t('Optional message added to every email')"></textarea>
            <button class="btn" @click="notify">{{ t('Send notifications') }}</button>
        </section>
    </template>
</template>
