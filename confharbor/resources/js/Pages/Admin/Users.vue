<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { shared, t, url } from '../../lib';

const props = defineProps<{ q: string; users: { data: any[]; prev_page_url: string | null; next_page_url: string | null } }>();
const search = ref(props.q);
</script>

<template>
    <h1>{{ t('Users') }}</h1>
    <form class="mb-3 flex max-w-md gap-2" @submit.prevent="router.get(url('cfp/admin/users'), { q: search })">
        <input v-model="search" class="input" :placeholder="t('Search')" />
        <button class="btn">{{ t('Search') }}</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table">
            <tbody>
                <tr v-for="u in users.data" :key="u.id">
                    <td>{{ u.name }}</td>
                    <td>{{ u.email }}</td>
                    <td>
                        <label class="flex gap-2">
                            <input type="checkbox" :checked="u.is_admin" :disabled="u.id === shared().auth?.id" @change="router.put(url(`cfp/admin/users/${u.id}`), { is_admin: !u.is_admin })" />
                            {{ t('Administrator') }}
                        </label>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="mt-3 flex gap-4">
        <Link v-if="users.prev_page_url" :href="users.prev_page_url" class="link">← {{ t('Previous') }}</Link>
        <Link v-if="users.next_page_url" :href="users.next_page_url" class="link">{{ t('Next') }} →</Link>
    </div>
</template>
