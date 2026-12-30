<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { t, url } from '../../lib';
</script>

<template>
    <div class="card mx-auto max-w-md">
        <h1>{{ t('Confirm your email address') }}</h1>
        <p class="mb-4">{{ t('Please confirm your email address using the link we sent you.') }}</p>
        <button class="btn" @click="router.post(url('cfp/verify-email'))">{{ t('Send the link again') }}</button>
    </div>
</template>
