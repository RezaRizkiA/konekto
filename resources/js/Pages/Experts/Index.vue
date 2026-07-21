<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import AppHero from "@/Components/Layout/App/AppHero.vue";
import ExpertDiscoveryFilterModal from "@/Components/Experts/ExpertDiscoveryFilterModal.vue";
import ExpertDiscoveryFilters from "@/Components/Experts/ExpertDiscoveryFilters.vue";
import ExpertCardItem from "@/Components/Experts/ExpertCard.vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";
import type {
  CategoryFilterOption,
  ExpertCard,
  ExpertIndexPageProps,
  ExpertIndexQuery,
} from "@/types";

defineOptions({ layout: MarketingLayout });

const props = defineProps<ExpertIndexPageProps>();

interface FilterChip {
  id: string;
  label: string;
  remove: () => void;
}

type DiscoveryOverrides = {
  search?: string | null;
  category?: string | null;
  subcategory?: string | null;
  skills?: string[];
  sort?: string | null;
  min_rating?: number | null;
  price?: string | null;
  available?: string | null;
};

const sortOptions = [
  { value: "recommended", label: "Recommended" },
  { value: "price_high_low", label: "Price High - Low" },
  { value: "price_low_high", label: "Price Low - High" },
  { value: "highest_ratings", label: "Highest Ratings" },
  { value: "most_reviewed", label: "Most Reviewed" },
];

const priceOptions = [
  { value: "under_500k", label: "< Rp 500k" },
  { value: "500k_1m", label: "Rp 500k - Rp 1jt" },
  { value: "over_1m", label: "> Rp 1jt" },
];

const visibleLimit = ref<number>(12);
const showScrollTop = ref<boolean>(false);
const isMobileFilterOpen = ref<boolean>(false);

const categories = computed<CategoryFilterOption[]>(() => props.categoriesData.categories);
const activeCategorySlug = computed<string>(() => props.filters.category ?? "all");
const activeSubcategorySlug = computed<string>(() => props.filters.subcategory ?? "");
const activeSkillSlugs = computed<string[]>(() => props.filters.skills);
const activeSort = computed<string>(() => props.filters.sort || "recommended");
const activeSearch = computed<string>(() => props.filters.search?.trim() ?? "");
const activeMinRating = computed<number | null>(() => props.filters.min_rating);
const activePrice = computed<string>(() => props.filters.price ?? "");
const isAvailableTodayActive = computed<boolean>(() => props.filters.available === "today");

const activeCategoryOption = computed<CategoryFilterOption | undefined>(() => {
  return categories.value.find((category) => category.slug === activeCategorySlug.value);
});

const selectedSkillSet = computed<Set<string>>(() => new Set(activeSkillSlugs.value));

const activeSubcategoryOption = computed(() => {
  return activeCategoryOption.value?.subcategories?.find(
    (subcategory) => subcategory.slug === activeSubcategorySlug.value,
  );
});

const skillLabels = computed<Map<string, string>>(() => {
  const labels = new Map<string, string>();

  categories.value.forEach((category) => {
    category.subcategories?.forEach((subcategory) => {
      subcategory.skills.forEach((skill) => {
        labels.set(skill.slug, skill.label);
      });
    });
  });

  return labels;
});

const allExperts = computed<ExpertCard[]>(() => {
  const experts = new Map<number, ExpertCard>();

  props.experts.forEach((group) => {
    group.experts.forEach((expert) => {
      experts.set(expert.id, expert);
    });
  });

  return Array.from(experts.values());
});

const visibleExperts = computed<ExpertCard[]>(() => {
  return allExperts.value.slice(0, visibleLimit.value);
});

const hasExperts = computed<boolean>(() => allExperts.value.length > 0);
const isSearchActive = computed<boolean>(() => activeSearch.value !== "");
const hasActiveFilters = computed<boolean>(() => {
  return (
    activeCategorySlug.value !== "all" ||
    activeSubcategorySlug.value !== "" ||
    activeSkillSlugs.value.length > 0 ||
    activeSort.value !== "recommended" ||
    activeMinRating.value !== null ||
    activePrice.value !== "" ||
    isAvailableTodayActive.value
  );
});
const hasActiveDiscoveryState = computed<boolean>(() => {
  return isSearchActive.value || hasActiveFilters.value;
});

const resultCountLabel = computed<string>(() => {
  return new Intl.NumberFormat("id-ID").format(allExperts.value.length);
});

const emptyStateTitle = computed<string>(() => {
  if (isSearchActive.value) {
    return `Tidak ada pakar untuk "${activeSearch.value}"`;
  }

  if (hasActiveFilters.value) {
    return "Tidak ada pakar yang cocok";
  }

  return "Belum ada pakar tersedia";
});

const emptyStateMessage = computed<string>(() => {
  if (isSearchActive.value) {
    return "Coba kata kunci lain, hapus beberapa filter, atau kembali ke semua pakar.";
  }

  if (hasActiveFilters.value) {
    return "Coba bersihkan kategori, keahlian, atau urutan hasil untuk melihat lebih banyak pakar.";
  }

  return "Silakan cek kembali nanti untuk pakar yang baru disetujui.";
});

const buildQuery = (overrides: DiscoveryOverrides = {}): ExpertIndexQuery => {
  const hasOverride = (key: keyof DiscoveryOverrides): boolean => {
    return Object.prototype.hasOwnProperty.call(overrides, key);
  };

  const search = hasOverride("search")
    ? overrides.search
    : props.filters.search;
  const category = hasOverride("category")
    ? overrides.category
    : props.filters.category;
  const subcategory = hasOverride("subcategory")
    ? overrides.subcategory
    : props.filters.subcategory;
  const skills = hasOverride("skills")
    ? overrides.skills ?? []
    : props.filters.skills;
  const sort = hasOverride("sort")
    ? overrides.sort
    : props.filters.sort;
  const minRating = hasOverride("min_rating")
    ? overrides.min_rating
    : props.filters.min_rating;
  const price = hasOverride("price")
    ? overrides.price
    : props.filters.price;
  const available = hasOverride("available")
    ? overrides.available
    : props.filters.available;
  const searchValue = search ?? null;
  const categoryValue = category ?? null;
  const subcategoryValue = subcategory ?? null;
  const sortValue = sort ?? "recommended";
  const minRatingValue = minRating ?? null;
  const priceValue = price ?? null;
  const availableValue = available ?? null;
  const query: ExpertIndexQuery = {};

  if (searchValue !== null && searchValue.trim() !== "") {
    query.search = searchValue.trim();
  }

  if (categoryValue !== null && categoryValue !== "" && categoryValue !== "all") {
    query.category = categoryValue;
  }

  if (subcategoryValue !== null && subcategoryValue !== "") {
    query.subcategory = subcategoryValue;
  }

  if (skills.length > 0) {
    query.skills = skills.join(",");
  }

  if (sortValue !== "" && sortValue !== "recommended") {
    query.sort = sortValue;
  }

  if (minRatingValue !== null) {
    query.min_rating = minRatingValue;
  }

  if (priceValue !== null && priceValue !== "") {
    query.price = priceValue;
  }

  if (availableValue !== null && availableValue !== "") {
    query.available = availableValue;
  }

  return query;
};

const navigateDiscovery = (overrides: DiscoveryOverrides = {}): void => {
  router.get(route("experts.index"), buildQuery(overrides), {
    preserveScroll: true,
    preserveState: true,
    replace: true,
  });
};

const resetDiscovery = (): void => {
  router.get(route("experts.index"), {}, { replace: true });
};

const applyMobileFilters = (filters: DiscoveryOverrides): void => {
  navigateDiscovery(filters);
  isMobileFilterOpen.value = false;
};

const handleSearch = (filters: {
  search: string;
  category: string;
  subcategory: string | null;
  skills: string[];
  available: string | null;
}): void => {
  navigateDiscovery({
    search: filters.search,
    category: filters.category === "all" ? null : filters.category,
    subcategory: filters.subcategory,
    skills: filters.skills,
    available: filters.available,
  });
};

const selectCategory = (category: string): void => {
  const nextCategory = category === activeCategorySlug.value ? null : category;

  navigateDiscovery({
    category: nextCategory === "all" ? null : nextCategory,
    subcategory: null,
    skills: [],
  });
};

const selectSubcategory = (subcategory: string): void => {
  navigateDiscovery({
    subcategory: subcategory === activeSubcategorySlug.value ? null : subcategory,
    skills: [],
  });
};

const toggleSkill = (skill: string): void => {
  const skills = selectedSkillSet.value.has(skill)
    ? activeSkillSlugs.value.filter((slug) => slug !== skill)
    : [...activeSkillSlugs.value, skill];

  navigateDiscovery({ skills });
};

const updateSort = (event: Event): void => {
  const select = event.target as HTMLSelectElement;

  navigateDiscovery({ sort: select.value });
};

const toggleMinRating = (): void => {
  navigateDiscovery({ min_rating: activeMinRating.value === null ? 4 : null });
};

const selectPrice = (price: string): void => {
  navigateDiscovery({ price: activePrice.value === price ? null : price });
};

const toggleAvailableToday = (): void => {
  navigateDiscovery({ available: isAvailableTodayActive.value ? null : "today" });
};

const removeSkill = (skill: string): void => {
  navigateDiscovery({
    skills: activeSkillSlugs.value.filter((slug) => slug !== skill),
  });
};

const activeChips = computed<FilterChip[]>(() => {
  const chips: FilterChip[] = [];

  if (isSearchActive.value) {
    chips.push({
      id: "search",
      label: `Pencarian: ${activeSearch.value}`,
      remove: () => navigateDiscovery({ search: null }),
    });
  }

  if (activeCategorySlug.value !== "all") {
    chips.push({
      id: "category",
      label: activeCategoryOption.value?.label ?? activeCategorySlug.value,
      remove: () => navigateDiscovery({ category: null, subcategory: null, skills: [] }),
    });
  }

  if (activeSubcategorySlug.value !== "") {
    chips.push({
      id: "subcategory",
      label: activeSubcategoryOption.value?.label ?? activeSubcategorySlug.value,
      remove: () => navigateDiscovery({ subcategory: null, skills: [] }),
    });
  }

  activeSkillSlugs.value.forEach((skill) => {
    chips.push({
      id: `skill-${skill}`,
      label: skillLabels.value.get(skill) ?? skill,
      remove: () => removeSkill(skill),
    });
  });

  if (activeSort.value !== "recommended") {
    chips.push({
      id: "sort",
      label: sortOptions.find((option) => option.value === activeSort.value)?.label ?? activeSort.value,
      remove: () => navigateDiscovery({ sort: "recommended" }),
    });
  }

  if (activeMinRating.value !== null) {
    chips.push({
      id: "min-rating",
      label: "Rating 4.0+",
      remove: () => navigateDiscovery({ min_rating: null }),
    });
  }

  if (activePrice.value !== "") {
    chips.push({
      id: "price",
      label: `Harga ${priceOptions.find((option) => option.value === activePrice.value)?.label ?? activePrice.value}`,
      remove: () => navigateDiscovery({ price: null }),
    });
  }

  if (isAvailableTodayActive.value) {
    chips.push({
      id: "available",
      label: "Tersedia Hari Ini",
      remove: () => navigateDiscovery({ available: null }),
    });
  }

  return chips;
});

const mobileFilterCount = computed<number>(() => activeChips.value.length);

const buildExpertShowParams = (expert: ExpertCard): Record<string, string> => {
  const params: Record<string, string> = { expert: expert.slug };
  if (activeCategorySlug.value && activeCategorySlug.value !== "all") {
    params.category = activeCategorySlug.value;
  }
  if (activeSubcategorySlug.value) {
    params.subcategory = activeSubcategorySlug.value;
  }
  if (activeSkillSlugs.value && activeSkillSlugs.value.length > 0) {
    params.skills = activeSkillSlugs.value.join(",");
  }

  return params;
};

const expertProfileHref = (expert: ExpertCard): string => {
  return route("experts.show", buildExpertShowParams(expert));
};

const handleExpertClick = (expert: ExpertCard): void => {
  router.visit(expertProfileHref(expert));
};

const handleScroll = (): void => {
  showScrollTop.value = window.scrollY > 300;
};

const scrollToTop = (): void => {
  window.scrollTo({ top: 0, behavior: "smooth" });
};

const loadMore = (): void => {
  visibleLimit.value += 12;
};

watch(
  () => [props.filters, props.experts],
  () => {
    visibleLimit.value = 12;
  },
  { deep: true },
);

onMounted(() => {
  window.addEventListener("scroll", handleScroll);
});

onUnmounted(() => {
  window.removeEventListener("scroll", handleScroll);
});
</script>

<template>
  <div>
    <Head title="Discover" />

    <AppHero
      :initial-search="activeSearch"
      :initial-category="activeCategorySlug"
      :initial-subcategory="activeSubcategorySlug"
      :initial-skills="activeSkillSlugs"
      :initial-available="filters.available"
      :categories="categories"
      @search="handleSearch" />

    <main class="app-container pt-8 pb-28 md:pt-10 md:pb-32 lg:py-10">
      <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
        <aside
          class="hidden w-full shrink-0 lg:sticky lg:top-28 lg:block lg:w-72">
          <div
            class="max-h-[calc(100dvh-8rem)] overflow-y-auto overscroll-contain rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm scrollbar-thin">
            <ExpertDiscoveryFilters
              :categories="categories"
              :active-category-slug="activeCategorySlug"
              :active-subcategory-slug="activeSubcategorySlug"
              :active-skill-slugs="activeSkillSlugs"
              :active-min-rating="activeMinRating"
              :active-price="activePrice"
              :is-available-today-active="isAvailableTodayActive"
              :price-options="priceOptions"
              @select-category="selectCategory"
              @select-subcategory="selectSubcategory"
              @toggle-skill="toggleSkill"
              @toggle-min-rating="toggleMinRating"
              @select-price="selectPrice"
              @toggle-available-today="toggleAvailableToday" />
          </div>
        </aside>

        <section class="min-w-0 flex-1">
          <div class="mb-5 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <div class="min-w-0">
              <div
                v-if="activeChips.length > 0"
                class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-on-surface-variant">
                  Filter Aktif:
                </span>

                <button
                  v-for="chip in activeChips"
                  :key="chip.id"
                  type="button"
                  class="inline-flex max-w-full items-center gap-2 rounded-full border border-outline-variant bg-surface-container px-3 py-1 text-xs font-medium text-on-surface transition-colors hover:border-primary hover:text-primary"
                  @click="chip.remove">
                  <span class="truncate">{{ chip.label }}</span>
                  <Icon icon="lucide:x" class="h-3.5 w-3.5 shrink-0" />
                </button>

                <button
                  type="button"
                  class="text-xs font-bold text-error transition-colors hover:text-primary"
                  @click="resetDiscovery">
                  Clear All
                </button>
              </div>

              <p
                v-else
                class="text-sm font-medium text-on-surface-variant">
                Semua pakar tersedia
              </p>
            </div>

            <div class="flex shrink-0 flex-col gap-3 sm:flex-row sm:items-center">
              <p class="text-sm text-on-surface-variant">
                Found
                <span class="font-bold text-primary">{{ resultCountLabel }}</span>
                Experts
              </p>

              <select
                class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary"
                :value="activeSort"
                @change="updateSort">
                <option
                  v-for="option in sortOptions"
                  :key="option.value"
                  :value="option.value">
                  {{ option.label }}
                </option>
              </select>
            </div>
          </div>

          <div
            v-if="hasExperts"
            class="grid grid-cols-1 gap-6 lg:grid-cols-2 xl:grid-cols-3">
            <ExpertCardItem
              v-for="expert in visibleExperts"
              :key="expert.id"
              :expert="expert"
              :profile-href="expertProfileHref(expert)"
              class="h-full"
              @click="handleExpertClick(expert)" />
          </div>

          <div
            v-else
            class="flex min-h-80 flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest px-6 py-14 text-center">
            <div class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-surface-container text-on-surface-variant">
              <Icon icon="lucide:search-x" class="h-8 w-8" />
            </div>

            <h2 class="text-2xl font-bold tracking-normal text-text-primary md:text-3xl">
              {{ emptyStateTitle }}
            </h2>

            <p class="mt-3 max-w-md text-sm leading-6 text-text-secondary md:text-base">
              {{ emptyStateMessage }}
            </p>

            <button
              v-if="hasActiveDiscoveryState"
              type="button"
              class="mt-8 inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-secondary"
              @click="resetDiscovery">
              <Icon icon="lucide:rotate-ccw" class="h-4 w-4" />
              Reset search and filters
            </button>
          </div>

          <div
            v-if="visibleExperts.length < allExperts.length"
            class="mt-10 border-t border-outline-variant pt-8 text-center">
            <p class="mx-auto mb-4 max-w-xs text-sm text-on-surface-variant">
              Menampilkan {{ visibleExperts.length }} dari {{ resultCountLabel }} Experts
            </p>

            <button
              type="button"
              class="inline-flex min-w-64 items-center justify-center rounded-lg bg-surface-container px-6 py-3 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
              @click="loadMore">
              Muat Lebih Banyak Expert
            </button>
          </div>
        </section>
      </div>
    </main>

    <button
      type="button"
      class="fixed inset-x-0 bottom-0 z-40 inline-flex min-h-20 items-center justify-center gap-2 rounded-t-4xl border-t border-outline-variant bg-surface-container-lowest px-6 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-sm font-black text-on-surface shadow-modern-lg transition-colors hover:text-primary lg:hidden"
      @click="isMobileFilterOpen = true">
      <Icon icon="lucide:sliders-horizontal" class="h-4 w-4" />
      Filters
      <span
        v-if="mobileFilterCount > 0"
        class="ml-1 inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-primary px-2 text-xs font-black text-on-primary">
        {{ mobileFilterCount }}
      </span>
    </button>

    <ExpertDiscoveryFilterModal
      :show="isMobileFilterOpen"
      :categories="categories"
      :active-category-slug="activeCategorySlug"
      :active-subcategory-slug="activeSubcategorySlug"
      :active-skill-slugs="activeSkillSlugs"
      :active-min-rating="activeMinRating"
      :active-price="activePrice"
      :is-available-today-active="isAvailableTodayActive"
      :price-options="priceOptions"
      @close="isMobileFilterOpen = false"
      @apply="applyMobileFilters" />

    <Transition
      enter-active-class="transition ease-out duration-300"
      enter-from-class="opacity-0 translate-y-10"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-300"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-10">
      <button
        v-show="showScrollTop"
        type="button"
        class="fixed bottom-24 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full border border-border-bg bg-bg-primary text-text-primary shadow-modern-md transition-all duration-300 hover:-translate-y-1 hover:text-brand-blue hover:shadow-modern-lg lg:bottom-6"
        aria-label="Scroll to top"
        @click="scrollToTop">
        <Icon icon="solar:alt-arrow-up-linear" class="h-6 w-6" />
      </button>
    </Transition>
  </div>
</template>
