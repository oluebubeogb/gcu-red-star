<script setup>
import Icon from '@/Components/Icon.vue';
import SeedPicture from '@/Components/SeedPicture.vue';
defineProps({ ad: Object, banner: Boolean });
</script>
<template>
    <component :is="ad.url ? 'a' : 'div'" v-if="ad" :href="ad.url" target="_blank" rel="noopener sponsored"
               :class="banner && ad.image ? 'md:grid md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]' : ''"
               class="card-lift group block overflow-hidden rounded-2xl bg-card shadow-soft ring-1 ring-brown-soft/30">
        <div v-if="ad.image" class="overflow-hidden">
            <SeedPicture :src="ad.image" :fallback="ad.image_fallback" :alt="ad.title" loading="lazy" decoding="async"
                         :class="banner ? 'aspect-[16/9] md:aspect-auto md:h-full md:min-h-[15rem]' : 'max-h-72'"
                         class="w-full object-cover object-[50%_40%] transition duration-500 group-hover:scale-[1.03]" />
        </div>
        <div :class="banner ? 'p-5 md:flex md:flex-col md:justify-center md:p-8' : 'p-4'">
            <p class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-ink/45"><Icon name="megaphone" />Sponsored · {{ ad.advertiser }}</p>
            <p :class="banner ? 'md:text-2xl' : ''" class="mt-1 font-display text-lg font-bold">{{ ad.title }}</p>
            <p v-if="ad.body" class="mt-1 text-sm text-ink/70">{{ ad.body }}</p>
            <span v-if="ad.url" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-star">Learn more<Icon name="arrow-right" class="icon-nudge" /></span>
        </div>
    </component>
</template>
