<script setup lang="ts">
import BookingCalendar from "@/Components/Bookings/BookingCalendar.vue";
import BookingListPanel from "@/Components/Bookings/BookingListPanel.vue";
import type {
  BookingCalendarRange,
  BookingCalendarViewMode,
  BookingListItem,
  BookingPagination,
} from "@/types";

const props = defineProps<{
  bookings: BookingListItem[];
  calendarEvents: BookingListItem[];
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
  selectedDate: string | null;
  calendarView: BookingCalendarViewMode;
  anchorDate: string;
  calendarRange: BookingCalendarRange;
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
  "select-date": [date: string | null];
  "change-anchor-date": [date: string];
  "change-calendar-view": [view: BookingCalendarViewMode];
}>();
</script>

<template>
  <div class="flex flex-col gap-5 lg:flex-row lg:items-start">
    <BookingListPanel
      :bookings="props.bookings"
      :pagination="props.pagination"
      :search="props.search"
      :heading="props.heading"
      :subheading="props.subheading"
      :eyebrow="props.eyebrow"
      :active-sort-label="props.activeSortLabel"
      :active-filter-count="props.activeFilterCount"
      :empty-title="props.emptyTitle"
      :empty-message="props.emptyMessage"
      :has-active-date="props.hasActiveDate"
      :all-href="props.allHref"
      :empty-action-label="props.emptyActionLabel"
      :empty-fallback-href="props.emptyFallbackHref"
      :empty-fallback-label="props.emptyFallbackLabel"
      :item-label="props.itemLabel"
      :search-placeholder="props.searchPlaceholder"
      @search="emit('search', $event)"
      @open-filters="emit('open-filters')"
      @open-sort="emit('open-sort')"
      @clear-date="emit('clear-date')" />

    <div class="min-w-0 flex-1">
      <BookingCalendar
        :events="props.calendarEvents"
        :selected-date="props.selectedDate"
        :calendar-view="props.calendarView"
        :anchor-date="props.anchorDate"
        :calendar-range="props.calendarRange"
        @select-date="emit('select-date', $event)"
        @change-anchor-date="emit('change-anchor-date', $event)"
        @change-calendar-view="emit('change-calendar-view', $event)" />
    </div>
  </div>
</template>
