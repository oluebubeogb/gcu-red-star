<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
defineProps({ edition: Object });
</script>
<template>
    <Link :href="route('editions.show', edition.slug)" class="card-lift group -m-2 block rounded-2xl p-2 transition-colors duration-300 hover:bg-card focus-visible:bg-card sm:-m-2.5 sm:p-2.5">
        <div class="relative aspect-[5/7] overflow-hidden rounded-xl bg-star/10 shadow-soft ring-1 ring-brown-soft/30 transition duration-300 group-hover:shadow-lift">
            <img v-if="edition.cover_url" :src="edition.cover_thumb_url || edition.cover_url"
                 :srcset="edition.cover_thumb_url && edition.cover_thumb_url !== edition.cover_url ? `${edition.cover_thumb_url} 480w, ${edition.cover_url} 1055w` : undefined"
                 sizes="(min-width: 1024px) 260px, (min-width: 768px) 30vw, 45vw"
                 :alt="`Cover of ${edition.title}`" class="h-full w-full object-cover object-top transition duration-500 ease-out group-hover:scale-[1.03]" loading="lazy" decoding="async" />
            <div v-else class="flex h-full flex-col justify-between bg-star p-4 text-white">
                <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-pink">The Red Star</span>
                <span class="font-display text-2xl font-bold leading-tight">{{ edition.title }}</span>
            </div>
        </div>
        <div class="mt-3 px-1.5 pb-1.5">
            <p class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs font-semibold uppercase tracking-wider text-brown">
                <span class="inline-flex items-center gap-1"><Icon name="calendar" />{{ edition.year }}</span>
                <span v-if="edition.issue" class="inline-flex items-center gap-1"><Icon name="tag" />{{ edition.issue }}</span>
                <span class="inline-flex items-center gap-1" :title="edition.access === 'members' ? 'Members only' : 'Free to read'"><Icon :name="edition.access === 'members' ? 'lock' : 'globe'" />{{ edition.access === 'members' ? 'Members' : 'Free' }}</span>
            </p>
            <h3 class="mt-1 font-display text-lg font-bold group-hover:text-star">{{ edition.title }}</h3>
        </div>
    </Link>
</template>
