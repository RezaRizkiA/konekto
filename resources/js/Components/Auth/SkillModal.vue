<script setup lang="ts">
import { Check, ChevronDown, X } from "lucide-vue-next";
import { ref, watch } from "vue";

interface Skill {
  id: number;
  name: string;
}
interface SubCategory {
  id: number;
  name: string;
  skills: Skill[];
}
interface Category {
  id: number;
  name: string;
  sub_categories: SubCategory[];
}

const props = defineProps<{
  show: boolean;
  categories: Category[];
  initialSelected: number[];
}>();

const emit = defineEmits<{
  (event: "close"): void;
  (event: "save", skillIds: number[]): void;
}>();

const localSelected = ref<number[]>([]);
const expandedCategory = ref<string | null>(null);
const expandedSubCategory = ref<string | null>(null);

watch(
  () => props.show,
  (isOpen) => {
    if (isOpen) {
      localSelected.value = [...props.initialSelected];
      expandedCategory.value = null;
      expandedSubCategory.value = null;
    }
  },
);

const toggleSkill = (skillId: number): void => {
  const index = localSelected.value.indexOf(skillId);
  if (index > -1) {
    localSelected.value.splice(index, 1);
  } else {
    if (localSelected.value.length < 10) {
      localSelected.value.push(skillId);
    }
  }
};

const isSelected = (skillId: number): boolean =>
  localSelected.value.includes(skillId);

const handleSave = (): void => {
  emit("save", localSelected.value);
};
</script>

<template>
  <div
    v-if="show"
    class="fixed inset-0 z-100 flex items-center justify-center bg-on-surface/45 p-4 backdrop-blur-sm">
    <div
      class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg">
      <div
        class="flex items-start justify-between gap-4 border-b border-outline-variant p-5 sm:p-6">
        <div>
          <h2 class="text-xl font-bold tracking-tight text-on-surface">
            Select your expertise
          </h2>
          <p class="mt-1 text-sm text-on-surface-variant">
            Choose up to 10 skills · {{ localSelected.length }} selected
          </p>
        </div>
        <button
          type="button"
          aria-label="Close skill picker"
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface"
          @click="emit('close')">
          <X class="h-5 w-5" />
        </button>
      </div>

      <div class="flex-1 space-y-3 overflow-y-auto p-5 sm:p-6">
        <div
          v-if="categories.length === 0"
          class="rounded-xl border border-dashed border-outline-variant py-10 text-center">
          <p class="text-sm font-semibold text-on-surface-variant">
            No categories available.
          </p>
        </div>

        <div
          v-for="category in categories"
          :key="category.id"
          class="overflow-hidden rounded-xl border border-outline-variant">
          <button
            type="button"
            class="flex w-full items-center justify-between gap-4 bg-surface-container-lowest p-4 text-left transition-colors hover:bg-surface-container-low"
            @click="
              expandedCategory = expandedCategory === category.name ? null : category.name
            ">
            <span class="text-sm font-semibold text-on-surface">{{
              category.name
            }}</span>
            <ChevronDown
              class="h-4 w-4 text-on-surface-variant transition-transform"
              :class="
                expandedCategory === category.name
                  ? 'rotate-180'
                  : ''
              " />
          </button>

          <div
            v-show="expandedCategory === category.name"
            class="space-y-3 border-t border-outline-variant bg-surface-container-low p-4">
            <div
              v-for="subCategory in category.sub_categories"
              :key="subCategory.id"
              class="rounded-lg bg-surface-container-lowest">
              <button
                type="button"
                class="flex w-full items-center justify-between gap-3 p-3 text-left"
                @click="
                  expandedSubCategory =
                    expandedSubCategory === subCategory.name ? null : subCategory.name
                ">
                <span class="text-sm font-semibold">{{ subCategory.name }}</span>
                <ChevronDown
                  class="h-4 w-4 text-on-surface-variant transition-transform"
                  :class="{
                    'rotate-180':
                      expandedSubCategory === subCategory.name,
                  }" />
              </button>

              <div
                v-show="expandedSubCategory === subCategory.name"
                class="flex flex-wrap gap-2 border-t border-outline-variant p-3">
                <button
                  v-for="skill in subCategory.skills"
                  :key="skill.id"
                  type="button"
                  class="rounded-full border px-3 py-2 text-xs font-semibold transition-colors"
                  @click="toggleSkill(skill.id)"
                  :class="
                    isSelected(skill.id)
                      ? 'border-primary bg-primary text-on-primary'
                      : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:border-tertiary'
                  ">
                  {{ skill.name }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div
        class="flex flex-col-reverse gap-3 border-t border-outline-variant p-5 sm:flex-row sm:justify-end sm:p-6">
        <button
          type="button"
          class="h-12 rounded-lg border border-outline-variant px-6 text-sm font-semibold transition-colors hover:bg-surface-container-low"
          @click="emit('close')">
          Cancel
        </button>
        <button
          type="button"
          class="flex h-12 items-center justify-center gap-2 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
          @click="handleSave">
          <Check class="h-5 w-5" />
          Save Selection
        </button>
      </div>
    </div>
  </div>
</template>
