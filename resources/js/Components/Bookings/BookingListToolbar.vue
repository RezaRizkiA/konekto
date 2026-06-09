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
  <div class="grid gap-3 md:gap-4 xl:grid-cols-[minmax(18rem,1fr)_auto] xl:items-center">
    <form
      class="relative min-w-0"
      @submit.prevent="submitSearch">
      <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant md:left-5 md:h-5 md:w-5" />
      <input
        v-model="search"
        type="search"
        class="h-12 w-full rounded-lg border-0 bg-surface-container-low pl-11 pr-4 text-sm font-medium text-on-surface placeholder:text-on-surface-variant focus:ring-2 focus:ring-primary md:h-14 md:pl-12 md:text-base"
        placeholder="Search consultations..."
        @blur="submitSearch" />
    </form>

    <div class="-mx-4 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0 xl:max-w-[min(100%,42rem)] xl:pb-0">
      <div class="flex min-w-max gap-2">
        <button
          v-for="tab in props.statusTabs"
          :key="tab.value"
          type="button"
          :class="[
            'min-h-10 shrink-0 rounded-lg px-4 py-2 text-sm font-semibold transition-colors md:min-h-12 md:px-5 md:py-3',
            props.filters.status === tab.value
              ? 'bg-primary text-on-primary'
              : 'bg-surface-container text-on-surface hover:bg-surface-container-high',
          ]"
          @click="emit('update-status', tab.value)">
          {{ tab.label }}
        </button>
      </div>
    </div>
  </div>
</template>
