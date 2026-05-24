<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Icon } from '@iconify/vue';
import AppHero from '@/Components/Layout/App/AppHero.vue';
import ExpertCategory from '@/Components/Layout/App/ExpertCategory.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineOptions({ layout: AuthenticatedLayout });

interface Expert {
  id: number;
  slug?: string;
  name: string;
  title: string;
  price: string;
  rating: number;
  image: string;
  isTopRated: boolean;
  subcategories?: string[];
  skills?: string[];
}

interface ExpertGroup {
  category: string;
  experts: Expert[];
}

interface Props {
  experts?: ExpertGroup[];
  categoriesData?: Record<string, Record<string, string[]> | null>;
  filters?: {
    category?: string;
    subcategory?: string;
    skills?: string[] | null;
    sort?: string;
  };
}

const props = defineProps<Props>();

// State
const activeCategory = ref(props.filters?.category || 'All Expert');
const activeSubcategory = ref(props.filters?.subcategory || '');
const activeSkills = ref<string[]>(props.filters?.skills || []);
const activeSort = ref(props.filters?.sort || 'recommended');

// Since filtering is now done in backend, we just return the props.experts
const filteredExperts = computed(() => props.experts || []);

// Watch for changes and update URL via Inertia

watch([activeCategory, activeSubcategory, activeSkills, activeSort], ([newCat, newSubCat, newSkills, newSort]) => {
  const query: Record<string, any> = {};
  
  if (newCat && newCat !== 'All Expert') {
    query.category = newCat;
  }
  if (newSubCat) {
    query.subcategory = newSubCat;
  }
  if (newSkills && newSkills.length > 0) {
    query.skills = newSkills.join(',');
  }
  if (newSort && newSort !== 'recommended') {
    query.sort = newSort;
  }

  router.get(route('expert.index'), query, {
    preserveState: true,
    preserveScroll: true,
    replace: true, // Replace the current history state to not spam back button
  });
}, { deep: true });

// Handlers
const handleExpertClick = (expert: Expert) => {
  router.visit(route('expert.show', expert.slug || expert.id));
};

const handleViewAll = (category?: string) => {
  router.visit(route('experts.index', { category }));
};

// Scroll to top logic
const showScrollTop = ref(false);

const handleScroll = () => {
  showScrollTop.value = window.scrollY > 300;
};

const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
};

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});

</script>

<template>
  <Head title="Discover" />

  <!-- Category Filter -->
  <AppHero
    :categories-data="props.categoriesData"
    :initial-category="props.filters?.category"
    :initial-subcategory="props.filters?.subcategory"
    :initial-subsubcategory="props.filters?.skills || []"
    :initial-sort="props.filters?.sort"
    @update:category="activeCategory = $event"
    @update:subcategory="activeSubcategory = $event"
    @update:subsubcategory="activeSkills = $event"
    @update:sort="activeSort = $event"
  />

  <!-- Experts by Category -->
  <section class="app-container pt-4 pb-24">
    <div class="flex flex-col gap-8">
      <ExpertCategory
        v-for="(group, idx) in filteredExperts"
        :key="idx"
        :category="group.category"
        :experts="group.experts"
        :is-single-category="activeCategory !== 'All Expert'"
        @expert-click="handleExpertClick"
        @view-all="handleViewAll(group.category)"
      />
    </div>
  </section>

  <!-- Scroll to Top Button -->
  <Transition
    enter-active-class="transition ease-out duration-300"
    enter-from-class="opacity-0 translate-y-10"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition ease-in duration-300"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-10"
  >
    <button
      v-show="showScrollTop"
      @click="scrollToTop"
      class="fixed bottom-6 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full bg-bg-primary border border-border-bg text-text-primary shadow-modern-md transition-all duration-300 hover:shadow-modern-lg hover:-translate-y-1 hover:text-brand-blue"
      aria-label="Scroll to top"
    >
      <Icon icon="solar:alt-arrow-up-linear" class="h-6 w-6" />
    </button>
  </Transition>


</template>