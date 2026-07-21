<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Podcast } from "lucide-vue-next";

withDefaults(
  defineProps<{
    href?: string;
    compact?: boolean;
    iconOnly?: boolean;
    textClass?: string;
  }>(),
  {
    href: "/",
    compact: false,
    iconOnly: false,
    textClass: "text-primary",
  },
);
</script>

<template>
  <Link :href="href" class="flex items-center gap-1.5 sm:gap-2 group">
    <div
      class="flex-center rounded-lg bg-primary text-on-primary"
      :class="compact ? 'h-7 w-7' : 'h-8 w-8'">
      <Podcast :class="compact ? 'h-3.5 w-3.5' : 'h-4 w-4'" />
    </div>

    <h1
      v-if="!iconOnly"
      class="uppercase font-bold tracking-tight"
      :class="[compact ? 'text-lg sm:text-xl lg:text-2xl' : 'text-2xl', textClass]"
    >
      Konekto
    </h1>
  </Link>
</template>
