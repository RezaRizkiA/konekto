<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "lucide-vue-next";
import ExpertCard from "@/Components/Experts/ExpertCard.vue";
import { useScrollReveal } from "@/Composables/useScrollReveal";
import type { ExpertGroup } from "@/types";

interface Props {
  expertGroups: ExpertGroup[];
}

const props = defineProps<Props>();

const { reveal, animate } = useScrollReveal();

const categories = computed(() =>
  props.expertGroups.map((g) => ({ name: g.category, slug: g.categorySlug })),
);

const activeCategory = ref<string | null>(
  categories.value.length > 0 ? categories.value[0].slug : null,
);

const displayedExperts = computed(() => {
  if (activeCategory.value === null) {
    return props.expertGroups.flatMap((g) => g.experts);
  }

  const group = props.expertGroups.find(
    (g) => g.categorySlug === activeCategory.value,
  );
  return group?.experts ?? [];
});

const featuredExperts = computed(() =>
  displayedExperts.value.slice(0, 3),
);

const selectCategory = async (
  category: { name: string; slug: string } | null,
  force = false,
): Promise<void> => {
  const categorySlug = category?.slug ?? null;

  if (categorySlug === activeCategory.value && !force) {
    return;
  }

  activeCategory.value = categorySlug;

  await animateCards();
};

const animateCards = async (): Promise<void> => {
  await nextTick();

  animate(".gc-grid .gc-card", {
    y: 20,
    duration: 0.45,
    stagger: 0.08,
  });
};

onMounted(() => {
  reveal(".gc-heading", { y: 24 });
  reveal(".gc-subtext", { y: 16, delay: 0.1 });
  reveal(".gc-filters", { y: 12, delay: 0.15 });
  reveal(".gc-grid", { y: 24, delay: 0.2 });
  if (categories.value.length > 0) {
    selectCategory(categories.value[0], true);
  }
});
</script>

<template>
  <section id="experts" class="bg-canvas py-24 font-sans text-ink">
    <div class="app-container">
      <div
        class="mb-12 flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
        <div class="max-w-3xl">
          <p class="mb-3 text-sm font-medium text-signature-coral">
            Konekto featured experts
          </p>
          <h2
            class="gc-heading text-3xl font-normal leading-tight text-ink sm:text-4xl lg:text-[40px]">
            Guidance from specialists who understand the work.
          </h2>
          <p class="gc-subtext mt-4 max-w-2xl text-base leading-7 text-body">
            Compare expertise, consultation focus, and pricing before choosing
            the right person for your next decision.
          </p>
        </div>

        <Link
          :href="route('experts.index')"
          class="inline-flex min-h-11 shrink-0 items-center gap-2 self-start rounded-lg text-base font-medium text-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 md:self-auto">
          View all experts
          <ArrowRight class="h-4 w-4" aria-hidden="true" />
        </Link>
      </div>

      <div
        v-if="categories.length > 0"
        class="gc-filters mb-10 overflow-x-auto pb-2">
        <div
          class="flex min-w-max items-center gap-2 p-2"
          role="group"
          aria-label="Filter experts by consultation area">
          <button
            v-for="category in categories"
            :key="category.slug"
            type="button"
            class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            :class="
              activeCategory === category.slug
                ? 'border-ink bg-ink text-canvas'
                : 'border-hairline bg-canvas text-body hover:border-ink'
            "
            :aria-pressed="activeCategory === category.slug"
            @click="selectCategory(category)">
            {{ category.name }}
          </button>
        </div>
      </div>

      <div
        v-if="featuredExperts.length > 0"
        class="gc-grid grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-8">
        <ExpertCard
          v-for="expert in featuredExperts"
          :key="expert.id"
          :expert="expert"
          :profile-href="route('experts.show', { expert: expert.slug })"
          class="gc-card w-full" />
      </div>

      <div
        v-else
        class="gc-grid rounded-xl border border-hairline bg-surface-soft px-6 py-16 text-center"
        role="status">
        <h3 class="text-xl font-normal text-ink">
          No experts found for this category
        </h3>
        <p class="mt-2 text-sm text-body">
          Try selecting a different consultation area.
        </p>
      </div>
    </div>
  </section>
</template>
