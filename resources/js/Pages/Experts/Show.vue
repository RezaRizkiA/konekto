<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";
import ExpertProfileHeader from "@/Components/Experts/Show/ExpertProfileHeader.vue";
import ExpertTabs from "@/Components/Experts/Show/ExpertTabs.vue";
import ExpertProfileTab from "@/Components/Experts/Show/ExpertProfileTab.vue";
import ExpertExpertiseTab from "@/Components/Experts/Show/ExpertExpertiseTab.vue";
import ExpertReviewsTab from "@/Components/Experts/Show/ExpertReviewsTab.vue";
import ConsultationPackages from "@/Components/Experts/Show/ConsultationPackages.vue";
import type { ExpertShowPageProps, ExpertShowTabKey } from "@/types";

defineOptions({ layout: MarketingLayout });

const props = defineProps<ExpertShowPageProps>();

const activeTab = ref<ExpertShowTabKey>("profil");

const tabs = [
  { key: "profil", label: "Profile & Experience" },
  { key: "keahlian", label: "Expertise Area" },
  { key: "ulasan", label: "Client Reviews" },
] as const;

const isOnline = computed<boolean>(
  () => props.expert.availabilityStatus === "available",
);

const bookingSidebarRef = ref<any>(null);

const handleSelectSkill = (skillId: number) => {
  if (bookingSidebarRef.value) {
    bookingSidebarRef.value.selectedSkillId = skillId;
  }
};
</script>

<template>
  <Head :title="props.expert.name" />

  <div class="app-container min-h-dvh pt-8 pb-28 md:pt-12 md:pb-32 lg:py-16">
    <div class="flex flex-col justify-between lg:flex-row gap-12">
      <main class="grow lg:max-w-190">
        <ExpertProfileHeader :expert="props.expert" :is-online="isOnline" />

        <ExpertTabs v-model="activeTab" :tabs="tabs" />

        <ExpertProfileTab
          v-show="activeTab === 'profil'"
          :expert="props.expert" />

        <ExpertExpertiseTab
          v-show="activeTab === 'keahlian'"
          :expert="props.expert"
          @select-skill="handleSelectSkill" />

        <ExpertReviewsTab
          v-show="activeTab === 'ulasan'"
          :reviews="props.expert.reviews" />
      </main>

      <aside class="w-full lg:w-95 lg:shrink-0">
        <ConsultationPackages
          ref="bookingSidebarRef"
          :expert="props.expert"
          :packages="props.packages" />
      </aside>
    </div>
  </div>
</template>
