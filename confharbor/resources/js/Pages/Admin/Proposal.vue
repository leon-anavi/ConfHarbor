<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import EventNav from '../../Components/EventNav.vue';
import Field from '../../Components/Field.vue';
import { statusClass, statusLabel, t, url } from '../../lib';

const props = defineProps<{ event: any; proposal: any; criteria: any[]; own: any; reviews: any[]; team: { id: number; name: string }[] }>();
const organiser = props.event.role === 'organiser';
const base = `cfp/admin/events/${props.event.slug}`;
const path = `${base}/proposals/${props.proposal.id}`;

const form = useForm<{ comment: string; scores: Record<number, number | ''> }>({
    comment: props.own.comment ?? '',
    scores: Object.fromEntries(props.criteria.map((c) => [c.id, props.own.scores[c.id] ?? ''])),
});
const reviewers = ref<number[]>([...props.proposal.reviewers]);
const error = (id: number) => (form.errors as Record<string, string>)[`scores.${id}`];
</script>

<template>
    <EventNav :event="event" />
    <Link :href="url(`${base}/proposals`)" class="link text-sm">← {{ t('All proposals') }}</Link>
    <div class="mt-3 grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <article class="card mb-4">
                <h2>{{ proposal.title }}</h2>
                <p class="mb-3 text-sm">
                    <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass[proposal.status]">{{ statusLabel(proposal.status) }}</span>
                    {{ [proposal.track, proposal.type, proposal.language].filter(Boolean).join(' · ') }}
                </p>
                <p class="mb-3 font-medium whitespace-pre-line">{{ proposal.abstract }}</p>
                <p class="mb-3 whitespace-pre-line">{{ proposal.description }}</p>
                <p v-if="proposal.notes" class="rounded bg-amber-50 p-2 text-sm whitespace-pre-line">{{ proposal.notes }}</p>
                <template v-if="proposal.links.length">
                    <h2 class="mt-3">{{ t('Links to resources') }}</h2>
                    <ol class="list-decimal pl-5 text-sm break-all">
                        <li v-for="link in proposal.links" :key="link"><a :href="link" target="_blank" rel="noopener noreferrer" class="link">{{ link }}</a></li>
                    </ol>
                </template>
                <p v-if="organiser && proposal.slides_name" class="mt-2"><a :href="url(`cfp/proposals/${proposal.id}/slides`)" class="link">{{ proposal.slides_name }}</a></p>
            </article>
            <section class="card mb-4">
                <h2>{{ t('Speakers') }}</h2>
                <div v-for="s in proposal.speakers" :key="s.id" class="mb-3">
                    <strong>{{ s.name }}</strong> <span v-if="s.affiliation">({{ s.affiliation }})</span> <span v-if="s.email" class="text-sm text-slate-500">{{ s.email }}</span>
                    <p class="text-sm whitespace-pre-line">{{ s.bio }}</p>
                </div>
            </section>
            <section v-if="reviews.length" class="card">
                <h2>{{ t('Reviews') }} <span v-if="proposal.score !== null">— {{ proposal.score }}%</span></h2>
                <div v-for="r in reviews" :key="r.id" class="mb-3 border-t border-slate-200 pt-2">
                    <strong>{{ r.name }}</strong>
                    <p class="text-sm">{{ r.scores.map((s: any) => `${s.name}: ${s.score}/${s.max}`).join(' · ') }}</p>
                    <p class="text-sm whitespace-pre-line">{{ r.comment }}</p>
                </div>
            </section>
        </div>
        <aside>
            <form class="card mb-4" @submit.prevent="form.put(url(`${path}/review`), { preserveScroll: true })">
                <h2>{{ t('Your review') }}</h2>
                <Field v-for="c in criteria" :key="c.id" :label="`${c.name} (0–${c.max_score})`" :hint="c.description" :error="error(c.id)">
                    <input v-model="form.scores[c.id]" type="number" min="0" :max="c.max_score" class="input" required />
                </Field>
                <Field :label="t('Comment')" :error="form.errors.comment"><textarea v-model="form.comment" class="input" rows="5"></textarea></Field>
                <button class="btn" :disabled="form.processing">{{ t('Save review') }}</button>
            </form>
            <form v-if="organiser" class="card" @submit.prevent="router.put(url(`${path}/reviewers`), { reviewers }, { preserveScroll: true })">
                <h2>{{ t('Assigned reviewers') }}</h2>
                <p v-if="!team.length" class="text-sm">{{ t('Add team members in the settings first.') }}</p>
                <label v-for="m in team" :key="m.id" class="flex gap-2 py-1"><input v-model="reviewers" type="checkbox" :value="m.id" /> {{ m.name }}</label>
                <button class="btn mt-2">{{ t('Save') }}</button>
            </form>
        </aside>
    </div>
</template>
