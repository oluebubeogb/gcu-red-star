<script setup>
/** <img> with an optional JPEG fallback source (seeded photos ship WebP + JPEG). */
defineProps({ src: String, fallback: String, alt: { type: String, default: '' } });
</script>
<template>
    <picture v-if="fallback">
        <source :srcset="src" type="image/webp" />
        <img :src="fallback" :alt="alt" v-bind="$attrs" />
    </picture>
    <img v-else :src="src" :alt="alt" v-bind="$attrs" />
</template>
<script>
export default { inheritAttrs: false };
</script>
