<script setup>
import { ref } from 'vue';
import Icon from '@/Components/Icon.vue';
import SeedPicture from '@/Components/SeedPicture.vue';
const props = defineProps({ notice: Object });
const dlg = ref(null);
const open = () => dlg.value?.showModal?.();
const close = () => dlg.value?.close?.();
const label = () => (props.notice.kind === 'obituary' ? 'In memoriam' : 'Congratulations');
</script>
<template>
    <article :class="notice.kind === 'obituary' ? 'bg-ink text-milk' : 'bg-card'" class="card-lift h-full overflow-hidden rounded-2xl shadow-soft ring-1 ring-brown-soft/30">
        <button v-if="notice.image" type="button" @click="open" class="group relative block w-full overflow-hidden" :aria-label="`View notice: ${notice.title}`">
            <SeedPicture :src="notice.image" :fallback="notice.image_fallback" :alt="notice.title" loading="lazy" decoding="async"
                         class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-[1.03]" />
            <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-black/55 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur"><Icon name="maximize" />View</span>
        </button>
        <div class="p-5">
            <p class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] opacity-70">
                <Icon :name="notice.kind === 'obituary' ? 'heart' : 'star'" />{{ label() }} · from {{ notice.advertiser }}
            </p>
            <h3 class="mt-1.5 font-display text-lg font-bold leading-snug">{{ notice.title }}</h3>
            <p v-if="notice.body" class="mt-1.5 text-sm opacity-80">{{ notice.body }}</p>
            <a v-if="notice.url" :href="notice.url" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold underline">More<Icon name="arrow-right" /></a>
        </div>
        <!-- Detail view -->
        <dialog v-if="notice.image" ref="dlg" class="notice-dialog" @click.self="close" :aria-label="notice.title">
            <div class="overflow-hidden rounded-2xl bg-card text-ink shadow-lift">
                <SeedPicture :src="notice.image" :fallback="notice.image_fallback" :alt="notice.title" class="max-h-[65vh] w-full object-contain bg-ink" />
                <div class="p-5">
                    <p class="eyebrow"><Icon :name="notice.kind === 'obituary' ? 'heart' : 'star'" />{{ label() }} · from {{ notice.advertiser }}</p>
                    <h3 class="mt-1 font-display text-xl font-bold">{{ notice.title }}</h3>
                    <p v-if="notice.body" class="mt-2 text-ink/80">{{ notice.body }}</p>
                    <button type="button" @click="close" class="btn-micro mt-4 inline-flex items-center gap-1.5 rounded-full bg-ink px-4 py-2 text-sm font-semibold text-milk"><Icon name="x" />Close</button>
                </div>
            </div>
        </dialog>
    </article>
</template>
