<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import ExpertDiscoveryFilters from "@/Components/Experts/ExpertDiscoveryFilters.vue";
import type { CategoryFilterOption } from "@/types";

interface PriceOption {
  value: string;
  label: string;
}

interface FilterDraft {
  category: string | null;
  subcategory: string | null;
  skills: string[];
  min_rating: number | null;
  price: string | null;
  available: string | null;
}

const props = defineProps<{
  show: boolean;
  categories: CategoryFilterOption[];
  activeCategorySlug: string;
  activeSubcategorySlug: string;
  activeSkillSlugs: string[];
  activeMinRating: number | null;
  activePrice: string;
  isAvailableTodayActive: boolean;
  priceOptions: PriceOption[];
}>();

const emit = defineEmits<{
  close: [];
  apply: [filters: FilterDraft];
}>();

const titleId = computed<string>(() => "expert-discovery-filter-modal-title");
const draftCategory = ref<string>(props.activeCategorySlug);
const draftSubcategory = ref<string>(props.activeSubcategorySlug);
const draftSkills = ref<string[]>([...props.activeSkillSlugs]);
const draftMinRating = ref<number | null>(props.activeMinRating);
const draftPrice = ref<string>(props.activePrice);
const draftAvailable = ref<string | null>(props.isAvailableTodayActive ? "today" : null);

const draftFilterCount = computed<number>(() => {
  let count = 0;

  if (draftCategory.value !== "all") {
    count += 1;
  }

  if (draftSubcategory.value !== "") {
    count += 1;
  }

  count += draftSkills.value.length;

  if (draftMinRating.value !== null) {
    count += 1;
  }

  if (draftPrice.value !== "") {
    count += 1;
  }

  if (draftAvailable.value === "today") {
    count += 1;
  }

  return count;
});

const isDraftAvailableTodayActive = computed<boolean>(() => draftAvailable.value === "today");

const syncDraftFromProps = (): void => {
  draftCategory.value = props.activeCategorySlug;
  draftSubcategory.value = props.activeSubcategorySlug;
  draftSkills.value = [...props.activeSkillSlugs];
  draftMinRating.value = props.activeMinRating;
  draftPrice.value = props.activePrice;
  draftAvailable.value = props.isAvailableTodayActive ? "today" : null;
};

const closeModal = (): void => {
  emit("close");
};

const selectDraftCategory = (category: string): void => {
  const nextCategory = category === draftCategory.value ? "all" : category;

  draftCategory.value = nextCategory;
  draftSubcategory.value = "";
  draftSkills.value = [];
};

const selectDraftSubcategory = (subcategory: string): void => {
  draftSubcategory.value = subcategory === draftSubcategory.value ? "" : subcategory;
  draftSkills.value = [];
};

const toggleDraftSkill = (skill: string): void => {
  draftSkills.value = draftSkills.value.includes(skill)
    ? draftSkills.value.filter((slug) => slug !== skill)
    : [...draftSkills.value, skill];
};

const toggleDraftMinRating = (): void => {
  draftMinRating.value = draftMinRating.value === null ? 4 : null;
};

const selectDraftPrice = (price: string): void => {
  draftPrice.value = draftPrice.value === price ? "" : price;
};

const toggleDraftAvailableToday = (): void => {
  draftAvailable.value = draftAvailable.value === "today" ? null : "today";
};

const clearDraft = (): void => {
  draftCategory.value = "all";
  draftSubcategory.value = "";
  draftSkills.value = [];
  draftMinRating.value = null;
  draftPrice.value = "";
  draftAvailable.value = null;
};

const applyDraft = (): void => {
  emit("apply", {
    category: draftCategory.value === "all" ? null : draftCategory.value,
    subcategory: draftSubcategory.value === "" ? null : draftSubcategory.value,
    skills: draftSkills.value,
    min_rating: draftMinRating.value,
    price: draftPrice.value === "" ? null : draftPrice.value,
    available: draftAvailable.value,
  });
};

const handleKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && props.show) {
    closeModal();
  }
};

watch(
  () => props.show,
  (isOpen) => {
    if (typeof document === "undefined") {
      return;
    }

    document.body.style.overflow = isOpen ? "hidden" : "";

    if (isOpen) {
      syncDraftFromProps();
    }
  },
  { immediate: true },
);

if (typeof window !== "undefined") {
  window.addEventListener("keydown", handleKeydown);
}

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("keydown", handleKeydown);
  }

  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="props.show"
        class="fixed inset-0 z-100 bg-scrim/45 backdrop-blur-sm lg:hidden"
        role="presentation"
        @click.self="closeModal">
        <Transition
          appear
          enter-active-class="transition duration-250 ease-out"
          enter-from-class="translate-y-6 opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="translate-y-0 opacity-100"
          leave-to-class="translate-y-6 opacity-0">
          <section
            class="flex h-[100dvh] w-full flex-col overflow-hidden bg-surface-container-lowest text-on-surface shadow-modern-lg"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="titleId">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-5 py-4">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                  <Icon icon="lucide:sliders-horizontal" class="h-5 w-5" />
                </div>

                <div class="min-w-0">
                  <h2
                    :id="titleId"
                    class="text-lg font-black tracking-normal text-on-surface">
                    Filters
                  </h2>
                  <p class="mt-1 text-sm leading-5 text-on-surface-variant">
                    Pilih filter untuk menemukan pakar yang paling sesuai.
                  </p>
                </div>
              </div>

              <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                aria-label="Close filters"
                @click="closeModal">
                <Icon icon="lucide:x" class="h-5 w-5" />
              </button>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5 scrollbar-thin">
              <ExpertDiscoveryFilters
                :categories="props.categories"
                :active-category-slug="draftCategory"
                :active-subcategory-slug="draftSubcategory"
                :active-skill-slugs="draftSkills"
                :active-min-rating="draftMinRating"
                :active-price="draftPrice"
                :is-available-today-active="isDraftAvailableTodayActive"
                :price-options="props.priceOptions"
                @select-category="selectDraftCategory"
                @select-subcategory="selectDraftSubcategory"
                @toggle-skill="toggleDraftSkill"
                @toggle-min-rating="toggleDraftMinRating"
                @select-price="selectDraftPrice"
                @toggle-available-today="toggleDraftAvailableToday" />
            </div>

            <footer class="flex shrink-0 gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4">
              <button
                type="button"
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-bold text-on-surface transition-colors hover:border-primary hover:text-primary"
                @click="clearDraft">
                Clear All
                <span
                  v-if="draftFilterCount > 0"
                  class="ml-2 rounded-full bg-surface-container px-2 py-0.5 text-xs text-on-surface-variant">
                  {{ draftFilterCount }}
                </span>
              </button>

              <button
                type="button"
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg bg-primary px-4 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
                @click="applyDraft">
                Terapkan Filter
              </button>
            </footer>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
