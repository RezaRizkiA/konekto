<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import { CONSULTATION_AREAS } from "@/Constants/navigation";

const getCategoryHref = (slug: string): string => {
  return route("experts.index", { category: slug });
};
</script>

<template>
  <nav class="hidden h-full lg:flex items-center justify-center gap-2 font-normal text-on-surface">
    <Link
      :href="route('experts.index')"
      class="px-4 hover:text-primary transition-colors">
      Browse Experts
    </Link>

    <div class="group relative h-full">
      <button
        type="button"
        class="flex h-full items-center gap-1 px-4 py-2 hover:text-primary">
        Consultation Areas
        <Icon
          icon="solar:alt-arrow-down-linear"
          class="transition-transform group-hover:rotate-180" />
      </button>

      <div
        class="invisible opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 absolute top-full left-1/2 -translate-x-1/2 mt-0 w-80 bg-surface rounded-xl border border-surface-dim shadow-modern-lg p-3 transition-all">
        <Link
          v-for="area in CONSULTATION_AREAS"
          :key="area.slug"
          :href="getCategoryHref(area.slug)"
          class="block rounded-lg px-3 py-2 text-sm font-medium text-on-surface hover:bg-surface-container hover:text-primary transition-colors">
          {{ area.label }}
        </Link>
      </div>
    </div>

    <a href="/#how-it-works" class="px-4 hover:text-primary transition-colors">
      How It Works
    </a>

    <Link
      :href="route('register.expert')"
      class="px-4 hover:text-primary transition-colors">
      Become an Expert
    </Link>
  </nav>
</template>

