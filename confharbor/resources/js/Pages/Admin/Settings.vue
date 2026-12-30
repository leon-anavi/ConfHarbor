<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import EventFields from '../../Components/EventFields.vue';
import EventNav from '../../Components/EventNav.vue';
import Field from '../../Components/Field.vue';
import Setup from '../../Components/Setup.vue';
import { shared, t, url } from '../../lib';

const props = defineProps<{ event: any; settings: any; timezones: string[]; tracks: any[]; session_types: any[]; rooms: any[]; criteria: any[]; members: any[] }>();
const s = props.settings;
const form = useForm({
    name: s.name,
    slug: s.slug,
    venue: s.venue ?? '',
    timezone: s.timezone,
    starts_on: s.starts_on,
    ends_on: s.ends_on,
    cfp_opens_at: s.cfp_opens_at ?? '',
    cfp_closes_at: s.cfp_closes_at ?? '',
    description: s.description ?? '',
    is_public: s.is_public,
});
const member = useForm({ name: '', email: '', role: 'reviewer' });
const roles: Record<string, string> = { organiser: t('Organiser'), reviewer: t('Reviewer') };
const base = `cfp/admin/events/${props.event.slug}`;

function destroy() {
    const confirmation = prompt(t('This deletes the event and all its proposals. Type “:slug” to confirm.', { slug: props.event.slug }));
    if (confirmation) {
        router.delete(url(base), { data: { confirm: confirmation } });
    }
}
</script>

<template>
    <EventNav :event="event" />
    <form class="card mb-4" @submit.prevent="form.put(url(`${base}/settings`), { preserveState: 'errors' })">
        <EventFields :form="form" :timezones="timezones" />
        <button class="btn" :disabled="form.processing">{{ t('Save') }}</button>
    </form>

    <Setup :slug="event.slug" kind="tracks" :title="t('Topics and tracks')" :items="tracks" :columns="[{ key: 'name', label: t('Name') }, { key: 'color', label: t('Colour'), type: 'color', default: '#006ee6' }]" />
    <Setup :slug="event.slug" kind="session-types" :title="t('Presentation types')" :items="session_types" :columns="[{ key: 'name', label: t('Name') }, { key: 'duration', label: t('Minutes'), type: 'number', default: 30 }]" />
    <Setup :slug="event.slug" kind="rooms" :title="t('Rooms')" :items="rooms" :columns="[{ key: 'name', label: t('Name') }, { key: 'capacity', label: t('Capacity'), type: 'number' }, { key: 'position', label: t('Order'), type: 'number', default: 0 }]" />
    <Setup :slug="event.slug" kind="criteria" :title="t('Review criteria')" :items="criteria" :columns="[{ key: 'name', label: t('Name') }, { key: 'description', label: t('Description') }, { key: 'max_score', label: t('Maximum score'), type: 'number', default: 5 }, { key: 'weight', label: t('Weight'), type: 'number', default: 1 }]" />

    <section class="card mb-4">
        <h2>{{ t('Team') }}</h2>
        <table class="table mb-3">
            <tbody>
                <tr v-for="m in members" :key="m.id">
                    <td>{{ m.name }}</td>
                    <td>{{ m.email }}</td>
                    <td>{{ roles[m.role] }}</td>
                    <td><button class="btn-danger" @click="router.delete(url(`${base}/members/${m.id}`), { preserveScroll: true })">{{ t('Remove') }}</button></td>
                </tr>
            </tbody>
        </table>
        <form class="flex flex-wrap items-end gap-2" @submit.prevent="member.post(url(`${base}/members`), { preserveScroll: true, onSuccess: () => member.reset() })">
            <Field :label="t('Full name')" :error="member.errors.name"><input v-model="member.name" class="input" required /></Field>
            <Field :label="t('Email')" :error="member.errors.email"><input v-model="member.email" type="email" class="input" required /></Field>
            <Field :label="t('Role')" :error="member.errors.role">
                <select v-model="member.role" class="input">
                    <option v-for="(label, value) in roles" :key="value" :value="value">{{ label }}</option>
                </select>
            </Field>
            <button class="btn mb-4" :disabled="member.processing">{{ t('Add') }}</button>
        </form>
    </section>

    <button v-if="shared().auth?.is_admin" class="btn-danger" @click="destroy">{{ t('Delete event') }}</button>
</template>
