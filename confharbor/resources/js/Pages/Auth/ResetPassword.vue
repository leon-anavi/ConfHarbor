<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { t, url } from '../../lib';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <form class="card mx-auto max-w-md" @submit.prevent="form.post(url('cfp/reset-password'))">
        <h1>{{ t('Set password') }}</h1>
        <Field :label="t('Email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" required /></Field>
        <Field :label="t('Password')" :error="form.errors.password"><input v-model="form.password" type="password" class="input" autocomplete="new-password" required minlength="8" /></Field>
        <Field :label="t('Repeat password')"><input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" required /></Field>
        <button class="btn w-full" :disabled="form.processing">{{ t('Set password') }}</button>
    </form>
</template>
