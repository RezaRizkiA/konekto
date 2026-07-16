<script setup lang="ts">
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import type {
  CategoryFilterOption,
  SkillFilterOption,
  SubcategoryFilterOption,
} from "@/types";

interface PriceOption {
  value: string;
  label: string;
}

const props = defineProps<{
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
  "select-category": [category: string];
  "select-subcategory": [subcategory: string];
  "toggle-skill": [skill: string];
  "toggle-min-rating": [];
  "select-price": [price: string];
  "toggle-available-today": [];
}>();

const activeCategoryOption = computed<CategoryFilterOption | undefined>(() => {
  return props.categories.find((category) => category.slug === props.activeCategorySlug);
});

const activeSubcategories = computed<SubcategoryFilterOption[]>(() => {
  return activeCategoryOption.value?.subcategories ?? [];
});

const activeSubcategoryOption = computed<SubcategoryFilterOption | undefined>(() => {
  return activeSubcategories.value.find(
    (subcategory) => subcategory.slug === props.activeSubcategorySlug,
  );
});

const availableSkills = computed<SkillFilterOption[]>(() => {
  if (activeSubcategoryOption.value !== undefined) {
    return activeSubcategoryOption.value.skills;
  }

  return activeSubcategories.value.flatMap((subcategory) => subcategory.skills);
});

const selectedSkillSet = computed<Set<string>>(() => new Set(props.activeSkillSlugs));
</script>

<template>
  <div class="space-y-8">
    <section class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Jenis Layanan
      </h2>

      <div class="flex flex-col gap-3">
        <label
          v-for="category in props.categories"
          :key="category.slug"
          class="group flex cursor-pointer items-center gap-3 text-sm font-medium text-on-surface-variant transition-colors hover:text-primary">
          <input
            type="checkbox"
            class="h-5 w-5 rounded border-outline text-primary focus:ring-primary"
            :checked="props.activeCategorySlug === category.slug || (category.slug === 'all' && props.activeCategorySlug === 'all')"
            @change="emit('select-category', category.slug)" />
          <span>{{ category.label }}</span>
        </label>
      </div>
    </section>

    <section
      v-if="activeSubcategories.length > 0"
      class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Bidang Layanan
      </h2>

      <div class="flex flex-col gap-3">
        <label
          v-for="subcategory in activeSubcategories"
          :key="subcategory.slug"
          class="group flex cursor-pointer items-center gap-3 text-sm font-medium text-on-surface-variant transition-colors hover:text-primary">
          <input
            type="checkbox"
            class="h-5 w-5 rounded border-outline text-primary focus:ring-primary"
            :checked="props.activeSubcategorySlug === subcategory.slug"
            @change="emit('select-subcategory', subcategory.slug)" />
          <span>{{ subcategory.label }}</span>
        </label>
      </div>
    </section>

    <section
      v-if="availableSkills.length > 0"
      class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Topik Konsultasi
      </h2>

      <div class="flex flex-col gap-3">
        <label
          v-for="skill in availableSkills"
          :key="skill.slug"
          class="group flex cursor-pointer items-center gap-3 text-sm font-medium text-on-surface-variant transition-colors hover:text-primary">
          <input
            type="checkbox"
            class="h-5 w-5 rounded border-outline text-primary focus:ring-primary"
            :checked="selectedSkillSet.has(skill.slug)"
            @change="emit('toggle-skill', skill.slug)" />
          <span>{{ skill.label }}</span>
        </label>
      </div>
    </section>

    <section class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Rating Minimal
      </h2>
      <button
        type="button"
        class="flex items-center gap-3 text-sm text-on-surface-variant transition-colors hover:text-primary"
        @click="emit('toggle-min-rating')">
        <span
          class="flex h-5 w-5 shrink-0 items-center justify-center rounded border transition-colors"
          :class="
            props.activeMinRating !== null
              ? 'border-primary bg-primary text-on-primary'
              : 'border-outline bg-surface-container-lowest text-transparent'
          ">
          <Icon icon="lucide:check" class="h-3.5 w-3.5" />
        </span>
        <span class="flex text-brand-orange">
          <Icon
            v-for="index in 5"
            :key="index"
            icon="lucide:star"
            class="h-5 w-5 fill-current" />
        </span>
        4.0 ke atas
      </button>
    </section>

    <section class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Rentang Harga
      </h2>
      <div class="flex flex-wrap gap-2">
        <button
          v-for="option in props.priceOptions"
          :key="option.value"
          type="button"
          class="rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors"
          :class="
            props.activePrice === option.value
              ? 'border-primary bg-primary text-on-primary'
              : 'border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary hover:text-primary'
          "
          @click="emit('select-price', option.value)">
          {{ option.label }}
        </button>
      </div>
    </section>

    <section class="space-y-4">
      <h2 class="text-sm font-black uppercase tracking-wider text-primary">
        Ketersediaan
      </h2>
      <button
        type="button"
        class="flex items-center gap-3 text-left text-sm text-on-surface-variant transition-colors hover:text-primary"
        @click="emit('toggle-available-today')">
        <span
          class="relative inline-flex h-6 w-11 rounded-full transition-colors"
          :class="props.isAvailableTodayActive ? 'bg-primary' : 'bg-outline-variant'">
          <span
            class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
            :class="props.isAvailableTodayActive ? 'translate-x-5' : 'translate-x-0.5'"></span>
        </span>
        Tersedia Hari Ini
      </button>
    </section>
  </div>
</template>
