<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { Calendar, Grid2X2, Plus, Search, Settings, UserCircle } from "lucide-vue-next";
import BookingFilterModal from "@/Components/Bookings/BookingFilterModal.vue";
import type { BookingSortOption } from "@/Components/Bookings/BookingFilterModal.vue";
import BookingListItem from "@/Components/Bookings/BookingListItem.vue";
import DataTable from "@/Components/DataTable/DataTable.vue";
import DataTableToolbar from "@/Components/DataTable/DataTableToolbar.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import type { DataTableColumn } from "@/Components/DataTable/DataTable.vue";
import type {
  BookingIndexFilters,
  BookingListItem as BookingListItemType,
  BookingPagination,
  BookingStatusTab,
  PageProps,
  User,
} from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  bookings: BookingListItemType[];
  filters: BookingIndexFilters;
  statusTabs: BookingStatusTab[];
  pagination: BookingPagination;
}>();

const page = usePage<PageProps>();

const user = computed<User | null>(() => page.props.auth.user);
const isFilterModalOpen = ref<boolean>(false);
const initialModalSection = ref<"filters" | "sort">("filters");

const bookingColumns: DataTableColumn[] = [
  { key: "booking", label: "Booking", width: "34%" },
  { key: "schedule", label: "Jadwal", width: "27%" },
  { key: "status", label: "Status", width: "22%" },
  { key: "action", label: "Aksi", width: "17%", align: "right" },
];

const bookingSortOptions: BookingSortOption[] = [
  { value: "schedule_asc", label: "Jadwal terdekat" },
  { value: "updated_desc", label: "Terbaru diupdate" },
  { value: "date_desc", label: "Tanggal terbaru" },
  { value: "date_asc", label: "Tanggal terlama" },
];

const activeFilterCount = computed<number>(() => (
  props.filters.status === "all" ? 0 : 1
));

const activeSortLabel = computed<string>(() => (
  bookingSortOptions.find((option) => option.value === props.filters.sort)?.label
    ?? bookingSortOptions[0].label
));

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("user.dashboard"),
    icon: Grid2X2,
    active: route().current("user.dashboard"),
  },
  {
    label: "My Bookings",
    href: route("bookings.index"),
    icon: Calendar,
    active: route().current("bookings.index"),
  },
  {
    label: "Profile",
    href: route("profile.edit"),
    icon: UserCircle,
  },
  {
    label: "Settings",
    href: route("profile.edit"),
    icon: Settings,
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "New Consultation",
  href: route("experts.index"),
  icon: Plus,
}));

const emptyTitle = computed<string>(() => {
  if (props.filters.search) {
    return "Booking tidak ditemukan";
  }

  if (props.filters.status !== "all") {
    return "Tidak ada booking pada status ini";
  }

  return "Belum ada booking";
});

const emptyMessage = computed<string>(() => {
  if (props.filters.search) {
    return "Coba kata kunci lain atau hapus pencarian untuk melihat semua booking Anda.";
  }

  if (props.filters.status !== "all") {
    return "Pilih tab Semua untuk melihat riwayat booking lengkap.";
  }

  return "Mulai konsultasi pertama Anda dengan memilih expert yang sesuai kebutuhan.";
});

const visitWithFilters = (updates: Partial<BookingIndexFilters>): void => {
  const nextFilters = {
    status: updates.status ?? props.filters.status,
    search: updates.search ?? props.filters.search,
    sort: updates.sort ?? props.filters.sort,
  };

  router.get(route("bookings.index"), {
    status: nextFilters.status === "all" ? undefined : nextFilters.status,
    search: nextFilters.search || undefined,
    sort: nextFilters.sort === "schedule_asc" ? undefined : nextFilters.sort,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const logout = (): void => {
  router.post(route("logout"));
};

const openFilterModal = (section: "filters" | "sort"): void => {
  initialModalSection.value = section;
  isFilterModalOpen.value = true;
};
</script>

<template>
  <Head title="My Bookings" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Client Portal"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <section>
      <h1 class="text-3xl font-semibold tracking-normal text-primary md:text-4xl">My Bookings</h1>
      <p class="mt-3 text-base leading-7 text-on-surface-variant md:text-lg">
        Manage and track your consultation sessions.
      </p>
    </section>

    <section class="mt-10">
      <DataTableToolbar
        :search="props.filters.search"
        search-placeholder="Cari booking..."
        filter-label="Filter"
        :filter-count="activeFilterCount"
        :sort-label="activeSortLabel"
        @search="visitWithFilters({ search: $event })"
        @open-filters="openFilterModal('filters')"
        @open-sort="openFilterModal('sort')" />
    </section>

    <section class="mt-8">
      <DataTable
        v-if="props.bookings.length > 0"
        :columns="bookingColumns"
        min-width="56rem">
        <BookingListItem
          v-for="booking in props.bookings"
          :key="booking.id"
          :booking="booking" />
      </DataTable>

      <DashboardEmptyPanel
        v-else
        :title="emptyTitle"
        :message="emptyMessage"
        :icon="Search"
        :action="{
          label: props.filters.search || props.filters.status !== 'all' ? 'Lihat Semua Booking' : 'Cari Expert',
          href: props.filters.search || props.filters.status !== 'all' ? route('bookings.index') : route('experts.index'),
          icon: props.filters.search || props.filters.status !== 'all' ? Calendar : Search,
        }" />
    </section>

    <nav
      v-if="props.pagination.lastPage > 1"
      class="mt-8 flex flex-col items-center justify-between gap-3 sm:flex-row">
      <p class="text-sm font-semibold text-on-surface-variant">
        Halaman {{ props.pagination.currentPage }} dari {{ props.pagination.lastPage }} • {{ props.pagination.total }} booking
      </p>
      <div class="flex gap-2">
        <Link
          v-if="props.pagination.previousPageUrl"
          :href="props.pagination.previousPageUrl"
          preserve-scroll
          class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-primary transition-colors hover:border-primary hover:bg-surface-container-low">
          Sebelumnya
        </Link>
        <Link
          v-if="props.pagination.nextPageUrl"
          :href="props.pagination.nextPageUrl"
          preserve-scroll
          class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors hover:bg-tertiary">
          Muat halaman berikutnya
        </Link>
      </div>
    </nav>

    <BookingFilterModal
      :show="isFilterModalOpen"
      :status-tabs="props.statusTabs"
      :sort-options="bookingSortOptions"
      :active-status="props.filters.status"
      :active-sort="props.filters.sort"
      :mode="initialModalSection"
      @close="isFilterModalOpen = false"
      @apply="(filters) => {
        isFilterModalOpen = false;
        visitWithFilters(filters);
      }" />
  </DashboardShell>
</template>
