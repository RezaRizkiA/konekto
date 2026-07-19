<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import GuestHero from "@/Components/Layout/Guest/GuestHero.vue";
import GuestTrustBar from "@/Components/Layout/Guest/GuestTrustBar.vue";
import GuestHowitWork from "@/Components/Layout/Guest/GuestHowitWork.vue";
import GuestConsultants from "@/Components/Layout/Guest/GuestConsultants.vue";
import GuestTestimonials from "@/Components/Layout/Guest/GuestTestimonials.vue";
import GuestFaq from "@/Components/Layout/Guest/GuestFaq.vue";
import GuestCta from "@/Components/Layout/Guest/GuestCta.vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";
import type { WelcomePageProps } from "@/types";

defineOptions({ layout: MarketingLayout });

const props = defineProps<WelcomePageProps>();

</script>

<template>
  <Head title="Konekto - Connect with World-Class Industry Experts" />

  <div class="bg-marketing-canvas text-marketing-ink">
    <GuestHero />
    <GuestTrustBar />
    <GuestHowitWork />

    <GuestConsultants
      :experts="props.featuredExperts ?? []"
      :categories="props.categories ?? []" />
    <GuestTestimonials />
    <GuestFaq />
    <GuestCta />
  </div>

</template>
