<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

interface Props {
  title: string;
  actionLabel?: string;
  actionHref?: string;
}

defineProps<Props>();
</script>

<template>
  <div class="flex items-center justify-between gap-4">
    <h2 class="text-lg font-bold tracking-normal text-on-surface md:text-xl">
      {{ title }}
    </h2>

    <Link
      v-if="actionLabel && actionHref"
      :href="actionHref"
      class="text-sm font-semibold tracking-wide text-on-surface transition-colors hover:text-secondary">
      {{ actionLabel }}
    </Link>
  </div>
</template>
