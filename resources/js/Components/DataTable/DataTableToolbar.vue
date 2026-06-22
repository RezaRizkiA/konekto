<script setup lang="ts">
import { ref, watch } from "vue";
import { ArrowUpDown, Search, SlidersHorizontal } from "lucide-vue-next";

const props = withDefaults(defineProps<{
  search: string;
  searchPlaceholder?: string;
  filterLabel?: string;
  sortLabel?: string;
  filterCount?: number;
  layout?: "responsive" | "stacked";
}>(), {
  searchPlaceholder: "Search...",
  filterLabel: "Filter",
  sortLabel: "Sort",
  filterCount: 0,
  layout: "responsive",
});

const emit = defineEmits<{
  search: [value: string];
  "open-filters": [];
  "open-sort": [];
}>();

const localSearch = ref<string>(props.search);

watch(
  () => props.search,
  (value) => {
    localSearch.value = value;
  },
);

const submitSearch = (): void => {
  emit("search", localSearch.value.trim());
};
</script>

<template>
  <div
    :class="[
      'grid gap-3',
      props.layout === 'responsive'
        ? 'md:grid-cols-[minmax(18rem,1fr)_auto] md:items-center md:gap-4'
        : '',
    ]">
    <form
      class="relative min-w-0"
      @submit.prevent="submitSearch">
      <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant md:left-5 md:h-5 md:w-5" />
      <input
        v-model="localSearch"
        type="search"
        class="h-12 w-full rounded-lg border border-outline bg-surface-container-low pl-11 pr-4 text-sm font-normal text-on-surface placeholder:text-on-surface-variant focus:ring-2 focus:ring-primary md:h-13 md:pl-12 transition-all duration-200"
        :placeholder="props.searchPlaceholder"
        @blur="submitSearch" />
    </form>

    <div
      :class="[
        'grid min-w-0 grid-cols-2 gap-2',
        props.layout === 'responsive' ? 'md:flex md:justify-end' : '',
      ]">
      <button
        type="button"
        class="inline-flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-medium text-primary transition-colors hover:bg-surface-container-low"
        @click="emit('open-filters')">
        <SlidersHorizontal class="h-4 w-4 shrink-0" />
        <span class="min-w-0 truncate">{{ props.filterLabel }}</span>
        <span
          v-if="props.filterCount > 0"
          class="inline-flex min-h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 text-xs font-medium text-on-primary">
          {{ props.filterCount }}
        </span>
      </button>

      <button
        type="button"
        class="inline-flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-medium text-primary transition-colors hover:bg-surface-container-low"
        @click="emit('open-sort')">
        <ArrowUpDown class="h-4 w-4 shrink-0" />
        <span class="min-w-0 truncate">{{ props.sortLabel }}</span>
      </button>
    </div>
  </div>
</template>
