<script setup lang="ts">
interface Props {
    name: string;
    logo: string;
}

defineProps<Props>();
</script>

<template>
    <div class="trust-logo">
        <img :src="logo" :alt="name" :title="name" loading="lazy" />
    </div>
</template>

<style scoped>
.trust-logo {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 140px;
    height: 60px;
    padding: 0.5rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.trust-logo img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    /* Make logos white: brightness(0) makes it black, invert(1) makes it white */
    filter: brightness(0) invert(1) opacity(0.7);
    transition: all 0.4s ease;
}

.trust-logo:hover img {
    filter: brightness(0) invert(1) opacity(1);
    transform: scale(1.1);
}
</style>
