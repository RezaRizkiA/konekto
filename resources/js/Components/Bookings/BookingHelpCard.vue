<script setup lang="ts">
import type { Component } from "vue";

interface Props {
  title: string;
  message: string;
  actionLabel: string;
  icon: Component;
  href?: string;
}

const props = defineProps<Props>();
</script>

<template>
  <article class="flex items-center gap-4 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-low text-primary">
      <component :is="props.icon" class="h-5 w-5" />
    </div>
    <div class="min-w-0 flex-1">
      <h3 class="font-black text-primary">{{ props.title }}</h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">{{ props.message }}</p>
    </div>
    <a
      :href="props.href ?? '#'"
      class="shrink-0 text-sm font-black text-primary underline decoration-2 underline-offset-4">
      {{ props.actionLabel }}
    </a>
  </article>
</template>
