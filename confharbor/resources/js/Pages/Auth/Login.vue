<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import Social from '../../Components/Social.vue';
import { t, url } from '../../lib';

defineProps<{ providers: string[] }>();
const form = useForm({ login: '', password: '', remember: false });
</script>

<template>
    <div class="card mx-auto max-w-md">
        <h1>{{ t('Sign in') }}</h1>
        <form @submit.prevent="form.post(url('cfp/login'), { onFinish: () => form.reset('password') })">
            <Field :label="t('Username or email')" :error="form.errors.login"><input v-model="form.login" class="input" autocomplete="username" required /></Field>
            <Field :label="t('Password')" :error="form.errors.password"><input v-model="form.password" type="password" class="input" autocomplete="current-password" required /></Field>
            <label class="mb-4 flex items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox" /> {{ t('Remember me') }}</label>
            <button class="btn w-full" :disabled="form.processing">{{ t('Sign in') }}</button>
        </form>
        <p class="mt-4 flex justify-between text-sm">
            <Link :href="url('cfp/register')" class="link">{{ t('Create an account') }}</Link>
            <Link :href="url('cfp/forgot-password')" class="link">{{ t('Forgot password?') }}</Link>
        </p>
        <Social :providers="providers" />
    </div>
</template>
