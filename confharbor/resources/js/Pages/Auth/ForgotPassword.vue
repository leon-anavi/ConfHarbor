<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { t, url } from '../../lib';

const form = useForm({ email: '' });
</script>

<template>
    <form class="card mx-auto max-w-md" @submit.prevent="form.post(url('cfp/forgot-password'))">
        <h1>{{ t('Forgot password?') }}</h1>
        <Field :label="t('Email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" required /></Field>
        <button class="btn w-full" :disabled="form.processing">{{ t('Send link') }}</button>
    </form>
</template>
