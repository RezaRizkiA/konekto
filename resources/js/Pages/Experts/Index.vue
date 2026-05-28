<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import AppHero from "@/Components/Layout/App/AppHero.vue";
import ExpertCategory from "@/Components/Layout/App/ExpertCategory.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import type {
  ExpertCard,
  ExpertGroup,
  ExpertIndexPageProps,
  ExpertIndexQuery,
} from "@/types";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps<ExpertIndexPageProps>();

const activeCategory = ref<string>(props.filters.category ?? "All Expert");
const activeSubcategory = ref<string>(props.filters.subcategory ?? "");
const activeSkills = ref<string[]>(props.filters.skills);
const activeSort = ref<string>(props.filters.sort);

const showScrollTop = ref<boolean>(false);

const filteredExperts = computed<ExpertGroup[]>(() => props.experts);

watch(
  [activeCategory, activeSubcategory, activeSkills, activeSort],
  ([category, subcategory, skills, sort]) => {
    const query: ExpertIndexQuery = {};

    if (category !== "" && category !== "All Expert") {
      query.category = category;
    }

    if (subcategory !== "") {
      query.subcategory = subcategory;
    }

    if (skills.length > 0) {
      query.skills = skills.join(",");
    }

    if (sort !== "" && sort !== "recommended") {
      query.sort = sort;
    }

    router.get(route("experts.index"), query, {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  },
  { deep: true },
);

const initialCategory = computed<string | undefined>(() => {
  return props.filters.category ?? undefined;
});

const initialSubcategory = computed<string | undefined>(() => {
  return props.filters.subcategory ?? undefined;
});

const handleExpertClick = (expert: ExpertCard): void => {
  router.visit(route("experts.show", { expert: expert.slug }));
};

const handleViewAll = (category: string): void => {
  router.visit(route("experts.index", { category }));
};

const handleScroll = (): void => {
  showScrollTop.value = window.scrollY > 300;
};

const scrollToTop = (): void => {
  window.scrollTo({ top: 0, behavior: "smooth" });
};

onMounted(() => {
  window.addEventListener("scroll", handleScroll);
});

onUnmounted(() => {
  window.removeEventListener("scroll", handleScroll);
});
</script>

<template>
  <Head title="Discover" />

  <AppHero
    :categories-data="props.categoriesData"
    :initial-category="initialCategory"
    :initial-subcategory="initialSubcategory"
    :initial-subsubcategory="props.filters.skills"
    :initial-sort="props.filters.sort"
    @update:category="activeCategory = $event"
    @update:subcategory="activeSubcategory = $event"
    @update:subsubcategory="activeSkills = $event"
    @update:sort="activeSort = $event" />

  <section class="app-container pt-4 pb-24">
    <div class="flex flex-col gap-8">
      <ExpertCategory
        v-for="group in filteredExperts"
        :key="group.category"
        :category="group.category"
        :experts="group.experts"
        :is-single-category="activeCategory !== 'All Expert'"
        @expert-click="handleExpertClick"
        @view-all="handleViewAll(group.category)" />
    </div>
  </section>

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
      class="fixed bottom-6 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full bg-bg-primary border border-border-bg text-text-primary shadow-modern-md transition-all duration-300 hover:shadow-modern-lg hover:-translate-y-1 hover:text-brand-blue"
      aria-label="Scroll to top"
      @click="scrollToTop">
      <Icon icon="solar:alt-arrow-up-linear" class="h-6 w-6" />
    </button>
  </Transition>
</template>
