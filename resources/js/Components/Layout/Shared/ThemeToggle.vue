<script setup lang="ts">
import { Icon } from "@iconify/vue";
import { useTheme } from "@/Composables/useTheme";

const { isDark, toggleTheme } = useTheme();
</script>

<template>
  <button
    type="button"
    class="flex h-8 w-8 sm:h-9 sm:w-9 lg:h-10 lg:w-10 items-center justify-center rounded-full bg-surface-container-low dark:bg-surface-container text-on-surface-variant hover:text-primary hover:bg-primary/10 transition-colors"
    aria-label="Toggle theme"
    @click="toggleTheme">
    <Icon
      :icon="isDark ? 'solar:sun-bold-duotone' : 'solar:moon-bold-duotone'"
      class="h-4 w-4 sm:h-5 sm:w-5" />
  </button>
</template>

