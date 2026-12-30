<script setup lang="ts">
defineProps<{ label: string; error?: string; hint?: string }>();
</script>

<template>
    <div class="mb-4">
        <label class="block text-sm font-medium">
            {{ label }}
            <slot />
        </label>
        <p v-if="hint" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
        <p v-if="error" class="mt-1 text-sm text-red-700">{{ error }}</p>
    </div>
</template>
