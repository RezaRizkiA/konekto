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
    height: 56px;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.trust-logo img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    filter: grayscale(100%) opacity(0.6);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.trust-logo:hover img {
    filter: grayscale(0%) opacity(1);
    transform: scale(1.05);
}
</style>
