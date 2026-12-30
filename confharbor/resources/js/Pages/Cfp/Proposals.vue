<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { statusClass, statusLabel, t, url } from '../../lib';

defineProps<{ proposals: { id: number; title: string; event: string; status: string }[] }>();
</script>

<template>
    <h1>{{ t('My proposals') }}</h1>
    <p v-if="!proposals.length" class="card">{{ t('You have no proposals yet.') }}</p>
    <Link v-for="p in proposals" :key="p.id" :href="url(`cfp/proposals/${p.id}`)" class="card mb-2 flex items-center justify-between gap-4 hover:border-harbor">
        <span><strong>{{ p.title }}</strong><br /><span class="text-sm text-slate-500">{{ p.event }}</span></span>
        <span class="rounded-full px-3 py-1 text-xs" :class="statusClass[p.status]">{{ statusLabel(p.status) }}</span>
    </Link>
</template>
