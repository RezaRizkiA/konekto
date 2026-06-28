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

interface AppointmentRow {
  id: number;
  bookingCode: string;
  title: string | null;
  userName: string | null;
  expertName: string | null;
  skillName: string | null;
  appointmentDate: string | null;
  startTime: string | null;
  endTime: string | null;
  statusLabel: string | null;
  price: number;
  currency: string;
  paymentStatus: string | null;
}

const props = defineProps<{
  appointments: Pagination<AppointmentRow>;
  filters: {
    search: string | null;
    status: string | null;
    from: string | null;
    to: string | null;
  };
  statusOptions: Option[];
}>();

const formatCurrency = (value: number, currency: string): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);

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
</script>

<template>
  <Head title="Consultations" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Consultations</h1>
          <p class="text-sm text-gray-500">Kelola seluruh data konsultasi dan lifecycle appointment.</p>
        </div>

        <form class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow-sm md:grid-cols-5" @change="applyFilters">
          <input name="search" :value="props.filters.search ?? ''" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Cari user, expert, atau judul" />
          <select name="status" :value="props.filters.status ?? ''" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status</option>
            <option v-for="option in props.statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
          <input name="from" type="date" :value="props.filters.from ?? ''" class="rounded-lg border-gray-300 text-sm" />
          <input name="to" type="date" :value="props.filters.to ?? ''" class="rounded-lg border-gray-300 text-sm" />
        </form>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Booking</th>
                <th class="px-4 py-3">Parties</th>
                <th class="px-4 py-3">Schedule</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Payment</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="appointment in props.appointments.data" :key="appointment.id">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">{{ appointment.bookingCode }}</div>
                  <div class="text-gray-500">{{ appointment.title ?? appointment.skillName ?? "-" }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                  <div>{{ appointment.userName ?? "-" }}</div>
                  <div class="text-gray-500">{{ appointment.expertName ?? "-" }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.appointmentDate ?? "-" }} · {{ appointment.startTime ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ appointment.statusLabel ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">
                  <div>{{ formatCurrency(appointment.price, appointment.currency) }}</div>
                  <div class="text-gray-500">{{ appointment.paymentStatus ?? "-" }}</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
