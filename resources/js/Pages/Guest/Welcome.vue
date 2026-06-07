<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import GuestHero from "@/Components/Layout/Guest/GuestHero.vue";
import GuestTrustBar from "@/Components/Layout/Guest/GuestTrustBar.vue";
import GuestHowitWork from "@/Components/Layout/Guest/GuestHowitWork.vue";
import GuestConsultants from "@/Components/Layout/Guest/GuestConsultants.vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";
import { useTheme } from "@/Composables/useTheme";
import type { WelcomePageProps } from "@/types";

defineOptions({ layout: MarketingLayout });

const props = defineProps<WelcomePageProps>();

const { isDark, toggleTheme } = useTheme();
</script>

<template>
  <Head title="Konekto - Connect with World-Class Industry Experts" />

  <GuestHero />
  <GuestTrustBar />

  <GuestConsultants
    :experts="props.featuredExperts ?? []"
    :categories="props.categories ?? []" />

  <GuestHowitWork />

  <button
    type="button"
    class="fixed bottom-6 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full bg-surface border border-outline-variant text-on-surface shadow-modern-md transition-all duration-300 hover:shadow-modern-lg hover:-translate-y-1 hover:text-primary"
    aria-label="Toggle Theme"
    @click="toggleTheme">
    <Icon
      :icon="isDark ? 'solar:sun-bold-duotone' : 'solar:moon-bold-duotone'"
      class="h-6 w-6" />
  </button>
</template>
