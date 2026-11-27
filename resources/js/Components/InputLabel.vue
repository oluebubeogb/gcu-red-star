<script setup>
import { computed, useAttrs } from 'vue';
import Icon from '@/Components/Icon.vue';
const props = defineProps({ value: { type: String }, icon: { type: String, default: null } });
const attrs = useAttrs();
// Sensible default icon from the field id, so every form gets consistent label icons.
const AUTO = {
    email: 'mail', password: 'lock', password_confirmation: 'lock', current_password: 'key', name: 'user', username: 'at',
    house: 'shield', admission_year: 'calendar', graduation_year: 'cap', current_class: 'cap', bio: 'pen', title: 'type',
    body: 'text', phone: 'hash', address: 'pin', category: 'users', set_year: 'calendar', year: 'calendar', summary: 'text',
};
const iconName = computed(() => props.icon || AUTO[attrs.for] || null);
</script>

<template>
    <label class="flex items-center gap-1.5 text-sm font-semibold text-ink/80">
        <Icon v-if="iconName" :name="iconName" class="text-brown/70" />
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
