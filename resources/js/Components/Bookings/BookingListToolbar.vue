<script setup lang="ts">
import { ref, watch } from "vue";
import { Search } from "lucide-vue-next";
import type { BookingIndexFilters, BookingStatusTab } from "@/types";

interface Props {
  filters: BookingIndexFilters;
  statusTabs: BookingStatusTab[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
  search: [value: string];
  "update-status": [value: string];
}>();

const search = ref<string>(props.filters.search);

watch(
  () => props.filters.search,
  value => {
    search.value = value;
  },
);

const submitSearch = (): void => {
  emit("search", search.value.trim());
};
</script>

<template>
  <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
    <form
      class="relative min-w-0 flex-1"
      @submit.prevent="submitSearch">
      <Search class="pointer-events-none absolute left-5 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
      <input
        v-model="search"
        type="search"
        class="h-14 w-full rounded-lg border-0 bg-surface-container-low px-12 text-base font-semibold text-on-surface placeholder:text-on-surface-variant focus:ring-2 focus:ring-primary"
        placeholder="Search consultations..."
        @blur="submitSearch" />
    </form>

    <div class="flex gap-2 overflow-x-auto pb-1 xl:pb-0">
      <button
        v-for="tab in props.statusTabs"
        :key="tab.value"
        type="button"
        :class="[
          'min-h-12 shrink-0 rounded-lg px-5 py-3 text-sm font-black transition-colors',
          props.filters.status === tab.value
            ? 'bg-primary text-on-primary'
            : 'bg-surface-container text-on-surface hover:bg-surface-container-high',
        ]"
        @click="emit('update-status', tab.value)">
        {{ tab.label }}
      </button>
    </div>
  </div>
</template>
