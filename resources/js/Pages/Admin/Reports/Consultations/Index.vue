<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";

interface Pagination<T> {
  data: T[];
}

interface Option {
  value: string;
  label: string;
}

interface Summary {
  totalConsultations: number;
  completedConsultations: number;
  paidTransactions: number;
  grossRevenue: number;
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
  price: number;
  currency: string;
  paymentStatus: string | null;
}

const props = defineProps<{
  appointments: Pagination<AppointmentRow>;
  summary: Summary;
  filters: {
    search: string | null;
    status: string | null;
    from: string | null;
    to: string | null;
  };
  statusOptions: Option[];
}>();

const formatCurrency = (value: number): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);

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

const printReport = (): void => {
  window.print();
};
</script>

<template>
  <Head title="Consultation Report" />

  <AdminLayout>
    <div class="py-6 print:bg-white">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Consultation Report</h1>
            <p class="text-sm text-gray-500">Laporan data konsultasi berdasarkan filter operasional.</p>
          </div>
          <button type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white print:hidden" @click="printReport">
            Cetak laporan
          </button>
        </div>

        <form class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow-sm print:hidden md:grid-cols-5" @change="applyFilters">
          <input name="search" :value="props.filters.search ?? ''" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Cari konsultasi" />
          <select name="status" :value="props.filters.status ?? ''" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status</option>
            <option v-for="option in props.statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
          <input name="from" type="date" :value="props.filters.from ?? ''" class="rounded-lg border-gray-300 text-sm" />
          <input name="to" type="date" :value="props.filters.to ?? ''" class="rounded-lg border-gray-300 text-sm" />
        </form>

        <div class="mb-4 grid gap-4 md:grid-cols-4">
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Total konsultasi</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.summary.totalConsultations }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Selesai</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.summary.completedConsultations }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Transaksi paid</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.summary.paidTransactions }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Gross revenue</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ formatCurrency(props.summary.grossRevenue) }}</p>
          </div>
        </div>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Booking</th>
                <th class="px-4 py-3">Klien</th>
                <th class="px-4 py-3">Konsultan</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Pembayaran</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="appointment in props.appointments.data" :key="appointment.id">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">{{ appointment.bookingCode }}</div>
                  <div class="text-gray-500">{{ appointment.skillName ?? appointment.title ?? "-" }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.userName ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.expertName ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.appointmentDate ?? "-" }} {{ appointment.startTime ?? "" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.statusLabel ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.paymentStatus ?? "-" }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
