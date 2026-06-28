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

interface TransactionRow {
  id: number;
  appointmentId: number;
  userName: string | null;
  expertName: string | null;
  amount: number;
  platformFeeAmount: number;
  expertEarning: number;
  currency: string;
  paymentStatus: string | null;
  paymentGateway: string | null;
  paidAt: string | null;
  createdAt: string | null;
}

const props = defineProps<{
  transactions: Pagination<TransactionRow>;
  filters: {
    search: string | null;
    status: string | null;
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

  router.get(route("admin.transactions.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Transactions" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Transactions</h1>
          <p class="text-sm text-gray-500">Monitor transaksi pembayaran dan revenue konsultasi.</p>
        </div>

        <form class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow-sm md:grid-cols-3" @change="applyFilters">
          <input name="search" :value="props.filters.search ?? ''" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Cari user atau ID transaksi" />
          <select name="status" :value="props.filters.status ?? ''" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status</option>
            <option v-for="option in props.statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </form>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Transaction</th>
                <th class="px-4 py-3">Parties</th>
                <th class="px-4 py-3">Amount</th>
                <th class="px-4 py-3">Fee</th>
                <th class="px-4 py-3">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="transaction in props.transactions.data" :key="transaction.id">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">#{{ transaction.id }}</div>
                  <div class="text-gray-500">Booking #{{ transaction.appointmentId }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                  <div>{{ transaction.userName ?? "-" }}</div>
                  <div class="text-gray-500">{{ transaction.expertName ?? "-" }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ formatCurrency(transaction.amount, transaction.currency) }}</td>
                <td class="px-4 py-3 text-gray-700">
                  <div>Platform {{ formatCurrency(transaction.platformFeeAmount, transaction.currency) }}</div>
                  <div class="text-gray-500">Expert {{ formatCurrency(transaction.expertEarning, transaction.currency) }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                  <div>{{ transaction.paymentStatus ?? "-" }}</div>
                  <div class="text-gray-500">{{ transaction.paidAt ?? transaction.createdAt ?? "-" }}</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
