<script setup lang="ts">
import { t, url } from '../lib';

defineProps<{ providers: string[] }>();
const names: Record<string, string> = { google: 'Google', linkedin: 'LinkedIn' };
</script>

<template>
    <div v-if="providers.length" class="mt-4 grid gap-2 border-t border-slate-200 pt-4">
        <a v-for="p in providers" :key="p" :href="url(`cfp/auth/${p}`)" class="btn-light">{{ t('Continue with :provider', { provider: names[p] }) }}</a>
    </div>
</template>
