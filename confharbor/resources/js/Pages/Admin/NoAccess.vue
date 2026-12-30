<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { t, url } from '../../lib';

defineProps<{ email: string }>();
</script>

<template>
    <div class="card mx-auto max-w-lg">
        <h1>{{ t('No access to the administration') }}</h1>
        <p class="mb-2">{{ t('You are signed in as :email. This account is not an administrator, organiser or reviewer.', { email }) }}</p>
        <p class="mb-4">{{ t('Ask an organiser to add this email address to the team of an event, or sign in with another account.') }}</p>
        <div class="flex flex-wrap gap-2">
            <button class="btn" @click="router.post(url('cfp/logout'), { switch_to_admin: true })">{{ t('Sign in with another account') }}</button>
            <Link :href="url('cfp')" class="btn-light">{{ t('Call for Papers') }}</Link>
        </div>
    </div>
</template>
