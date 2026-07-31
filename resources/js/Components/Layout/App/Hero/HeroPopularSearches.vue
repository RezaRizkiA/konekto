<script setup lang="ts">
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption } from "@/types";

const props = defineProps<{
  categories: CategoryFilterOption[];
  show: boolean;
}>();

const emit = defineEmits<{
  select: [tag: string];
}>();

const popularSearchTags = computed<string[]>(() => {
  const tags = new Set<string>();

  if (props.categories && props.categories.length > 0) {
    props.categories.forEach(cat => {
      if (cat.label) tags.add(cat.label);
    });
  }

  props.categories?.forEach(cat => {
    cat.subcategories?.slice(0, 2).forEach(sub => {
      sub.skills?.slice(0, 3).forEach(skill => {
        if (skill.label) tags.add(skill.label);
      });
    });
  });

  return Array.from(tags).slice(0, 8);
});
</script>

<template>
  <div
    v-if="show"
    class="absolute top-[calc(100%+12px)] left-0 right-0 bg-canvas rounded-lg border-2 border-hairline z-50 p-4 w-full shadow-modern-md"
    @click.stop>
    <div class="mb-3">
      <span class="text-xs font-bold text-muted uppercase">Popular Searches</span>
    </div>
    <div class="flex flex-wrap gap-2">
      <button
        v-for="tag in popularSearchTags"
        :key="tag"
        type="button"
        @click="emit('select', tag)"
        class="inline-flex items-center gap-1.5 px-4 py-2 bg-surface-soft hover:bg-surface-strong rounded-full text-sm font-medium text-ink transition-colors duration-200">
        <Icon icon="lucide:trending-up" class="text-xs text-muted" />
        {{ tag }}
      </button>
    </div>
  </div>
</template>
