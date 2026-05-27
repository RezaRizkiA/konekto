<script setup lang="ts">
import { computed, ref } from "vue";
import { Icon } from "@iconify/vue";
import type { ExpertShow } from "@/types";

interface Props {
  expert: ExpertShow;
}

const props = defineProps<Props>();

const showFullBio = ref<boolean>(false);

const languageMap: Record<string, string> = {
  Indonesia: "ID",
  English: "EN",
};

const formattedLanguages = computed<string>(() => {
  return props.expert.languages
    .map(language => languageMap[language] ?? language)
    .join(", ");
});

const firstName = computed<string>(() => {
  return props.expert.name.split(" ")[0] ?? props.expert.name;
});
</script>

<template>
  <div class="space-y-8">
    <section>
      <h2 class="text-2xl font-semibold text-primary mb-6">
        About {{ firstName }}
      </h2>

      <div
        v-if="props.expert.bio === ''"
        class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant">
        <Icon
          icon="solar:user-speak-rounded-bold-duotone"
          class="w-10 h-10 text-outline mb-2" />
        <p class="text-on-surface-variant text-sm font-medium">
          Bio is not available
        </p>
      </div>

      <div
        v-else
        class="space-y-4 text-base text-on-surface-variant leading-relaxed">
        <p
          class="whitespace-pre-line"
          :class="{ 'line-clamp-5': !showFullBio }">
          {{ props.expert.bio }}
        </p>

        <button
          v-if="props.expert.bio.length > 250"
          type="button"
          class="text-sm font-semibold text-primary hover:text-primary/80 transition-colors inline-flex items-center gap-1"
          @click="showFullBio = !showFullBio">
          {{ showFullBio ? "Hide" : "Show more" }}
          <Icon
            icon="solar:alt-arrow-down-linear"
            class="w-3.5 h-3.5 transition-transform"
            :class="{ 'rotate-180': showFullBio }" />
        </button>
      </div>
    </section>

    <section
      class="p-6 rounded-xl border border-outline-variant bg-surface-container-low">
      <h3 class="text-xs font-bold text-primary mb-4 uppercase tracking-widest">
        Additional Information
      </h3>

      <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <li
          v-if="props.expert.languages.length > 0"
          class="flex items-center gap-3">
          <Icon
            icon="solar:global-bold-duotone"
            class="w-5 h-5 text-secondary" />
          <span class="text-base text-on-surface">
            Language {{ formattedLanguages }}
          </span>
        </li>

        <li class="flex items-center gap-3">
          <Icon
            icon="solar:calendar-bold-duotone"
            class="w-5 h-5 text-secondary" />
          <span class="text-base text-on-surface">
            {{ props.expert.yearsOfExperience }}+ Years of Experience
          </span>
        </li>

        <li class="flex items-center gap-3">
          <Icon
            icon="solar:users-group-rounded-bold-duotone"
            class="w-5 h-5 text-secondary" />
          <span class="text-base text-on-surface">
            {{ props.expert.totalAppointments }} Completed Sessions
          </span>
        </li>
      </ul>
    </section>

    <section v-if="props.expert.categories.length > 0">
      <h3 class="text-xs font-bold text-primary mb-3 uppercase tracking-widest">
        Domain Keahlian
      </h3>

      <div class="flex flex-wrap gap-2">
        <span
          v-for="category in props.expert.categories"
          :key="category"
          class="px-3 py-1.5 rounded-lg text-sm font-medium bg-surface-container-high text-on-surface-variant border border-outline-variant/50">
          {{ category }}
        </span>
      </div>
    </section>
  </div>
</template>
