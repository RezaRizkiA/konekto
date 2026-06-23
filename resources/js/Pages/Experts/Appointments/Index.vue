<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import {
  Banknote,
  Calendar,
  CalendarCheck,
  ClipboardList,
  Grid2X2,
  Star,
  UserCircle,
  WalletCards,
} from "lucide-vue-next";
import BookingCalendarView from "@/Components/Bookings/BookingCalendarView.vue";
import BookingCardView from "@/Components/Bookings/BookingCardView.vue";
import BookingFilterModal from "@/Components/Bookings/BookingFilterModal.vue";
import type { BookingSortOption } from "@/Components/Bookings/BookingFilterModal.vue";
import BookingTableView from "@/Components/Bookings/BookingTableView.vue";
import BookingViewSwitcher from "@/Components/Bookings/BookingViewSwitcher.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DataTableToolbar from "@/Components/DataTable/DataTableToolbar.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type {
  BookingCalendarRange,
  BookingCalendarViewMode,
  BookingIndexFilters,
  BookingListItem,
  BookingPagination,
  BookingStatusTab,
  BookingViewMode,
  PageProps,
  User,
} from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  bookings: BookingListItem[];
  calendarEvents: BookingListItem[];
  calendarRange: BookingCalendarRange;
  filters: BookingIndexFilters;
  statusTabs: BookingStatusTab[];
  pagination: BookingPagination;
}>();

const page = usePage<PageProps>();

const user = computed<User | null>(() => page.props.auth.user);
const isFilterModalOpen = ref<boolean>(false);
const initialModalSection = ref<"filters" | "sort">("filters");
const { logout } = useLogout();

const consultationSortOptions: BookingSortOption[] = [
  { value: "schedule_asc", label: "Jadwal terdekat" },
  { value: "updated_desc", label: "Terbaru diupdate" },
  { value: "date_desc", label: "Tanggal terbaru" },
  { value: "date_asc", label: "Tanggal terlama" },
];

const allAppointmentsHref = computed<string>(() => route("expert.appointments.index"));
const emptyFallbackHref = computed<string>(() => route("expert.availability.index"));

const activeSortLabel = computed<string>(() => (
  consultationSortOptions.find((option) => option.value === props.filters.sort)?.label
    ?? consultationSortOptions[0].label
));

const hasActiveDate = computed<boolean>(() => Boolean(props.filters.date));
const hasActiveSearch = computed<boolean>(() => Boolean(props.filters.search));
const hasActiveStatus = computed<boolean>(() => props.filters.status !== "all");
const activeFilterCount = computed<number>(() => (hasActiveStatus.value ? 1 : 0));

const todayLabel = computed<string>(() => new Date().toLocaleDateString("id-ID", {
  weekday: "long",
  day: "numeric",
  month: "long",
}));

const selectedDateLabel = computed<string>(() => {
  if (!props.filters.date) {
    return "";
  }

  return new Date(`${props.filters.date}T00:00:00`).toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
  });
});

const panelHeading = computed<string>(() => {
  const count = props.pagination.total;

  return `${count} Konsultasi`;
});

const panelSubheading = computed<string>(() => {
  if (props.filters.date) {
    return selectedDateLabel.value;
  }

  if (props.filters.search) {
    return `Hasil untuk "${props.filters.search}"`;
  }

  if (props.filters.status !== "all") {
    return props.statusTabs.find((tab) => tab.value === props.filters.status)?.label ?? "Terfilter";
  }

  return "Semua sesi konsultasi Anda";
});

const emptyTitle = computed<string>(() => {
  if (props.filters.date) {
    return "Tidak ada konsultasi pada tanggal ini";
  }

  if (props.filters.search) {
    return "Konsultasi tidak ditemukan";
  }

  if (props.filters.status !== "all") {
    return "Tidak ada konsultasi pada status ini";
  }

  return "Belum ada konsultasi";
});

const emptyMessage = computed<string>(() => {
  if (props.filters.date) {
    return "Pilih tanggal lain atau tampilkan semua tanggal untuk melihat jadwal konsultasi Anda.";
  }

  if (props.filters.search) {
    return "Coba kata kunci lain atau hapus pencarian untuk melihat semua konsultasi Anda.";
  }

  if (props.filters.status !== "all") {
    return "Ubah filter status untuk melihat konsultasi lain.";
  }

  return "Request dan sesi konsultasi dari user akan muncul di sini. Pastikan availability Anda sudah aktif.";
});

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("expert.dashboard"),
    icon: Grid2X2,
    active: route().current("expert.dashboard"),
  },
  {
    label: "Daftar Konsultasi",
    href: route("expert.appointments.index"),
    icon: ClipboardList,
    active: route().current("expert.appointments.*"),
  },
  {
    label: "Availability",
    href: route("expert.availability.index"),
    icon: CalendarCheck,
    active: route().current("expert.availability.*"),
  },
  {
    label: "Reviews",
    href: route("expert.reviews.index"),
    icon: Star,
    active: route().current("expert.reviews.*"),
  },
  {
    label: "Payouts",
    href: route("expert.payouts.index"),
    icon: Banknote,
    active: route().current("expert.payouts.*"),
  },
  {
    label: "Rekening Bank",
    href: route("expert.bank-accounts.index"),
    icon: WalletCards,
    active: route().current("expert.bank-accounts.*"),
  },
  {
    label: "Profil Expert",
    href: route("expert.profile.edit"),
    icon: UserCircle,
    active: route().current("expert.profile.*"),
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "Atur Jadwal",
  href: route("expert.availability.index"),
  icon: CalendarCheck,
}));

const visitWithFilters = (updates: Partial<BookingIndexFilters>): void => {
  const nextFilters: BookingIndexFilters = {
    status: updates.status ?? props.filters.status,
    search: updates.search ?? props.filters.search,
    sort: updates.sort ?? props.filters.sort,
    date: updates.date === undefined ? props.filters.date : updates.date,
    view: updates.view ?? props.filters.view,
    calendarView: updates.calendarView ?? props.filters.calendarView,
    anchorDate: updates.anchorDate ?? props.filters.anchorDate,
  };

  router.get(route("expert.appointments.index"), {
    status: nextFilters.status === "all" ? undefined : nextFilters.status,
    search: nextFilters.search || undefined,
    sort: nextFilters.sort === "schedule_asc" ? undefined : nextFilters.sort,
    date: nextFilters.date || undefined,
    view: nextFilters.view === "card" ? undefined : nextFilters.view,
    calendar_view: nextFilters.calendarView === "month" ? undefined : nextFilters.calendarView,
    anchor_date: nextFilters.anchorDate,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const openFilterModal = (section: "filters" | "sort"): void => {
  initialModalSection.value = section;
  isFilterModalOpen.value = true;
};

const handleViewChange = (view: BookingViewMode): void => {
  visitWithFilters({ view });
};

const handleCalendarDateSelect = (date: string | null): void => {
  visitWithFilters({ date });
};

const handleCalendarAnchorDateChange = (anchorDate: string): void => {
  visitWithFilters({ anchorDate });
};

const handleCalendarViewChange = (calendarView: BookingCalendarViewMode): void => {
  visitWithFilters({ calendarView });
};

const handleModalApply = (filters: { status: string; sort: string }): void => {
  isFilterModalOpen.value = false;

  if (initialModalSection.value === "sort") {
    visitWithFilters({ sort: filters.sort });
    return;
  }

  visitWithFilters({
    status: filters.status,
    sort: filters.sort,
    date: null,
  });
};
</script>

<template>
  <Head title="Daftar Konsultasi" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Expert Portal"
    :brand-href="route('expert.dashboard')"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <header class="mb-5 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
          <p class="text-xs font-medium uppercase tracking-wider text-on-surface-variant">
            Expert Consultations
          </p>
          <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
            Daftar Konsultasi
          </h1>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Pantau request, jadwal, status pembayaran, meeting, dan riwayat sesi konsultasi Anda.
          </p>
        </div>

        <BookingViewSwitcher
          :active-view="props.filters.view"
          @update-view="handleViewChange" />
      </header>

      <DataTableToolbar
        v-if="props.filters.view !== 'calendar'"
        class="mb-5"
        :search="props.filters.search"
        search-placeholder="Cari konsultasi..."
        filter-label="Filter"
        :filter-count="activeFilterCount"
        :sort-label="activeSortLabel"
        @search="visitWithFilters({ search: $event, date: null })"
        @open-filters="openFilterModal('filters')"
        @open-sort="openFilterModal('sort')" />

      <BookingCardView
        v-if="props.filters.view === 'card'"
        :bookings="props.bookings"
        :pagination="props.pagination"
        :empty-title="emptyTitle"
        :empty-message="emptyMessage"
        :has-active-date="hasActiveDate"
        :has-active-search="hasActiveSearch"
        :has-active-status="hasActiveStatus"
        :all-href="allAppointmentsHref"
        empty-action-label="Lihat Semua Konsultasi"
        :empty-fallback-href="emptyFallbackHref"
        empty-fallback-label="Atur Availability"
        item-label="konsultasi"
        @clear-date="visitWithFilters({ date: null })" />

      <BookingTableView
        v-else-if="props.filters.view === 'table'"
        :bookings="props.bookings"
        :pagination="props.pagination"
        :empty-title="emptyTitle"
        :empty-message="emptyMessage"
        :has-active-date="hasActiveDate"
        :has-active-search="hasActiveSearch"
        :has-active-status="hasActiveStatus"
        :all-href="allAppointmentsHref"
        empty-action-label="Lihat Semua Konsultasi"
        :empty-fallback-href="emptyFallbackHref"
        empty-fallback-label="Atur Availability"
        item-label="konsultasi"
        @clear-date="visitWithFilters({ date: null })" />

      <BookingCalendarView
        v-else
        :bookings="props.bookings"
        :calendar-events="props.calendarEvents"
        :pagination="props.pagination"
        :search="props.filters.search"
        :heading="panelHeading"
        :subheading="panelSubheading"
        :eyebrow="todayLabel"
        :active-sort-label="activeSortLabel"
        :active-filter-count="activeFilterCount"
        :empty-title="emptyTitle"
        :empty-message="emptyMessage"
        :has-active-date="hasActiveDate"
        :selected-date="props.filters.date"
        :calendar-view="props.filters.calendarView"
        :anchor-date="props.filters.anchorDate"
        :calendar-range="props.calendarRange"
        :all-href="allAppointmentsHref"
        empty-action-label="Lihat Semua Konsultasi"
        :empty-fallback-href="emptyFallbackHref"
        empty-fallback-label="Atur Availability"
        item-label="konsultasi"
        search-placeholder="Cari konsultasi..."
        @search="visitWithFilters({ search: $event, date: null })"
        @open-filters="openFilterModal('filters')"
        @open-sort="openFilterModal('sort')"
        @clear-date="visitWithFilters({ date: null })"
        @select-date="handleCalendarDateSelect"
        @change-anchor-date="handleCalendarAnchorDateChange"
        @change-calendar-view="handleCalendarViewChange" />
    </div>

    <BookingFilterModal
      :show="isFilterModalOpen"
      :status-tabs="props.statusTabs"
      :sort-options="consultationSortOptions"
      :active-status="props.filters.status"
      :active-sort="props.filters.sort"
      :mode="initialModalSection"
      resource-label="Konsultasi"
      @close="isFilterModalOpen = false"
      @apply="handleModalApply" />
  </DashboardShell>
</template>
