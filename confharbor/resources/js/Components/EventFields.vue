<script setup lang="ts">
import { t } from '../lib';
import Field from './Field.vue';

defineProps<{ form: any; timezones: string[] }>();
</script>

<template>
    <div class="grid gap-x-4 sm:grid-cols-2">
        <Field :label="t('Name')" :error="form.errors.name"><input v-model="form.name" class="input" required /></Field>
        <Field :label="t('Short name (used in URLs)')" :error="form.errors.slug" :hint="t('Lowercase letters, digits and dashes.')">
            <input v-model="form.slug" class="input" required pattern="[a-z0-9]+(-[a-z0-9]+)*" />
        </Field>
        <Field :label="t('Venue')" :error="form.errors.venue"><input v-model="form.venue" class="input" /></Field>
        <Field :label="t('Time zone')" :error="form.errors.timezone">
            <select v-model="form.timezone" class="input">
                <option v-for="zone in timezones" :key="zone">{{ zone }}</option>
            </select>
        </Field>
        <Field :label="t('First day')" :error="form.errors.starts_on"><input v-model="form.starts_on" type="date" class="input" required /></Field>
        <Field :label="t('Last day')" :error="form.errors.ends_on"><input v-model="form.ends_on" type="date" class="input" required /></Field>
        <Field :label="t('Call for papers opens')" :error="form.errors.cfp_opens_at"><input v-model="form.cfp_opens_at" type="datetime-local" class="input" /></Field>
        <Field :label="t('Call for papers closes')" :error="form.errors.cfp_closes_at"><input v-model="form.cfp_closes_at" type="datetime-local" class="input" /></Field>
    </div>
    <Field :label="t('Description')" :error="form.errors.description"><textarea v-model="form.description" class="input" rows="4"></textarea></Field>
    <label class="mb-4 flex items-center gap-2"><input v-model="form.is_public" type="checkbox" /> {{ t('Show this event on the public website') }}</label>
</template>
