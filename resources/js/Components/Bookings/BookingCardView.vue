<script setup lang="ts">
import { Calendar, Search } from "lucide-vue-next";
import BookingListCard from "@/Components/Bookings/BookingListCard.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import type { BookingListItem, BookingPagination } from "@/types";

const props = defineProps<{
  bookings: BookingListItem[];
  pagination: BookingPagination;
  emptyTitle: string;
  emptyMessage: string;
  hasActiveDate: boolean;
  hasActiveSearch: boolean;
  hasActiveStatus: boolean;
  allHref?: string;
  emptyActionLabel?: string;
  emptyFallbackHref?: string;
  emptyFallbackLabel?: string;
  itemLabel?: string;
}>();

const emit = defineEmits<{
  "clear-date": [];
  "manage-outcomes": [bookingId: number];
}>();
</script>

<template>
  <section class="min-w-0">
    <div
      v-if="props.hasActiveDate"
      class="mb-4 flex items-center justify-between gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 shadow-modern-sm">
      <p class="text-sm font-normal text-on-surface-variant">
        Menampilkan booking pada tanggal terpilih.
      </p>
      <button
        type="button"
        class="shrink-0 text-sm font-medium text-primary transition-colors hover:text-tertiary"
        @click="emit('clear-date')">
        Tampilkan semua
      </button>
    </div>

    <div
      v-if="props.bookings.length > 0"
      class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
      <BookingListCard
        v-for="booking in props.bookings"
        :key="booking.id"
        :booking="booking"
        @manage-outcomes="emit('manage-outcomes', $event)" />
    </div>

    <DashboardEmptyPanel
      v-else
      :title="props.emptyTitle"
      :message="props.emptyMessage"
      :icon="Search"
      :action="{
        label: props.hasActiveDate || props.hasActiveSearch || props.hasActiveStatus ? (props.emptyActionLabel ?? 'Lihat Semua Booking') : (props.emptyFallbackLabel ?? 'Cari Expert'),
        href: props.hasActiveDate || props.hasActiveSearch || props.hasActiveStatus ? (props.allHref ?? route('user.appointments.index')) : (props.emptyFallbackHref ?? route('experts.index')),
        icon: props.hasActiveDate || props.hasActiveSearch || props.hasActiveStatus ? Calendar : Search,
      }" />

    <div
      v-if="props.bookings.length > 0"
      class="mt-5 min-w-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container-low shadow-modern-sm">
      <DataTablePagination
        :current-page="props.pagination.currentPage"
        :last-page="props.pagination.lastPage"
        :per-page="props.pagination.perPage"
        :total="props.pagination.total"
        :previous-page-url="props.pagination.previousPageUrl"
        :next-page-url="props.pagination.nextPageUrl"
        :item-label="props.itemLabel ?? 'booking'" />
    </div>
  </section>
</template>
