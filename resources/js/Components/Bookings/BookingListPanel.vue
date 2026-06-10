<script setup lang="ts">
import { ArrowUpDown, Calendar, SlidersHorizontal, Search } from "lucide-vue-next";
import BookingListCard from "@/Components/Bookings/BookingListCard.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import type {
  BookingListItem,
  BookingPagination,
} from "@/types";

const props = defineProps<{
  bookings: BookingListItem[];
  pagination: BookingPagination;
  search: string;
  heading: string;
  subheading: string;
  eyebrow: string;
  activeSortLabel: string;
  activeFilterCount: number;
  emptyTitle: string;
  emptyMessage: string;
  hasActiveDate: boolean;
}>();

const emit = defineEmits<{
  search: [value: string];
  "open-filters": [];
  "open-sort": [];
  "clear-date": [];
}>();

const submitSearch = (event: Event): void => {
  emit("search", (event.target as HTMLInputElement).value.trim());
};
</script>

<template>
  <aside class="flex w-full flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:w-[24rem] lg:shrink-0">
    <header class="shrink-0 border-b border-outline-variant px-5 py-5">
      <p class="text-xs font-medium text-on-surface-variant">
        {{ props.eyebrow }}
      </p>
      <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface">
        {{ props.heading }}
      </h1>
      <p class="mt-1 truncate text-sm text-on-surface-variant">
        {{ props.subheading }}
      </p>

      <div class="relative mt-4">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
        <input
          type="search"
          :value="props.search"
          placeholder="Cari booking..."
          class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low pl-9 pr-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
          @change="submitSearch" />
      </div>

      <div class="mt-3 grid grid-cols-2 gap-2">
        <button
          type="button"
          class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm font-medium text-on-surface transition-colors hover:border-primary hover:text-primary"
          @click="emit('open-filters')">
          <SlidersHorizontal class="h-4 w-4" />
          Filter
          <span
            v-if="props.activeFilterCount > 0"
            class="rounded-full bg-primary px-2 py-0.5 text-xs text-on-primary">
            {{ props.activeFilterCount }}
          </span>
        </button>

        <button
          type="button"
          class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm font-medium text-on-surface transition-colors hover:border-primary hover:text-primary"
          @click="emit('open-sort')">
          <ArrowUpDown class="h-4 w-4" />
          <span class="truncate">{{ props.activeSortLabel }}</span>
        </button>
      </div>

      <button
        v-if="props.hasActiveDate"
        type="button"
        class="mt-3 text-sm font-medium text-primary transition-colors hover:text-tertiary"
        @click="emit('clear-date')">
        Tampilkan semua tanggal
      </button>
    </header>

    <div class="min-h-0 flex-1 overflow-y-auto bg-surface-container-low px-3 py-3">
      <div
        v-if="props.bookings.length > 0"
        class="space-y-3">
        <BookingListCard
          v-for="booking in props.bookings"
          :key="booking.id"
          :booking="booking" />
      </div>

      <div
        v-else
        class="rounded-lg bg-surface-container-lowest p-4">
        <DashboardEmptyPanel
          :title="props.emptyTitle"
          :message="props.emptyMessage"
          :icon="Search"
          :action="{
            label: props.hasActiveDate || props.search ? 'Lihat Semua Booking' : 'Cari Expert',
            href: props.hasActiveDate || props.search ? route('bookings.index') : route('experts.index'),
            icon: props.hasActiveDate || props.search ? Calendar : Search,
          }" />
      </div>
    </div>

    <div
      v-if="props.bookings.length > 0"
      class="shrink-0 border-t border-outline-variant bg-surface-container-low">
      <DataTablePagination
        :current-page="props.pagination.currentPage"
        :last-page="props.pagination.lastPage"
        :per-page="props.pagination.perPage"
        :total="props.pagination.total"
        :previous-page-url="props.pagination.previousPageUrl"
        :next-page-url="props.pagination.nextPageUrl"
        item-label="booking" />
    </div>
  </aside>
</template>
