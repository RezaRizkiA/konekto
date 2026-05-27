<script setup lang="ts">
interface Props {
  name: string;
  logo: string;
}
defineProps<Props>();
</script>

<template>
  <div
    class="trust-logo shrink-0 flex items-center justify-center w-16 h-8 sm:w-20 sm:h-10 md:w-24 md:h-12 lg:w-28 lg:h-14 p-1 sm:p-1.5 lg:p-2">
    <img
      :src="logo"
      :alt="name"
      loading="lazy"
      class="max-w-full max-h-full w-auto h-auto object-contain transition-all duration-300 [filter:brightness(0)_invert(var(--logo-invert,0))] opacity-40 hover:opacity-70 hover:scale-105" />
  </div>
</template>
