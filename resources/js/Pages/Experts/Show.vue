<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ExpertProfileHeader from "@/Components/Experts/Show/ExpertProfileHeader.vue";
import ExpertTabs from "@/Components/Experts/Show/ExpertTabs.vue";
import ExpertProfileTab from "@/Components/Experts/Show/ExpertProfileTab.vue";
import ExpertExpertiseTab from "@/Components/Experts/Show/ExpertExpertiseTab.vue";
import ExpertReviewsTab from "@/Components/Experts/Show/ExpertReviewsTab.vue";
import ExpertBookingSidebar from "@/Components/Experts/Show/ExpertBookingSidebar.vue";
import type {
  AvailableSlot,
  ExpertShowPageProps,
  ExpertShowTabKey,
} from "@/types";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps<ExpertShowPageProps>();

const activeTab = ref<ExpertShowTabKey>("profil");

const tabs = [
  { key: "profil", label: "Profile & Experience" },
  { key: "keahlian", label: "Expertise Area" },
  { key: "ulasan", label: "Client Reviews" },
] as const;

const availableSlots = ref<AvailableSlot[]>([...props.available_slots]);

const isOnline = computed<boolean>(
  () => props.expert.availabilityStatus === "available",
);
</script>

<template>
  <Head :title="props.expert.name" />

  <div class="app-container min-h-dvh py-8 md:py-12 lg:py-16">
    <div class="flex flex-col justify-between lg:flex-row gap-12">
      <main class="grow lg:max-w-190">
        <ExpertProfileHeader :expert="props.expert" :is-online="isOnline" />

        <ExpertTabs v-model="activeTab" :tabs="tabs" />

        <ExpertProfileTab
          v-show="activeTab === 'profil'"
          :expert="props.expert" />

        <ExpertExpertiseTab
          v-show="activeTab === 'keahlian'"
          :expert="props.expert" />

        <ExpertReviewsTab
          v-show="activeTab === 'ulasan'"
          :reviews="props.expert.reviews" />
      </main>

      <aside class="w-full lg:w-95 lg:shrink-0">
        <ExpertBookingSidebar
          :expert="props.expert"
          :packages="props.packages"
          :available-slots="availableSlots" />
      </aside>
    </div>
  </div>
</template>
