<script setup lang="ts">
import { Calendar, Search } from "lucide-vue-next";
import BookingListCard from "@/Components/Bookings/BookingListCard.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import DataTableToolbar from "@/Components/DataTable/DataTableToolbar.vue";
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
  allHref?: string;
  emptyActionLabel?: string;
  emptyFallbackHref?: string;
  emptyFallbackLabel?: string;
  itemLabel?: string;
  searchPlaceholder?: string;
}>();

const emit = defineEmits<{
  search: [value: string];
  "open-filters": [];
  "open-sort": [];
  "clear-date": [];
}>();
</script>

<template>
  <aside class="flex w-full flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:w-[24rem] lg:shrink-0">
    <header class="shrink-0 border-b border-outline-variant px-5 py-5">
      <p class="text-xs font-normal text-on-surface-variant">
        {{ props.eyebrow }}
      </p>
      <h1 class="mt-1 text-xl font-semibold tracking-normal text-on-surface">
        {{ props.heading }}
      </h1>
      <p class="mt-1 truncate text-sm text-on-surface-variant">
        {{ props.subheading }}
      </p>

      <DataTableToolbar
        class="mt-4"
        layout="stacked"
        :search="props.search"
        :search-placeholder="props.searchPlaceholder ?? 'Cari booking...'"
        filter-label="Filter"
        :filter-count="props.activeFilterCount"
        :sort-label="props.activeSortLabel"
        @search="emit('search', $event)"
        @open-filters="emit('open-filters')"
        @open-sort="emit('open-sort')" />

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
            label: props.hasActiveDate || props.search ? (props.emptyActionLabel ?? 'Lihat Semua Booking') : (props.emptyFallbackLabel ?? 'Cari Expert'),
            href: props.hasActiveDate || props.search ? (props.allHref ?? route('user.appointments.index')) : (props.emptyFallbackHref ?? route('experts.index')),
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
        :item-label="props.itemLabel ?? 'booking'" />
    </div>
  </aside>
</template>
