<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { Calendar, Grid2X2, Plus, Search, Settings, UserCircle } from "lucide-vue-next";
import BookingCalendar from "@/Components/Bookings/BookingCalendar.vue";
import BookingFilterModal from "@/Components/Bookings/BookingFilterModal.vue";
import type { BookingSortOption } from "@/Components/Bookings/BookingFilterModal.vue";
import BookingListPanel from "@/Components/Bookings/BookingListPanel.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import type {
  BookingIndexFilters,
  BookingListItem,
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
  bookings: BookingListItem[];
  calendarEvents: BookingListItem[];
  filters: BookingIndexFilters;
  statusTabs: BookingStatusTab[];
  pagination: BookingPagination;
}>();

const page = usePage<PageProps>();

const user = computed<User | null>(() => page.props.auth.user);
const isFilterModalOpen = ref<boolean>(false);
const initialModalSection = ref<"filters" | "sort">("filters");

const bookingSortOptions: BookingSortOption[] = [
  { value: "schedule_asc", label: "Jadwal terdekat" },
  { value: "updated_desc", label: "Terbaru diupdate" },
  { value: "date_desc", label: "Tanggal terbaru" },
  { value: "date_asc", label: "Tanggal terlama" },
];

const activeSortLabel = computed<string>(() => (
  bookingSortOptions.find((option) => option.value === props.filters.sort)?.label
    ?? bookingSortOptions[0].label
));

const activeFilterCount = computed<number>(() => (
  props.filters.status === "all" ? 0 : 1
));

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

  return `${count} ${count === 1 ? "Booking" : "Booking"}`;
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

  return "Semua sesi terjadwal";
});

const emptyTitle = computed<string>(() => {
  if (props.filters.date) {
    return "Tidak ada booking pada tanggal ini";
  }

  if (props.filters.search) {
    return "Booking tidak ditemukan";
  }

  if (props.filters.status !== "all") {
    return "Tidak ada booking pada status ini";
  }

  return "Belum ada booking";
});

const emptyMessage = computed<string>(() => {
  if (props.filters.date) {
    return "Pilih tanggal lain atau tampilkan semua tanggal untuk melihat booking Anda.";
  }

  if (props.filters.search) {
    return "Coba kata kunci lain atau hapus pencarian untuk melihat semua booking Anda.";
  }

  if (props.filters.status !== "all") {
    return "Ubah filter status untuk melihat riwayat booking lain.";
  }

  return "Mulai konsultasi pertama Anda dengan memilih expert yang sesuai kebutuhan.";
});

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

const visitWithFilters = (updates: Partial<BookingIndexFilters>): void => {
  const nextFilters = {
    status: updates.status ?? props.filters.status,
    search: updates.search ?? props.filters.search,
    sort: updates.sort ?? props.filters.sort,
    date: updates.date === undefined ? props.filters.date : updates.date,
    calendarMonth: updates.calendarMonth ?? props.filters.calendarMonth,
  };

  router.get(route("bookings.index"), {
    status: nextFilters.status === "all" ? undefined : nextFilters.status,
    search: nextFilters.search || undefined,
    sort: nextFilters.sort === "schedule_asc" ? undefined : nextFilters.sort,
    date: nextFilters.date || undefined,
    calendar_month: nextFilters.calendarMonth,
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

const handleCalendarDateSelect = (date: string | null): void => {
  visitWithFilters({ date });
};

const handleCalendarMonthChange = (calendarMonth: string): void => {
  visitWithFilters({ calendarMonth });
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
    <div class="flex flex-col gap-5 lg:flex-row lg:items-start">
      <BookingListPanel
        :bookings="props.bookings"
        :pagination="props.pagination"
        :search="props.filters.search"
        :heading="panelHeading"
        :subheading="panelSubheading"
        :eyebrow="todayLabel"
        :active-sort-label="activeSortLabel"
        :active-filter-count="activeFilterCount"
        :empty-title="emptyTitle"
        :empty-message="emptyMessage"
        :has-active-date="Boolean(props.filters.date)"
        @search="visitWithFilters({ search: $event, date: null })"
        @open-filters="openFilterModal('filters')"
        @open-sort="openFilterModal('sort')"
        @clear-date="visitWithFilters({ date: null })" />

      <div class="min-w-0 flex-1">
        <BookingCalendar
          :events="props.calendarEvents"
          :selected-date="props.filters.date"
          :calendar-month="props.filters.calendarMonth"
          @select-date="handleCalendarDateSelect"
          @change-month="handleCalendarMonthChange" />
      </div>
    </div>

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
        visitWithFilters({ ...filters, date: null });
      }" />
  </DashboardShell>
</template>
