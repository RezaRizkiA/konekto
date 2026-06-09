<script setup lang="ts">
import { computed } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { Calendar, Grid2X2, Plus, Search, Settings, UserCircle } from "lucide-vue-next";
import BookingListItem from "@/Components/Bookings/BookingListItem.vue";
import BookingListToolbar from "@/Components/Bookings/BookingListToolbar.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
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
  };

  router.get(route("bookings.index"), {
    status: nextFilters.status === "all" ? undefined : nextFilters.status,
    search: nextFilters.search || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const logout = (): void => {
  router.post(route("logout"));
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
      <BookingListToolbar
        :filters="props.filters"
        :status-tabs="props.statusTabs"
        @search="visitWithFilters({ search: $event })"
        @update-status="visitWithFilters({ status: $event })" />
    </section>

    <section class="mt-8">
      <div
        v-if="props.bookings.length > 0"
        class="overflow-x-auto rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
        <table class="w-full min-w-4xl table-fixed">
          <colgroup>
            <col class="w-[34%]" />
            <col class="w-[27%]" />
            <col class="w-[22%]" />
            <col class="w-[17%]" />
          </colgroup>
          <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            <tr>
              <th scope="col" class="px-4 py-3">Booking</th>
              <th scope="col" class="px-4 py-3">Jadwal</th>
              <th scope="col" class="px-4 py-3">Status</th>
              <th scope="col" class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-outline-variant">
            <BookingListItem
              v-for="booking in props.bookings"
              :key="booking.id"
              :booking="booking" />
          </tbody>
        </table>
      </div>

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
  </DashboardShell>
</template>
