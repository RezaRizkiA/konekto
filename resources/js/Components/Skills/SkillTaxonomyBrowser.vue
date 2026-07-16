<script setup lang="ts">
import { computed, ref, watch } from "vue";
import {
  Check,
  ChevronRight,
  GripVertical,
  Layers3,
  Search,
  Sparkles,
} from "lucide-vue-next";
import type {
  SkillTaxonomyCategory,
  SkillTaxonomySkill,
  SkillTaxonomySubCategory,
} from "@/Components/Skills/skillTaxonomy";

const props = withDefaults(
  defineProps<{
    categories: SkillTaxonomyCategory[];
    selectedSkillIds?: number[];
    mode?: "select" | "manage";
    maxSelected?: number;
    showInactive?: boolean;
    disabledSkillIds?: number[];
    disabledSkillReason?: string;
  }>(),
  {
    selectedSkillIds: () => [],
    mode: "select",
    maxSelected: 10,
    showInactive: false,
    disabledSkillIds: () => [],
    disabledSkillReason: "Skill ini tidak dapat dipilih.",
  },
);

const emit = defineEmits<{
  (event: "toggle-skill", skillId: number): void;
  (event: "select-category", category: SkillTaxonomyCategory): void;
  (event: "select-sub-category", subCategory: SkillTaxonomySubCategory): void;
  (event: "reorder-categories", categoryIds: number[]): void;
  (event: "reorder-subcategories", payload: { categoryId: number; subCategoryIds: number[] }): void;
}>();

const searchQuery = ref("");
const selectedCategoryId = ref<number | null>(props.categories[0]?.id ?? null);
const selectedSubCategoryId = ref<number | null>(
  props.categories[0]?.subCategories[0]?.id ?? null,
);

const selectedSkillSet = computed<Set<number>>(
  () => new Set(props.selectedSkillIds),
);
const disabledSkillSet = computed<Set<number>>(
  () => new Set(props.disabledSkillIds),
);

const selectedCount = computed<number>(() => props.selectedSkillIds.length);
const isAtLimit = computed<boolean>(() => selectedCount.value >= props.maxSelected);
const normalizedSearch = computed<string>(() =>
  searchQuery.value.trim().toLowerCase(),
);

const isVisibleActive = (
  item: { isActive?: boolean },
): boolean => props.showInactive || item.isActive !== false;

const activeCategories = computed<SkillTaxonomyCategory[]>(() =>
  props.categories
    .filter(isVisibleActive)
    .map((category) => ({
      ...category,
      subCategories: category.subCategories
        .filter(isVisibleActive)
        .map((subCategory) => ({
          ...subCategory,
          skills: subCategory.skills.filter(isVisibleActive),
        }))
        .filter(
          (subCategory) =>
            props.mode === "manage" ||
            subCategory.skills.length > 0 ||
            props.showInactive,
        ),
    }))
    .filter(
      (category) =>
        props.mode === "manage" ||
        category.subCategories.some(
          (subCategory) => subCategory.skills.length > 0,
        ) ||
        props.showInactive,
    ),
);

const categoryMatches = (category: SkillTaxonomyCategory, query: string): boolean =>
  category.name.toLowerCase().includes(query) ||
  category.subCategories.some(
    (subCategory) =>
      subCategory.name.toLowerCase().includes(query) ||
      subCategory.skills.some((skill) =>
        skill.name.toLowerCase().includes(query),
      ),
  );

const filteredCategories = computed<SkillTaxonomyCategory[]>(() => {
  if (!normalizedSearch.value) return activeCategories.value;

  return activeCategories.value.filter((category) =>
    categoryMatches(category, normalizedSearch.value),
  );
});

const selectedCategory = computed<SkillTaxonomyCategory | null>(() => {
  const categories = filteredCategories.value;

  return (
    categories.find((category) => category.id === selectedCategoryId.value) ??
    categories[0] ??
    null
  );
});

const filteredSubCategories = computed<SkillTaxonomySubCategory[]>(() => {
  const category = selectedCategory.value;
  const query = normalizedSearch.value;

  if (!category) return [];
  if (!query) return category.subCategories;

  return category.subCategories
    .map((subCategory) => {
      const subCategoryNameMatches = subCategory.name.toLowerCase().includes(query);
      const skills = subCategoryNameMatches
        ? subCategory.skills
        : subCategory.skills.filter((skill) =>
            skill.name.toLowerCase().includes(query),
          );

      return {
        ...subCategory,
        skills,
      };
    })
    .filter(
      (subCategory) =>
        subCategory.name.toLowerCase().includes(query) ||
        subCategory.skills.length > 0,
    );
});

const selectedSubCategory = computed<SkillTaxonomySubCategory | null>(() => {
  const subCategories = filteredSubCategories.value;

  return (
    subCategories.find(
      (subCategory) => subCategory.id === selectedSubCategoryId.value,
    ) ??
    subCategories[0] ??
    null
  );
});

const selectCategory = (category: SkillTaxonomyCategory): void => {
  selectedCategoryId.value = category.id;
  selectedSubCategoryId.value = category.subCategories[0]?.id ?? null;
  emit("select-category", category);
};

const selectSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  selectedSubCategoryId.value = subCategory.id;
  emit("select-sub-category", subCategory);
};

const isDraggable = computed(() => props.mode === "manage" && !searchQuery.value);

const draggedCategoryIndex = ref<number | null>(null);
const draggedSubCategoryIndex = ref<number | null>(null);
const categoryDragOverIndex = ref<number | null>(null);
const subCategoryDragOverIndex = ref<number | null>(null);

const onCategoryDragStart = (event: DragEvent, index: number) => {
  if (!isDraggable.value) return;
  draggedCategoryIndex.value = index;
  if (event.dataTransfer) {
    event.dataTransfer.effectAllowed = "move";
  }
};

const onCategoryDragOver = (event: DragEvent, index: number) => {
  if (!isDraggable.value || draggedCategoryIndex.value === null) return;
  categoryDragOverIndex.value = index;
};

const onCategoryDragLeave = () => {
  categoryDragOverIndex.value = null;
};

const onCategoryDrop = (event: DragEvent, targetIndex: number) => {
  if (!isDraggable.value || draggedCategoryIndex.value === null) return;
  
  const fromIndex = draggedCategoryIndex.value;
  categoryDragOverIndex.value = null;
  draggedCategoryIndex.value = null;
  
  if (fromIndex === targetIndex) return;
  
  const reordered = [...filteredCategories.value];
  const [removed] = reordered.splice(fromIndex, 1);
  reordered.splice(targetIndex, 0, removed);
  
  emit("reorder-categories", reordered.map(c => c.id));
};

const onSubCategoryDragStart = (event: DragEvent, index: number) => {
  if (!isDraggable.value) return;
  draggedSubCategoryIndex.value = index;
  if (event.dataTransfer) {
    event.dataTransfer.effectAllowed = "move";
  }
};

const onSubCategoryDragOver = (event: DragEvent, index: number) => {
  if (!isDraggable.value || draggedSubCategoryIndex.value === null) return;
  subCategoryDragOverIndex.value = index;
};

const onSubCategoryDragLeave = () => {
  subCategoryDragOverIndex.value = null;
};

const onSubCategoryDrop = (event: DragEvent, targetIndex: number) => {
  if (!isDraggable.value || draggedSubCategoryIndex.value === null) return;
  
  const fromIndex = draggedSubCategoryIndex.value;
  subCategoryDragOverIndex.value = null;
  draggedSubCategoryIndex.value = null;
  
  if (fromIndex === targetIndex) return;
  
  const cat = selectedCategory.value;
  if (!cat) return;
  
  const reordered = [...filteredSubCategories.value];
  const [removed] = reordered.splice(fromIndex, 1);
  reordered.splice(targetIndex, 0, removed);
  
  emit("reorder-subcategories", {
    categoryId: cat.id,
    subCategoryIds: reordered.map(s => s.id),
  });
};

const isSkillDisabled = (skill: SkillTaxonomySkill): boolean =>
  props.mode === "select" &&
  !selectedSkillSet.value.has(skill.id) &&
  disabledSkillSet.value.has(skill.id);

const canSelectSkill = (skill: SkillTaxonomySkill): boolean =>
  props.mode !== "select" ||
  selectedSkillSet.value.has(skill.id) ||
  (!isAtLimit.value && !isSkillDisabled(skill));

const toggleSkill = (skill: SkillTaxonomySkill): void => {
  if (!canSelectSkill(skill)) return;

  emit("toggle-skill", skill.id);
};

const categorySkillCount = (category: SkillTaxonomyCategory): number =>
  category.skillsCount ??
  category.subCategories.reduce(
    (total, subCategory) => total + subCategory.skills.length,
    0,
  );

watch(
  () => filteredCategories.value,
  (categories) => {
    if (categories.length === 0) {
      selectedCategoryId.value = null;
      selectedSubCategoryId.value = null;
      return;
    }

    const category =
      categories.find((item) => item.id === selectedCategoryId.value) ??
      categories[0];

    selectedCategoryId.value = category.id;

    if (
      !category.subCategories.some(
        (subCategory) => subCategory.id === selectedSubCategoryId.value,
      )
    ) {
      selectedSubCategoryId.value = category.subCategories[0]?.id ?? null;
    }
  },
  { immediate: true },
);
</script>

<template>
  <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <div class="border-b border-outline-variant p-4">
      <div class="relative">
        <Search
          class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
        <input
          v-model="searchQuery"
          type="search"
          class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-4 pl-10 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
          placeholder="Cari kategori, subkategori, atau skill" />
      </div>
      <p v-if="props.mode === 'manage'" class="mt-2 text-xs text-on-surface-variant flex items-center gap-1.5 select-none">
        <Sparkles class="h-3.5 w-3.5 text-primary shrink-0" />
        <span v-if="!searchQuery">Drag & drop item untuk mengubah urutan tampil secara instan.</span>
        <span v-else class="text-warning-600 font-medium">Pencarian aktif. Harap bersihkan kata kunci untuk mengaktifkan drag & drop.</span>
      </p>
    </div>

    <div
      v-if="filteredCategories.length === 0"
      class="flex min-h-72 flex-col items-center justify-center px-6 py-12 text-center">
      <Search class="h-8 w-8 text-on-surface-variant" />
      <p class="mt-3 text-sm font-semibold text-on-surface">
        Tidak ada taxonomy yang cocok
      </p>
      <p class="mt-1 max-w-sm text-xs leading-5 text-on-surface-variant">
        Coba gunakan kata kunci lain atau periksa status kategori dan skill.
      </p>
    </div>

    <div
      v-else
      class="grid min-h-112 grid-cols-1 lg:grid-cols-[16rem_minmax(0,1fr)]">
      <aside
        class="border-b border-outline-variant bg-surface-container-low p-3 lg:border-b-0 lg:border-r">
        <div
          class="flex gap-2 overflow-x-auto pb-1 lg:block lg:space-y-2 lg:overflow-visible lg:pb-0">
          <button
            v-for="(category, index) in filteredCategories"
            :key="category.id"
            type="button"
            :draggable="isDraggable"
            @dragstart="onCategoryDragStart($event, index)"
            @dragover.prevent="onCategoryDragOver($event, index)"
            @dragleave="onCategoryDragLeave"
            @drop="onCategoryDrop($event, index)"
            class="flex min-w-56 items-center justify-between gap-3 rounded-lg border p-3 text-left transition-all lg:min-w-0 lg:w-full"
            :class="[
              category.id === selectedCategory?.id
                ? 'border-primary bg-primary text-on-primary shadow-modern-sm'
                : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:border-primary hover:bg-surface-container',
              draggedCategoryIndex === index ? 'opacity-40 scale-[0.98]' : '',
              categoryDragOverIndex === index && draggedCategoryIndex !== index ? 'border-dashed border-2 border-primary scale-[1.02] bg-primary/5' : ''
            ]"
            @click="selectCategory(category)">
            <span class="min-w-0">
              <span class="block truncate text-sm font-semibold flex items-center gap-2">
                <GripVertical
                  v-if="isDraggable"
                  class="h-3.5 w-3.5 text-on-surface-variant cursor-grab active:cursor-grabbing shrink-0"
                  :class="{ 'text-white/70': category.id === selectedCategory?.id }" />
                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded px-1 text-[10px] font-mono shrink-0"
                  :class="category.id === selectedCategory?.id ? 'bg-white/20 text-white' : 'bg-surface-container-high text-on-surface-variant'">
                  #{{ index + 1 }}
                </span>
                <span class="truncate">{{ category.name }}</span>
              </span>
              <span
                class="mt-1 flex items-center gap-2 text-xs"
                :class="
                  category.id === selectedCategory?.id
                    ? 'text-on-primary/75'
                    : 'text-on-surface-variant'
                ">
                <span>{{ categorySkillCount(category) }} skill</span>
                <span
                  v-if="showInactive && category.isActive === false"
                  class="rounded-full bg-surface-container px-2 py-0.5 text-[11px] font-semibold text-on-surface-variant">
                  Inactive
                </span>
              </span>
            </span>
            <ChevronRight class="h-4 w-4 shrink-0 lg:block" />
          </button>
        </div>
      </aside>

      <section class="min-w-0 p-4">
        <div
          v-if="selectedCategory"
          class="mb-4 flex flex-col gap-3 border-b border-outline-variant pb-4 sm:flex-row sm:items-start sm:justify-between">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-lg font-bold text-on-surface">
                {{ selectedCategory.name }}
              </h2>
              <span
                v-if="showInactive && selectedCategory.isActive === false"
                class="rounded-full bg-outline-variant px-2 py-0.5 text-xs font-semibold text-on-surface-variant">
                Inactive
              </span>
            </div>
            <p
              v-if="selectedCategory.description"
              class="mt-1 max-w-2xl text-sm leading-6 text-on-surface-variant">
              {{ selectedCategory.description }}
            </p>
            <p class="mt-1 text-xs font-medium text-on-surface-variant">
              {{ selectedCategory.subCategories.length }} subkategori ·
              {{ categorySkillCount(selectedCategory) }} skill
            </p>
          </div>
          <slot name="category-actions" :category="selectedCategory" />
        </div>

        <div class="grid gap-4 xl:grid-cols-[15rem_minmax(0,1fr)]">
          <div class="min-w-0">
            <div
              v-if="filteredSubCategories.length === 0"
              class="rounded-lg border border-dashed border-outline-variant p-5 text-center text-sm text-on-surface-variant">
              Belum ada subkategori.
            </div>
            <div v-else class="flex gap-2 overflow-x-auto pb-1 xl:block xl:space-y-2 xl:overflow-visible xl:pb-0">
              <button
                v-for="(subCategory, index) in filteredSubCategories"
                :key="subCategory.id"
                type="button"
                :draggable="isDraggable"
                @dragstart="onSubCategoryDragStart($event, index)"
                @dragover.prevent="onSubCategoryDragOver($event, index)"
                @dragleave="onSubCategoryDragLeave"
                @drop="onSubCategoryDrop($event, index)"
                class="min-w-52 rounded-lg border p-3 text-left transition-all xl:min-w-0 xl:w-full"
                :class="[
                  subCategory.id === selectedSubCategory?.id
                    ? 'border-primary bg-primary/10 text-primary'
                    : 'border-outline-variant bg-surface-container-low text-on-surface hover:border-primary hover:bg-surface-container',
                  draggedSubCategoryIndex === index ? 'opacity-40 scale-[0.98]' : '',
                  subCategoryDragOverIndex === index && draggedSubCategoryIndex !== index ? 'border-dashed border-2 border-primary scale-[1.02] bg-primary/5' : ''
                ]"
                @click="selectSubCategory(subCategory)">
                <span class="block truncate text-sm font-semibold flex items-center gap-2">
                  <GripVertical
                    v-if="isDraggable"
                    class="h-3.5 w-3.5 text-on-surface-variant cursor-grab active:cursor-grabbing shrink-0"
                    :class="{ 'text-primary/70': subCategory.id === selectedSubCategory?.id }" />
                  <span class="inline-flex h-5 min-w-5 items-center justify-center rounded px-1 text-[10px] font-mono shrink-0"
                    :class="subCategory.id === selectedSubCategory?.id ? 'bg-primary/20 text-primary' : 'bg-surface-container-high text-on-surface-variant'">
                    #{{ index + 1 }}
                  </span>
                  <span class="truncate">{{ subCategory.name }}</span>
                </span>
                <span class="mt-1 flex items-center gap-2 text-xs text-on-surface-variant">
                  <span>{{ subCategory.skills.length }} skill</span>
                  <span
                    v-if="showInactive && subCategory.isActive === false"
                    class="rounded-full bg-outline-variant px-2 py-0.5 text-[11px] font-semibold">
                    Inactive
                  </span>
                </span>
              </button>
            </div>
          </div>

          <div class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-low">
            <div
              v-if="!selectedSubCategory"
              class="flex min-h-64 flex-col items-center justify-center p-6 text-center">
              <Layers3 class="h-8 w-8 text-on-surface-variant" />
              <p class="mt-3 text-sm font-semibold text-on-surface">
                Pilih subkategori
              </p>
            </div>

            <div v-else>
              <div
                class="flex flex-col gap-3 border-b border-outline-variant bg-surface-container-lowest p-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold text-on-surface">
                      {{ selectedSubCategory.name }}
                    </h3>
                    <span
                      v-if="showInactive && selectedSubCategory.isActive === false"
                      class="rounded-full bg-outline-variant px-2 py-0.5 text-xs font-semibold text-on-surface-variant">
                      Inactive
                    </span>
                  </div>
                  <p
                    v-if="selectedSubCategory.description"
                    class="mt-1 text-sm leading-6 text-on-surface-variant">
                    {{ selectedSubCategory.description }}
                  </p>
                </div>
                <slot
                  name="sub-category-actions"
                  :sub-category="selectedSubCategory" />
              </div>

              <div
                v-if="selectedSubCategory.skills.length === 0"
                class="flex min-h-48 flex-col items-center justify-center p-6 text-center">
                <Sparkles class="h-8 w-8 text-on-surface-variant" />
                <p class="mt-3 text-sm font-semibold text-on-surface">
                  Belum ada skill
                </p>
              </div>

              <div v-else class="divide-y divide-outline-variant">
                <div
                  v-for="skill in selectedSubCategory.skills"
                  :key="skill.id"
                  class="flex flex-col gap-3 bg-surface-container-lowest p-4 transition-colors sm:flex-row sm:items-center sm:justify-between"
                  :class="{
                    'opacity-60': mode === 'select' && !canSelectSkill(skill),
                  }">
                  <button
                    type="button"
                    class="flex min-w-0 flex-1 items-start gap-3 text-left"
                    :disabled="mode === 'select' && !canSelectSkill(skill)"
                    @click="toggleSkill(skill)">
                    <span
                      class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border"
                      :class="
                        selectedSkillSet.has(skill.id)
                          ? 'border-primary bg-primary text-on-primary'
                          : 'border-outline-variant bg-surface-container-low'
                      ">
                      <Check
                        v-if="selectedSkillSet.has(skill.id)"
                        class="h-3.5 w-3.5" />
                    </span>
                    <span class="min-w-0">
                      <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-on-surface">
                          {{ skill.name }}
                        </span>
                        <span
                          v-if="showInactive && skill.isActive === false"
                          class="rounded-full bg-outline-variant px-2 py-0.5 text-xs font-semibold text-on-surface-variant">
                          Inactive
                        </span>
                      </span>
                      <span
                        v-if="skill.description"
                        class="mt-1 block text-sm leading-6 text-on-surface-variant">
                        {{ skill.description }}
                      </span>
                      <span
                        v-if="mode === 'manage'"
                        class="mt-1 block text-xs text-on-surface-variant">
                        {{ skill.expertsCount ?? 0 }} expert ·
                        {{ skill.appointmentsCount ?? 0 }} konsultasi
                      </span>
                      <span
                        v-if="mode === 'select' && isSkillDisabled(skill)"
                        class="mt-1 block text-xs font-semibold text-error">
                        {{ disabledSkillReason }}
                      </span>
                      <span
                        v-else-if="mode === 'select' && !canSelectSkill(skill)"
                        class="mt-1 block text-xs font-semibold text-error">
                        Maksimal {{ maxSelected }} keahlian
                      </span>
                    </span>
                  </button>

                  <slot name="skill-actions" :skill="skill" />
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>
