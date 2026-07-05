<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import {
  Search,
  Printer,
  Calendar,
  RefreshCw,
  Users,
  FileText,
  CheckCircle2,
  TrendingUp,
  Download,
  Percent,
  Coins
} from "lucide-vue-next";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import InteractiveCharts from "./Components/InteractiveCharts.vue";

interface Option {
  value: string;
  label: string;
}

interface Summary {
  totalConsultations: number;
  completedConsultations: number;
  paidTransactions: number;
  grossRevenue: number;
  netPlatformFee: number;
  expertEarnings: number;
}

interface AppointmentRow {
  id: number;
  bookingCode: string;
  title: string | null;
  userName: string | null;
  expertName: string | null;
  skillName: string | null;
  appointmentDate: string | null;
  startTime: string | null;
  statusLabel: string | null;
  status: string;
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
  summary: Summary;
  trendData: any[];
  topSkills: any[];
  filters: {
    search: string | null;
    status: string | null;
    from: string | null;
    to: string | null;
  };
  statusOptions: Option[];
}

const props = defineProps<Props>();

const formatCurrency = (value: number): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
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

  router.get(route("admin.reports.consultations.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};

const resetFilters = (): void => {
  router.get(route("admin.reports.consultations.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};

const exportPdf = (): void => {
  const params = new URLSearchParams();
  params.append("format", "pdf");
  if (props.filters.search) params.append("search", props.filters.search);
  if (props.filters.status) params.append("status", props.filters.status);
  if (props.filters.from) params.append("from", props.filters.from);
  if (props.filters.to) params.append("to", props.filters.to);
  
  window.location.href = route("admin.reports.consultations.export") + "?" + params.toString();
};

const exportCsv = (): void => {
  const params = new URLSearchParams();
  params.append("format", "csv");
  if (props.filters.search) params.append("search", props.filters.search);
  if (props.filters.status) params.append("status", props.filters.status);
  if (props.filters.from) params.append("from", props.filters.from);
  if (props.filters.to) params.append("to", props.filters.to);
  
  window.location.href = route("admin.reports.consultations.export") + "?" + params.toString();
};

const exportXlsx = (): void => {
  const params = new URLSearchParams();
  params.append("format", "xlsx");
  if (props.filters.search) params.append("search", props.filters.search);
  if (props.filters.status) params.append("status", props.filters.status);
  if (props.filters.from) params.append("from", props.filters.from);
  if (props.filters.to) params.append("to", props.filters.to);
  
  window.location.href = route("admin.reports.consultations.export") + "?" + params.toString();
};
</script>

<template>
  <Head title="Consultation Report" />

  <AdminLayout>
    <div class="py-6 print:bg-white print:py-0">
      <div class="space-y-6">
        <!-- Print-only Metadata Header -->
        <div class="hidden print:flex flex-col gap-2 border-b border-outline-variant pb-4 mb-6">
          <div class="flex justify-between items-center">
            <span class="text-2xl font-black tracking-tight">KONEKTO - LAPORAN KONSULTASI</span>
            <span class="text-xs text-on-surface-variant">Tanggal Cetak: {{ new Date().toLocaleString("id-ID") }}</span>
          </div>
          <div class="grid grid-cols-3 gap-4 text-xs mt-2">
            <div><strong>Periode Laporan:</strong> {{ props.filters.from ? props.filters.from : 'Awal' }} s/d {{ props.filters.to ? props.filters.to : 'Hari Ini' }}</div>
            <div><strong>Status Konsultasi:</strong> {{ props.filters.status ? props.filters.status : 'Semua Status' }}</div>
            <div><strong>Pencarian Kata Kunci:</strong> {{ props.filters.search ? props.filters.search : '-' }}</div>
          </div>
        </div>

        <!-- Header -->
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Laporan Konsultasi</h1>
            <p class="mt-1 text-sm text-on-surface-variant print:hidden">
              Laporan data konsultasi berdasarkan filter operasional.
            </p>
          </div>
          <div class="flex flex-wrap gap-3 print:hidden">
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low cursor-pointer"
              @click="resetFilters"
            >
              <RefreshCw class="h-4 w-4" />
              Reset Filter
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low cursor-pointer"
              @click="exportCsv"
            >
              <Download class="h-4 w-4" />
              Ekspor CSV
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg border border-emerald-600/30 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 px-4 py-2 text-sm font-semibold transition-colors cursor-pointer"
              @click="exportXlsx"
            >
              <Download class="h-4 w-4" />
              Ekspor XLSX
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm cursor-pointer"
              @click="exportPdf"
            >
              <FileText class="h-4 w-4" />
              Ekspor PDF
            </button>
          </div>
        </div>

        <!-- Filter Bar -->
        <div class="mb-6 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm print:hidden">
          <form class="grid gap-4 md:grid-cols-5" @change="applyFilters" @submit.prevent>
            <div class="relative md:col-span-2">
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
              <input
                name="search"
                :value="props.filters.search ?? ''"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                placeholder="Cari kata kunci laporan..."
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

        <!-- Summary Cards -->
        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 print:grid-cols-3">
          <!-- Total Consultations -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Total Konsultasi</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.summary.totalConsultations }}</h3>
            </div>
            <div class="rounded-xl bg-primary/10 p-3 text-primary print:hidden">
              <FileText class="h-6 w-6" />
            </div>
          </div>

          <!-- Completed -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Selesai</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.summary.completedConsultations }}</h3>
            </div>
            <div class="rounded-xl bg-success/10 p-3 text-success print:hidden">
              <CheckCircle2 class="h-6 w-6" />
            </div>
          </div>

          <!-- Paid Transactions -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Transaksi Paid</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.summary.paidTransactions }}</h3>
            </div>
            <div class="rounded-xl bg-warning/10 p-3 text-warning print:hidden">
              <Users class="h-6 w-6" />
            </div>
          </div>

          <!-- Gross Revenue -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Gross Revenue</p>
              <h3 class="mt-2 text-xl font-extrabold text-on-surface">{{ formatCurrency(props.summary.grossRevenue) }}</h3>
            </div>
            <div class="rounded-xl bg-tertiary/10 p-3 text-tertiary print:hidden">
              <TrendingUp class="h-6 w-6" />
            </div>
          </div>

          <!-- Net Platform Fee -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Net Platform Fee</p>
              <h3 class="mt-2 text-xl font-extrabold text-on-surface">{{ formatCurrency(props.summary.netPlatformFee) }}</h3>
            </div>
            <div class="rounded-xl bg-success/10 p-3 text-success print:hidden">
              <Percent class="h-6 w-6" />
            </div>
          </div>

          <!-- Expert Earnings -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Expert Earnings</p>
              <h3 class="mt-2 text-xl font-extrabold text-on-surface">{{ formatCurrency(props.summary.expertEarnings) }}</h3>
            </div>
            <div class="rounded-xl bg-warning/10 p-3 text-warning print:hidden">
              <Coins class="h-6 w-6" />
            </div>
          </div>
        </div>

        <!-- Interactive Charts Component -->
        <div class="mb-6 print:hidden">
          <InteractiveCharts :trend-data="props.trendData" :top-skills="props.topSkills" />
        </div>

        <!-- Table Container -->
        <div class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
              <thead class="bg-surface-container-low text-xs font-semibold uppercase text-on-surface-variant border-b border-outline-variant">
                <tr>
                  <th class="px-6 py-4">Booking</th>
                  <th class="px-6 py-4">Klien</th>
                  <th class="px-6 py-4">Konsultan</th>
                  <th class="px-6 py-4">Tanggal</th>
                  <th class="px-6 py-4">Status</th>
                  <th class="px-6 py-4">Pembayaran</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/60">
                <tr
                  v-for="appointment in props.appointments.data"
                  :key="appointment.id"
                  class="transition-colors hover:bg-surface-container-lowest"
                >
                  <!-- Booking -->
                  <td class="px-6 py-4">
                    <div class="font-semibold text-on-surface">
                      {{ appointment.bookingCode }}
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5">
                      {{ appointment.skillName ?? appointment.title ?? "-" }}
                    </div>
                  </td>

                  <!-- Klien -->
                  <td class="px-6 py-4 text-on-surface font-medium">
                    {{ appointment.userName ?? "-" }}
                  </td>

                  <!-- Konsultan -->
                  <td class="px-6 py-4 text-on-surface font-medium">
                    {{ appointment.expertName ?? "-" }}
                  </td>

                  <!-- Tanggal -->
                  <td class="px-6 py-4">
                    <div class="inline-flex items-center gap-1.5 text-on-surface">
                      <Calendar class="h-3.5 w-3.5 text-on-surface-variant" />
                      <span>{{ appointment.appointmentDate ?? "-" }}</span>
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5 ml-5">
                      {{ appointment.startTime ?? "" }}
                    </div>
                  </td>

                  <!-- Status -->
                  <td class="px-6 py-4">
                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', statusClasses(appointment.status)]">
                      {{ appointment.statusLabel ?? appointment.status }}
                    </span>
                  </td>

                  <!-- Pembayaran -->
                  <td class="px-6 py-4">
                    <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold', statusClasses(appointment.paymentStatus ?? '')]">
                      {{ appointment.paymentStatus ?? "-" }}
                    </span>
                  </td>
                </tr>
                <tr v-if="props.appointments.data.length === 0">
                  <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant">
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
            class="border-t border-outline-variant bg-surface-container-lowest print:hidden"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style>
@media print {
  /* Hide sidebar and topbar headers */
  .fixed.inset-y-0.left-0,
  header.sticky,
  .print\:hidden,
  #chatbot-widget-container,
  .inertia-flash-message {
    display: none !important;
  }
  
  /* Reset padding and background */
  .lg\:pl-80,
  .lg\:pl-20 {
    padding-left: 0 !important;
  }
  
  main {
    min-height: auto !important;
    background: white !important;
    padding: 0 !important;
  }
  
  /* Make sure printing content occupies full width and has high contrast */
  .print\:p-0 {
    padding: 0 !important;
  }
  
  .print\:bg-white {
    background-color: white !important;
  }
  
  .print\:text-black {
    color: black !important;
  }

  .grid {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 16px !important;
  }
  
  /* Table formatting for printing */
  table {
    width: 100% !important;
    border-collapse: collapse !important;
  }
  
  th, td {
    border: 1px solid #d1d5db !important;
    padding: 8px !important;
    color: black !important;
  }
  
  tr {
    page-break-inside: avoid !important;
  }

  .bg-surface-container-lowest,
  .bg-surface-container-low,
  .bg-surface-container {
    background-color: #ffffff !important;
  }

  .border {
    border-color: #9ca3af !important;
  }
}
</style>
