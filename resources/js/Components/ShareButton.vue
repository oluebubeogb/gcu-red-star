<script setup>
/**
 * Icon-only share control. Opens the device share sheet when available,
 * otherwise copies the URL (with brief "Link copied" feedback) or falls
 * back to a WhatsApp share link.
 */
import { onBeforeUnmount, ref } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    title: { type: String, required: true },
    url: { type: String, required: true },
    text: String,
    label: { type: String, default: 'Share' },
});

const copied = ref(false);
let copiedTimer = null;

const message = () => props.text || `${props.title} — The Red Star`;

const share = async () => {
    const payload = { title: props.title, text: message(), url: props.url };
    if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
        try {
            await navigator.share(payload);
            return;
        } catch (err) {
            if (err && err.name === 'AbortError') return;
        }
    }
    try {
        if (!navigator.clipboard?.writeText) throw new Error('clipboard unavailable');
        await navigator.clipboard.writeText(props.url);
        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => { copied.value = false; }, 2000);
    } catch {
        window.open(`https://wa.me/?text=${encodeURIComponent(`${message()}\n${props.url}`)}`, '_blank', 'noopener');
    }
};

onBeforeUnmount(() => clearTimeout(copiedTimer));
</script>
<template>
    <button type="button"
            class="tip-btn"
            :class="{ 'is-copied': copied }"
            :data-tip="copied ? 'Link copied' : label"
            :aria-label="copied ? 'Link copied' : label"
            :title="copied ? 'Link copied' : label"
            @click="share">
        <Icon name="share" />
        <span class="sr-only" aria-live="polite">{{ copied ? 'Link copied' : '' }}</span>
    </button>
</template>
