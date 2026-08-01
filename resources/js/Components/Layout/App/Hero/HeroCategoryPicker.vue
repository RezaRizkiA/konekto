<script setup lang="ts">
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption } from "@/types";

const props = defineProps<{
  categories: CategoryFilterOption[];
  selectedCategory: string;
  selectedSubcategory: string | null;
  selectedSkills: string[];
  isOpen: boolean;
}>();

const emit = defineEmits<{
  "update:selectedCategory": [value: string];
  "update:selectedSubcategory": [value: string | null];
  "update:selectedSkills": [value: string[]];
  toggle: [];
  clear: [];
}>();

const categoryDisplayLabel = computed(() => {
  if (props.selectedSkills.length > 0) {
    const allSkills = props.categories
      .flatMap(c => c.subcategories || [])
      .flatMap(s => s.skills || []);
    const firstSelectedSkill = allSkills.find(
      s => s.slug === props.selectedSkills[0],
    );
    if (firstSelectedSkill) {
      return props.selectedSkills.length > 1
        ? `${firstSelectedSkill.label} +${props.selectedSkills.length - 1}`
        : firstSelectedSkill.label;
    }
  }

  if (props.selectedSubcategory) {
    const allSubs = props.categories.flatMap(c => c.subcategories || []);
    const currentSub = allSubs.find(
      s => s.slug === props.selectedSubcategory,
    );
    if (currentSub) return currentSub.label;
  }

  if (props.selectedCategory && props.selectedCategory !== "all") {
    const currentCat = props.categories.find(
      c => c.slug === props.selectedCategory,
    );
    if (currentCat) return currentCat.label;
  }

  return "All Categories";
});

const handleCategorySelect = (slug: string): void => {
  emit("update:selectedCategory", slug);
  emit("update:selectedSubcategory", null);
  emit("update:selectedSkills", []);
};

const handleSubcategorySelect = (slug: string): void => {
  emit("update:selectedSubcategory", slug);
  emit("update:selectedSkills", []);
};

const handleSkillToggle = (slug: string): void => {
  const updated = props.selectedSkills.includes(slug)
    ? props.selectedSkills.filter(s => s !== slug)
    : [...props.selectedSkills, slug];
  emit("update:selectedSkills", updated);
};

const hasSelectedCategory = computed(
  () =>
    (Boolean(props.selectedCategory) && props.selectedCategory !== "all") ||
    (Boolean(props.selectedSubcategory) && props.selectedSubcategory !== "") ||
    props.selectedSkills.length > 0,
);

const handleClear = (e: Event): void => {
  e.stopPropagation();
  emit("update:selectedCategory", "all");
  emit("update:selectedSubcategory", null);
  emit("update:selectedSkills", []);
  emit("clear");
};

const toggle = (): void => {
  emit("toggle");
};

const currentActiveCategory = computed(() =>
  props.categories.find(c => c.slug === props.selectedCategory),
);
</script>

<template>
  <button
    type="button"
    @click="emit('toggle')"
    :class="isOpen ? 'bg-surface-soft' : ''"
    class="w-full md:w-56 md:h-full flex items-center justify-between gap-2 px-4 md:px-lg py-2 md:py-0 cursor-pointer hover:bg-surface-soft transition-colors duration-200 group">
    <div class="flex items-center gap-sm min-w-0">
      <Icon
        icon="lucide:layout-grid"
        class="text-xl shrink-0 transition-colors duration-200"
        :class="
          hasSelectedCategory || isOpen
            ? 'text-ink-active font-medium'
            : 'text-muted'
        " />
      <span
        class="text-sm md:text-base font-body-md truncate transition-colors duration-200"
        :class="
          hasSelectedCategory || isOpen
            ? 'text-ink-active font-medium'
            : 'text-muted/80'
        ">
        {{ categoryDisplayLabel }}
      </span>
    </div>
    <div class="flex items-center shrink-0 ml-2">
      <button
        v-if="hasSelectedCategory"
        type="button"
        @click.stop="handleClear"
        class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 shrink-0"
        title="Clear category">
        <Icon icon="lucide:x" class="text-muted text-sm" />
      </button>
      <Icon v-else icon="lucide:chevron-down" class="text-muted text-sm" />
    </div>
  </button>

  <div
    v-if="isOpen"
    class="absolute top-full left-0 right-0 mt-3 bg-canvas rounded-lg border-2 border-hairline z-50 p-6 w-full cursor-default shadow-modern-md"
    @click.stop>
      <div class="flex flex-wrap gap-2 mb-6">
        <template v-for="cat in props.categories" :key="cat.slug">
          <button
            v-if="cat.slug !== 'all'"
            type="button"
            @click="handleCategorySelect(cat.slug)"
            :class="
              selectedCategory === cat.slug
                ? 'bg-ink-active text-canvas'
                : 'bg-surface-soft text-ink hover:bg-surface-strong'
            "
            class="px-4 py-2 rounded-full text-sm font-medium transition-colors">
            {{ cat.label }}
          </button>
        </template>
      </div>

      <div class="h-px bg-hairline mb-6"></div>

      <div class="flex flex-col md:flex-row gap-6">
        <!-- Subcategory Column -->
        <div class="flex-1">
          <div
            v-if="selectedCategory === 'all'"
            class="text-sm text-muted italic">
            — Select a Main Category above to view subcategories.
          </div>
          <div v-else class="max-h-55 overflow-y-auto pr-2 space-y-1">
            <button
              v-for="sub in currentActiveCategory?.subcategories || []"
              :key="sub.slug"
              type="button"
              @click="handleSubcategorySelect(sub.slug)"
              :class="
                selectedSubcategory === sub.slug ? 'bg-surface-soft' : ''
              "
              class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-surface-soft transition-colors text-left text-sm font-medium">
              <div class="flex items-center gap-2">
                <div
                  :class="
                    selectedSubcategory === sub.slug
                      ? 'border-ink-active bg-ink-active'
                      : 'border-muted/40 bg-canvas'
                  "
                  class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0">
                  <div
                    v-if="selectedSubcategory === sub.slug"
                    class="w-2 h-2 rounded-full bg-canvas"></div>
                </div>
                {{ sub.label }}
              </div>
              <Icon
                v-if="selectedSubcategory === sub.slug"
                icon="lucide:chevron-right"
                class="text-muted" />
            </button>
          </div>
        </div>

        <!-- Skills Column -->
        <div class="flex-1 pl-0 md:pl-6 border-l-0 md:border-l border-hairline">
          <div
            v-if="!selectedSubcategory"
            class="text-sm text-muted italic">
            Select a Subcategory on the left to view specific skills (Optional).
          </div>
          <div v-else class="max-h-55 overflow-y-auto pr-2 space-y-1">
            <button
              v-for="skill in currentActiveCategory?.subcategories?.find(
                s => s.slug === selectedSubcategory,
              )?.skills || []"
              :key="skill.slug"
              type="button"
              @click="handleSkillToggle(skill.slug)"
              class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-surface-soft transition-colors text-left text-sm font-medium">
              <div class="flex items-center gap-2">
                <input
                  type="checkbox"
                  :checked="selectedSkills.includes(skill.slug)"
                  class="rounded text-ink-active" />
                {{ skill.label }}
              </div>
            </button>
          </div>
        </div>
      </div>
    </div>
</template>
