<script setup lang="ts">
import { Calendar, Search } from "lucide-vue-next";
import BookingListItem from "@/Components/Bookings/BookingListItem.vue";
import DataTable from "@/Components/DataTable/DataTable.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import type { DataTableColumn } from "@/Components/DataTable/DataTable.vue";
import type { BookingListItem as BookingListItemType, BookingPagination } from "@/types";

const props = defineProps<{
  bookings: BookingListItemType[];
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

const bookingColumns: DataTableColumn[] = [
  { key: "booking", label: "Booking", width: "34%" },
  { key: "schedule", label: "Jadwal", width: "27%" },
  { key: "status", label: "Status", width: "22%" },
  { key: "action", label: "Aksi", width: "17%", align: "right" },
];
</script>

<template>
  <section>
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

    <DataTable
      v-if="props.bookings.length > 0"
      :columns="bookingColumns"
      min-width="56rem">
      <BookingListItem
        v-for="booking in props.bookings"
        :key="booking.id"
        :booking="booking"
        @manage-outcomes="emit('manage-outcomes', $event)" />

      <template #footer>
        <DataTablePagination
          :current-page="props.pagination.currentPage"
          :last-page="props.pagination.lastPage"
          :per-page="props.pagination.perPage"
          :total="props.pagination.total"
          :previous-page-url="props.pagination.previousPageUrl"
          :next-page-url="props.pagination.nextPageUrl"
          :item-label="props.itemLabel ?? 'booking'" />
      </template>
    </DataTable>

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
  </section>
</template>
