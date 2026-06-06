<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Calendar } from "lucide-vue-next";
import type { Component } from "vue";

interface EmptyPanelAction {
  label: string;
  href: string;
  icon?: Component;
}

interface Props {
  title?: string;
  message: string;
  icon?: Component;
  action?: EmptyPanelAction;
  variant?: "solid" | "dashed";
}

withDefaults(defineProps<Props>(), {
  icon: Calendar,
  variant: "solid",
});
</script>

<template>
  <div
    :class="[
      'flex min-h-48 flex-col items-center justify-center rounded-lg bg-surface-container-lowest px-6 py-12 text-center',
      variant === 'dashed'
        ? 'border-2 border-dashed border-outline-variant'
        : 'border border-outline-variant shadow-modern-sm',
    ]">
    <div
      v-if="title"
      class="mb-6 flex h-16 w-16 items-center justify-center rounded-xl bg-surface-container text-on-surface-variant">
      <component :is="icon" class="h-8 w-8" />
    </div>

    <h3
      v-if="title"
      class="text-xl font-semibold tracking-normal text-primary md:text-2xl">
      {{ title }}
    </h3>

    <p
      :class="[
        'mx-auto max-w-md text-base leading-7 text-on-surface',
        title ? 'mt-3' : 'italic',
      ]">
      {{ message }}
    </p>

    <Link
      v-if="action"
      :href="action.href"
      class="mt-8 inline-flex items-center justify-center gap-3 rounded-lg bg-primary px-8 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-secondary">
      <span>{{ action.label }}</span>
      <component
        v-if="action.icon"
        :is="action.icon"
        class="h-5 w-5" />
    </Link>
  </div>
</template>
