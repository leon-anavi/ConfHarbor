<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { shared, t, url } from '../../lib';

const props = defineProps<{ profile: any }>();
const form = useForm({
    name: props.profile.name,
    username: props.profile.username ?? '',
    affiliation: props.profile.affiliation ?? '',
    website: props.profile.website ?? '',
    bio: props.profile.bio ?? '',
    locale: props.profile.locale ?? shared().locale,
    current_password: '',
    password: '',
    password_confirmation: '',
});
</script>

<template>
    <form class="card mx-auto max-w-2xl" @submit.prevent="form.put(url('cfp/profile'), { onSuccess: () => form.reset('current_password', 'password', 'password_confirmation') })">
        <h1>{{ t('Profile') }}</h1>
        <p class="mb-4 text-sm text-slate-500">{{ profile.email }}</p>
        <Field :label="t('Full name')" :error="form.errors.name"><input v-model="form.name" class="input" required /></Field>
        <Field :label="t('Username')" :error="form.errors.username"><input v-model="form.username" class="input" /></Field>
        <Field :label="t('Affiliation')" :error="form.errors.affiliation"><input v-model="form.affiliation" class="input" /></Field>
        <Field :label="t('Website')" :error="form.errors.website"><input v-model="form.website" type="url" class="input" /></Field>
        <Field :label="t('Biography')" :error="form.errors.bio" :hint="t('Published if you give a talk.')"><textarea v-model="form.bio" class="input" rows="5"></textarea></Field>
        <Field :label="t('Language')" :error="form.errors.locale">
            <select v-model="form.locale" class="input">
                <option v-for="(name, code) in shared().locales" :key="code" :value="code">{{ name }}</option>
            </select>
        </Field>
        <h2>{{ t('Change password') }}</h2>
        <Field :label="t('Current password')" :error="form.errors.current_password"><input v-model="form.current_password" type="password" class="input" autocomplete="current-password" /></Field>
        <Field :label="t('New password')" :error="form.errors.password"><input v-model="form.password" type="password" class="input" autocomplete="new-password" /></Field>
        <Field :label="t('Repeat password')"><input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" /></Field>
        <button class="btn" :disabled="form.processing">{{ t('Save') }}</button>
    </form>
</template>
