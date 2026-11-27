<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
defineProps({ member: Object });
const label = { student: 'Student', old_boy: 'Old Boy', teacher: 'Teacher', friend: 'Friend of GCU', editorial: 'Editorial', admin: 'Admin' };
</script>
<template>
    <Link :href="route('members.show', member.username)" class="card-lift flex items-center gap-3 rounded-xl bg-card shadow-soft p-3 ring-1 ring-brown-soft/30 hover:ring-star">
        <img v-if="member.avatar" :src="member.avatar" :alt="member.name" class="h-10 w-10 shrink-0 rounded-full object-cover" />
        <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-star font-display font-bold text-white">{{ member.name.charAt(0) }}</span>
        <span class="min-w-0">
            <span class="block truncate font-semibold">{{ member.name }}</span>
            <span class="block truncate text-xs text-ink/60">{{ label[member.category] || 'Member' }}<span v-if="member.admission_year"> · Set of {{ member.admission_year }}</span><span v-if="member.house"> · {{ member.house }}</span></span>
            <span v-if="member.contrib" class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-semibold text-star-700">
                <span v-if="member.contrib.accepted" class="inline-flex items-center gap-1 rounded-full bg-blush px-2 py-0.5" :title="`${member.contrib.accepted} accepted contribution${member.contrib.accepted === 1 ? '' : 's'}`"><Icon name="pen" />{{ member.contrib.accepted }} published</span>
                <span v-if="member.contrib.tags" class="inline-flex items-center gap-1 rounded-full bg-gold-soft px-2 py-0.5 text-gold-dark" :title="`${member.contrib.tags} people tagged in the archive`"><Icon name="tag" />{{ member.contrib.tags }} tagged</span>
            </span>
        </span>
    </Link>
</template>
