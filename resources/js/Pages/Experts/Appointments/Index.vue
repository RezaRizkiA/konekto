<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import axios from "axios";
import { Calendar, X } from "lucide-vue-next";
import BookingCalendarView from "@/Components/Bookings/BookingCalendarView.vue";
import BookingCardView from "@/Components/Bookings/BookingCardView.vue";
import BookingFilterModal from "@/Components/Bookings/BookingFilterModal.vue";
import type { BookingSortOption } from "@/Components/Bookings/BookingFilterModal.vue";
import BookingTableView from "@/Components/Bookings/BookingTableView.vue";
import BookingViewSwitcher from "@/Components/Bookings/BookingViewSwitcher.vue";
import BookingOutcomesTab from "@/Components/Bookings/Detail/BookingOutcomesTab.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DataTableToolbar from "@/Components/DataTable/DataTableToolbar.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type {
  BookingCalendarRange,
  BookingCalendarViewMode,
  BookingIndexFilters,
  BookingListItem,
  BookingPagination,
  BookingShow,
  BookingStatusTab,
  BookingViewMode,
  PageProps,
  User,
} from "@/types";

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
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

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

// --- Outcomes Modal ---
const isOutcomesModalOpen = ref<boolean>(false);
const isOutcomesModalLoading = ref<boolean>(false);
const outcomesModalError = ref<string | null>(null);
const outcomesBookingDetail = ref<BookingShow | null>(null);

const openOutcomesModal = async (bookingId: number): Promise<void> => {
  isOutcomesModalOpen.value = true;
  isOutcomesModalLoading.value = true;
  outcomesModalError.value = null;
  outcomesBookingDetail.value = null;

  try {
    const response = await axios.get<{ booking: BookingShow }>(
      route("expert.appointments.show-json", { appointment: bookingId }),
    );
    outcomesBookingDetail.value = response.data.booking;
  } catch (error) {
    outcomesModalError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal memuat data sesi."
      : "Gagal memuat data sesi.";
  } finally {
    isOutcomesModalLoading.value = false;
  }
};

const closeOutcomesModal = (): void => {
  isOutcomesModalOpen.value = false;
  outcomesBookingDetail.value = null;
  outcomesModalError.value = null;
};

const handleOutcomesUpdated = async (): Promise<void> => {
  if (!outcomesBookingDetail.value) return;

  try {
    const response = await axios.get<{ booking: BookingShow }>(
      route("expert.appointments.show-json", { appointment: outcomesBookingDetail.value.id }),
    );
    outcomesBookingDetail.value = response.data.booking;
  } catch {
    // Silently fail — the user can close and reopen.
  }
};

const handleOutcomesModalKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && isOutcomesModalOpen.value) {
    closeOutcomesModal();
  }
};

watch(isOutcomesModalOpen, (isOpen) => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = isOpen ? "hidden" : "";
  }
});

if (typeof window !== "undefined") {
  window.addEventListener("keydown", handleOutcomesModalKeydown);
}

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("keydown", handleOutcomesModalKeydown);
  }
  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});
</script>

<template>
  <Head title="Daftar Konsultasi" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Expert Portal"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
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
        @clear-date="visitWithFilters({ date: null })"
        @manage-outcomes="openOutcomesModal" />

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
        @clear-date="visitWithFilters({ date: null })"
        @manage-outcomes="openOutcomesModal" />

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

    <!-- Outcomes Modal -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition-opacity duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="isOutcomesModalOpen"
          class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-on-surface/60 px-4 py-8 backdrop-blur-sm md:py-12"
          @click.self="closeOutcomesModal">
          <div class="relative w-full max-w-4xl rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-2xl">
            <!-- Modal Header -->
            <div class="flex items-center justify-between border-b border-outline-variant px-6 py-4">
              <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  Kelola Hasil Sesi
                </p>
                <h2 class="mt-1 text-lg font-semibold text-on-surface">
                  {{ outcomesBookingDetail?.title ?? 'Memuat...' }}
                </h2>
              </div>
              <button
                type="button"
                class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface"
                aria-label="Tutup modal"
                @click="closeOutcomesModal">
                <X class="h-5 w-5" />
              </button>
            </div>

            <!-- Modal Body -->
            <div class="max-h-[70vh] overflow-y-auto p-6">
              <!-- Loading Skeleton -->
              <div v-if="isOutcomesModalLoading" class="space-y-4" aria-busy="true" aria-label="Memuat data sesi">
                <div class="h-6 w-3/4 animate-pulse rounded-lg bg-surface-container" />
                <div class="h-32 animate-pulse rounded-lg bg-surface-container" />
                <div class="h-24 animate-pulse rounded-lg bg-surface-container" />
                <div class="h-20 animate-pulse rounded-lg bg-surface-container" />
              </div>

              <!-- Error State -->
              <div v-else-if="outcomesModalError" class="rounded-lg border border-error/20 bg-error-container px-6 py-8 text-center">
                <p class="text-sm font-medium text-on-error-container">{{ outcomesModalError }}</p>
                <button
                  type="button"
                  class="mt-4 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-on-primary transition-colors hover:bg-tertiary"
                  @click="closeOutcomesModal">
                  Tutup
                </button>
              </div>

              <!-- Outcomes Tab Content -->
              <BookingOutcomesTab
                v-else-if="outcomesBookingDetail"
                :booking="outcomesBookingDetail"
                @updated="handleOutcomesUpdated" />
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </DashboardShell>
</template>
