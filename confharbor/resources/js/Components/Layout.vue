<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { shared, t, url } from '../lib';

const page = computed(shared);

function setLocale(event: Event) {
    router.post(url('cfp/locale'), { locale: (event.target as HTMLSelectElement).value });
}
</script>

<template>
    <Head title="ConfHarbor" />
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-4 py-2">
            <Link :href="url('cfp')"><img :src="url('confharbor-logo.svg')" alt="ConfHarbor" class="h-12" /></Link>
            <Link :href="url('cfp')" class="link">{{ t('Call for Papers') }}</Link>
            <Link v-if="page.auth" :href="url('cfp/proposals')" class="link">{{ t('My proposals') }}</Link>
            <Link v-if="page.auth?.is_staff" :href="url('cfp/admin/events')" class="link">{{ t('Administration') }}</Link>
            <Link v-if="page.auth?.is_admin" :href="url('cfp/admin/users')" class="link">{{ t('Users') }}</Link>
            <span class="grow"></span>
            <select :value="page.locale" :aria-label="t('Language')" class="rounded border border-slate-300 p-1 text-sm" @change="setLocale">
                <option v-for="(name, code) in page.locales" :key="code" :value="code">{{ name }}</option>
            </select>
            <template v-if="page.auth">
                <Link :href="url('cfp/profile')" class="link">{{ page.auth.name }}</Link>
                <button class="btn-light" @click="router.post(url('cfp/logout'))">{{ t('Sign out') }}</button>
            </template>
            <Link v-else :href="url('cfp/login')" class="btn">{{ t('Sign in') }}</Link>
        </nav>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-6">
        <p v-if="page.flash.success" role="status" class="mb-4 rounded-md bg-green-100 p-3 text-green-900">{{ page.flash.success }}</p>
        <p v-if="page.flash.error" role="alert" class="mb-4 rounded-md bg-red-100 p-3 text-red-900">{{ page.flash.error }}</p>
        <slot />
    </main>
</template>
