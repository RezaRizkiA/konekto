<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Podcast } from "lucide-vue-next";

defineProps<{
  title: string;
  description: string;
}>();
</script>

<template>
  <main
    class="relative flex min-h-screen items-center justify-center bg-surface-container-low px-6 py-24 font-jakarta text-on-surface sm:px-10">
    <Link
      :href="route('welcome')"
      class="absolute left-6 top-6 flex items-center gap-3 sm:left-10 sm:top-8">
      <span
        class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-on-primary shadow-modern-sm">
        <Podcast class="h-5 w-5" />
      </span>
      <span class="text-xl font-black uppercase tracking-tight">Konekto</span>
    </Link>

    <section
      class="w-full max-w-md rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm sm:p-8">
      <div
        class="mx-auto flex h-14 w-14 items-center justify-center rounded-lg bg-tertiary-container text-on-tertiary-container">
        <slot name="icon" />
      </div>

      <header class="mt-6 text-center">
        <h1 class="text-2xl font-semibold tracking-normal text-on-surface">
          {{ title }}
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          {{ description }}
        </p>
      </header>

      <div class="mt-8">
        <slot />
      </div>

      <footer
        v-if="$slots.footer"
        class="mt-8 border-t border-outline-variant pt-6">
        <slot name="footer" />
      </footer>
    </section>
  </main>
</template>
