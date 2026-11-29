<script setup>
import Icon from '@/Components/Icon.vue';
import SeedPicture from '@/Components/SeedPicture.vue';
defineProps({ ad: Object, banner: Boolean });
</script>
<template>
    <component :is="ad.url ? 'a' : 'div'" v-if="ad" :href="ad.url" target="_blank" rel="noopener sponsored"
               :class="ad.image
                   ? (banner
                       ? 'relative isolate w-full min-w-0 max-w-full min-h-[16rem] sm:aspect-[16/9] sm:min-h-[18rem] md:aspect-[21/9] md:min-h-[20rem]'
                       : 'relative isolate w-full min-w-0 max-w-full min-h-[14rem]')
                   : ''"
               class="card-lift group block overflow-hidden rounded-2xl bg-card shadow-soft ring-1 ring-brown-soft/30">
        <template v-if="ad.image">
            <div class="ad-card-media absolute inset-0">
                <SeedPicture :src="ad.image" :fallback="ad.image_fallback" :alt="ad.title" loading="lazy" decoding="async"
                             class="h-full w-full object-cover object-[50%_40%] transition duration-500 group-hover:scale-[1.03]" />
            </div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/85 via-black/45 to-black/10"></div>
            <div class="relative z-10 flex h-full min-h-[16rem] flex-col justify-end p-5 text-white sm:min-h-[18rem] md:min-h-[20rem] md:p-8"
                 :class="banner ? '' : '!min-h-[14rem] p-4 md:p-5'">
                <div class="max-w-2xl">
                    <p class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-white/75"><Icon name="megaphone" />Sponsored · {{ ad.advertiser }}</p>
                    <p :class="banner ? 'md:text-2xl' : ''" class="mt-1 font-display text-lg font-bold text-white drop-shadow">{{ ad.title }}</p>
                    <p v-if="ad.body" class="mt-1 text-sm text-white/90">{{ ad.body }}</p>
                    <span v-if="ad.url" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-white">Learn more<Icon name="arrow-right" class="icon-nudge" /></span>
                </div>
            </div>
        </template>
        <div v-else :class="banner ? 'p-5 md:p-8' : 'p-4'">
            <p class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-ink/45"><Icon name="megaphone" />Sponsored · {{ ad.advertiser }}</p>
            <p :class="banner ? 'md:text-2xl' : ''" class="mt-1 font-display text-lg font-bold">{{ ad.title }}</p>
            <p v-if="ad.body" class="mt-1 text-sm text-ink/70">{{ ad.body }}</p>
            <span v-if="ad.url" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-star">Learn more<Icon name="arrow-right" class="icon-nudge" /></span>
        </div>
    </component>
</template>
