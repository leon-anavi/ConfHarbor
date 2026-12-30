<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Field from '../../Components/Field.vue';
import Links from '../../Components/Links.vue';
import { shared, statusClass, statusLabel, t, url } from '../../lib';

const props = defineProps<{ event: any; proposal: any | null; maxSlidesMb?: number }>();
const p = props.proposal;
const editable = computed(() => !props.proposal || props.proposal.editable);

const form = useForm({
    title: p?.title ?? '',
    abstract: p?.abstract ?? '',
    description: p?.description ?? '',
    track_id: p?.track_id ?? null,
    session_type_id: p?.session_type_id ?? null,
    language: p?.language ?? '',
    notes: p?.notes ?? '',
    links: (p?.links ?? []) as string[],
    finalize: false,
});
const speaker = useForm({ name: '', email: '' });
const slides = useForm<{ slides: File | null; slides_public: boolean }>({ slides: null, slides_public: p?.slides_public ?? false });

const linkDraft = ref('');
const linkError = ref('');
const savingLinks = ref(false);
const formLinkError = computed(() => Object.entries(form.errors as Record<string, string>).find(([key]) => key.startsWith('links'))?.[1]);

// A saved proposal stores every change to its links immediately.
function changeLinks(links: string[]) {
    const previous = form.links;
    const added = links.length > previous.length;
    form.links = links;
    linkError.value = '';
    if (!p) {
        if (added) linkDraft.value = '';
        return;
    }
    savingLinks.value = true;
    router.put(
        url(`cfp/proposals/${p.id}/links`),
        { links },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (added) linkDraft.value = '';
            },
            onError: (errors) => {
                form.links = previous;
                linkError.value = Object.values(errors)[0];
            },
            onFinish: () => (savingLinks.value = false),
        },
    );
}

function save(submit: boolean) {
    form.finalize = submit;
    // Do not lose a link which was typed but not yet saved.
    const pending = linkDraft.value.trim();
    form.transform((data) => ({ ...data, links: pending && !data.links.includes(pending) ? [...data.links, pending] : data.links }));
    if (p) {
        form.put(url(`cfp/proposals/${p.id}`), {
            onSuccess: () => {
                linkDraft.value = '';
                form.links = (props.proposal.links ?? []) as string[];
            },
        });
    } else {
        // Remount on success, so that the page picks up the new proposal.
        form.post(url(`cfp/events/${props.event.slug}/submit`), { preserveState: 'errors' });
    }
}

function act(method: 'post' | 'delete', path: string, question: string) {
    if (confirm(question)) {
        router[method](url(`cfp/proposals/${p.id}${path}`));
    }
}
</script>

<template>
    <div class="mx-auto max-w-3xl">
        <h1>{{ proposal ? proposal.title : t('Submit a proposal') }}</h1>
        <p class="mb-4">
            {{ event.name }}
            <span v-if="proposal" class="ml-2 rounded-full px-3 py-1 text-xs" :class="statusClass[proposal.status]">{{ statusLabel(proposal.status) }}</span>
        </p>

        <form class="card mb-4" @submit.prevent="save(true)">
            <fieldset :disabled="!editable">
                <Field :label="t('Title')" :error="form.errors.title"><input v-model="form.title" class="input" required maxlength="200" /></Field>
                <Field :label="t('Abstract')" :error="form.errors.abstract" :hint="t('Published in the programme.')">
                    <textarea v-model="form.abstract" class="input" rows="4" required maxlength="3000"></textarea>
                </Field>
                <Field :label="t('Description')" :error="form.errors.description"><textarea v-model="form.description" class="input" rows="6"></textarea></Field>
                <div class="grid gap-x-4 sm:grid-cols-3">
                    <Field :label="t('Topic')" :error="form.errors.track_id">
                        <select v-model="form.track_id" class="input">
                            <option :value="null">—</option>
                            <option v-for="x in event.tracks" :key="x.id" :value="x.id">{{ x.name }}</option>
                        </select>
                    </Field>
                    <Field :label="t('Presentation type')" :error="form.errors.session_type_id">
                        <select v-model="form.session_type_id" class="input">
                            <option :value="null">—</option>
                            <option v-for="x in event.session_types" :key="x.id" :value="x.id">{{ x.name }} ({{ x.duration }} min)</option>
                        </select>
                    </Field>
                    <Field :label="t('Language of the talk')" :error="form.errors.language"><input v-model="form.language" class="input" /></Field>
                </div>
                <Field :label="t('Notes for the programme committee')" :error="form.errors.notes" :hint="t('Not published.')"><textarea v-model="form.notes" class="input" rows="3"></textarea></Field>
                <Links v-model:draft="linkDraft" :links="form.links" :disabled="!editable || savingLinks" :error="linkError || formLinkError" @change="changeLinks" />
            </fieldset>
            <div v-if="editable" class="flex gap-2">
                <button class="btn" :disabled="form.processing">{{ proposal && proposal.status !== 'draft' ? t('Save') : t('Submit') }}</button>
                <button v-if="!proposal || proposal.status === 'draft'" type="button" class="btn-light" :disabled="form.processing" @click="save(false)">{{ t('Save draft') }}</button>
            </div>
            <p class="mt-3 text-sm text-slate-500">{{ t('Your name and biography are taken from your profile.') }}</p>
        </form>

        <template v-if="proposal">
            <section class="card mb-4">
                <h2>{{ t('Speakers') }}</h2>
                <ul class="mb-3">
                    <li v-for="s in proposal.speakers" :key="s.id" class="flex justify-between py-1">
                        {{ s.name }}
                        <button v-if="editable && proposal.is_submitter && s.id !== shared().auth?.id" class="btn-danger" @click="act('delete', `/speakers/${s.id}`, t('Remove this speaker?'))">{{ t('Remove') }}</button>
                    </li>
                </ul>
                <form v-if="editable" class="flex flex-wrap items-end gap-2" @submit.prevent="speaker.post(url(`cfp/proposals/${proposal.id}/speakers`), { onSuccess: () => speaker.reset() })">
                    <Field :label="t('Full name')" :error="speaker.errors.name"><input v-model="speaker.name" class="input" required /></Field>
                    <Field :label="t('Email')" :error="speaker.errors.email"><input v-model="speaker.email" type="email" class="input" required /></Field>
                    <button class="btn mb-4" :disabled="speaker.processing">{{ t('Add speaker') }}</button>
                </form>
            </section>

            <section v-if="proposal.can_upload" class="card mb-4">
                <h2>{{ t('Slides') }}</h2>
                <p v-if="proposal.slides_name" class="mb-2">
                    <a :href="url(`cfp/proposals/${proposal.id}/slides`)" class="link">{{ proposal.slides_name }}</a>
                    <button class="btn-danger ml-2" @click="act('delete', '/slides', t('Remove the slides?'))">{{ t('Remove') }}</button>
                </p>
                <form @submit.prevent="slides.post(url(`cfp/proposals/${proposal.id}/slides`))">
                    <Field :label="t('PDF file (at most :size MB)', { size: maxSlidesMb ?? 20 })" :error="slides.errors.slides">
                        <input type="file" accept="application/pdf" class="input" @change="slides.slides = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    </Field>
                    <label class="mb-3 flex items-center gap-2 text-sm"><input v-model="slides.slides_public" type="checkbox" /> {{ t('Publish my slides with the programme') }}</label>
                    <button class="btn" :disabled="slides.processing">{{ t('Save') }}</button>
                </form>
            </section>

            <div class="flex gap-2">
                <button v-if="!['draft', 'withdrawn', 'rejected'].includes(proposal.status)" class="btn-danger" @click="act('post', '/withdraw', t('Withdraw this proposal?'))">{{ t('Withdraw') }}</button>
                <button v-if="proposal.status === 'draft' && proposal.is_submitter" class="btn-danger" @click="act('delete', '', t('Delete this proposal?'))">{{ t('Delete') }}</button>
            </div>
        </template>
    </div>
</template>
