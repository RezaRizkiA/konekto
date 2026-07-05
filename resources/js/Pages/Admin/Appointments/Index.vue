<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router, Link } from "@inertiajs/vue3";
import { Calendar, Search, SlidersHorizontal, RefreshCw, ArrowUpRight } from "lucide-vue-next";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";

interface Option {
  value: string;
  label: string;
}

interface AppointmentRow {
  id: number;
  bookingCode: string;
  title: string | null;
  userName: string | null;
  userEmail: string | null;
  expertName: string | null;
  skillName: string | null;
  appointmentDate: string | null;
  startTime: string | null;
  endTime: string | null;
  status: string;
  statusLabel: string | null;
  price: number;
  currency: string;
  paymentStatus: string | null;
}

interface Props {
  appointments: {
    data: AppointmentRow[];
    links: any[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
  };
  filters: {
    search: string | null;
    status: string | null;
    from: string | null;
    to: string | null;
  };
  statusOptions: Option[];
}

const props = defineProps<Props>();

const formatCurrency = (value: number, currency: string): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);

const statusClasses = (status: string): string => {
  const s = status.toLowerCase();
  if (["completed", "success", "paid"].includes(s)) {
    return "bg-success/10 text-success border border-success/20";
  }
  if (["pending", "waiting", "requested"].includes(s)) {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  if (["cancelled", "rejected", "refunded", "failed"].includes(s)) {
    return "bg-error/10 text-error border border-error/20";
  }
  return "bg-primary/10 text-primary border border-primary/20";
};

const applyFilters = (event: Event): void => {
  const form = event.currentTarget;

  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  router.get(route("admin.appointments.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};

const resetFilters = (): void => {
  router.get(route("admin.appointments.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Admin Consultations" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Consultations</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Kelola seluruh data konsultasi dan lifecycle appointment.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
            @click="resetFilters"
          >
            <RefreshCw class="h-4 w-4" />
            Reset Filter
          </button>
        </div>

        <!-- Filter Bar -->
        <div class="mb-6 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <form class="grid gap-4 md:grid-cols-5" @change="applyFilters" @submit.prevent>
            <div class="relative md:col-span-2">
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
              <input
                name="search"
                :value="props.filters.search ?? ''"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                placeholder="Cari klien, konsultan, atau topik..."
              />
            </div>

            <div class="relative">
              <select
                name="status"
                :value="props.filters.status ?? ''"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              >
                <option value="">Semua Status</option>
                <option v-for="option in props.statusOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </select>
            </div>

            <div class="relative">
              <input
                name="from"
                type="date"
                :value="props.filters.from ?? ''"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              />
            </div>

            <div class="relative">
              <input
                name="to"
                type="date"
                :value="props.filters.to ?? ''"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              />
            </div>
          </form>
        </div>

        <!-- Table Container -->
        <div class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
              <thead class="bg-surface-container-low text-xs font-semibold uppercase text-on-surface-variant border-b border-outline-variant">
                <tr>
                  <th class="px-6 py-4">Booking</th>
                  <th class="px-6 py-4">Parties</th>
                  <th class="px-6 py-4">Schedule</th>
                  <th class="px-6 py-4">Status</th>
                  <th class="px-6 py-4">Payment</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/60">
                <tr
                  v-for="appointment in props.appointments.data"
                  :key="appointment.id"
                  class="transition-colors hover:bg-surface-container-lowest"
                >
                  <!-- Booking Info -->
                  <td class="px-6 py-4">
                    <Link
                      :href="route('admin.appointments.show', { appointment: appointment.id })"
                      class="inline-flex items-center gap-1 font-semibold text-primary hover:text-primary-hover hover:underline"
                    >
                      <span>{{ appointment.bookingCode }}</span>
                      <ArrowUpRight class="h-3 w-3" />
                    </Link>
                    <div class="text-xs text-on-surface-variant mt-0.5">
                      {{ appointment.title ?? appointment.skillName ?? "-" }}
                    </div>
                  </td>

                  <!-- Parties -->
                  <td class="px-6 py-4">
                    <div class="text-on-surface font-medium">{{ appointment.userName ?? "-" }}</div>
                    <div class="text-xs text-on-surface-variant mt-0.5">Expert: {{ appointment.expertName ?? "-" }}</div>
                  </td>

                  <!-- Schedule -->
                  <td class="px-6 py-4">
                    <div class="inline-flex items-center gap-1.5 text-on-surface">
                      <Calendar class="h-3.5 w-3.5 text-on-surface-variant" />
                      <span>{{ appointment.appointmentDate ?? "-" }}</span>
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5 ml-5">
                      {{ appointment.startTime ?? "-" }} - {{ appointment.endTime ?? "-" }}
                    </div>
                  </td>

                  <!-- Status -->
                  <td class="px-6 py-4">
                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', statusClasses(appointment.status)]">
                      {{ appointment.statusLabel ?? appointment.status }}
                    </span>
                  </td>

                  <!-- Payment -->
                  <td class="px-6 py-4">
                    <div class="font-semibold text-on-surface">
                      {{ formatCurrency(appointment.price, appointment.currency) }}
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5">
                      Status: {{ appointment.paymentStatus ?? "-" }}
                    </div>
                  </td>
                </tr>
                <tr v-if="props.appointments.data.length === 0">
                  <td colspan="5" class="px-6 py-12 text-center text-on-surface-variant">
                    Tidak ada konsultasi ditemukan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <DataTablePagination
            v-if="props.appointments.last_page > 1"
            :current-page="props.appointments.current_page"
            :last-page="props.appointments.last_page"
            :per-page="props.appointments.per_page"
            :total="props.appointments.total"
            :previous-page-url="props.appointments.prev_page_url"
            :next-page-url="props.appointments.next_page_url"
            item-label="konsultasi"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
