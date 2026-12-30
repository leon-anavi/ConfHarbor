<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import Social from '../../Components/Social.vue';
import { t, url } from '../../lib';

defineProps<{ providers: string[] }>();
const form = useForm({ name: '', username: '', email: '', password: '', password_confirmation: '' });
</script>

<template>
    <div class="card mx-auto max-w-md">
        <h1>{{ t('Create an account') }}</h1>
        <form @submit.prevent="form.post(url('cfp/register'))">
            <Field :label="t('Full name')" :error="form.errors.name"><input v-model="form.name" class="input" autocomplete="name" required /></Field>
            <Field :label="t('Username')" :error="form.errors.username"><input v-model="form.username" class="input" autocomplete="username" required /></Field>
            <Field :label="t('Email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" autocomplete="email" required /></Field>
            <Field :label="t('Password')" :error="form.errors.password"><input v-model="form.password" type="password" class="input" autocomplete="new-password" required minlength="8" /></Field>
            <Field :label="t('Repeat password')"><input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" required /></Field>
            <button class="btn w-full" :disabled="form.processing">{{ t('Create an account') }}</button>
        </form>
        <Social :providers="providers" />
    </div>
</template>
