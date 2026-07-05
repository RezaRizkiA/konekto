<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router, Link } from "@inertiajs/vue3";
import { Search, CreditCard, RefreshCw, CalendarDays, ArrowUpRight } from "lucide-vue-next";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";

interface Option {
  value: string;
  label: string;
}

interface TransactionRow {
  id: number;
  appointmentId: number;
  appointmentTitle: string | null;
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

interface Props {
  transactions: {
    data: TransactionRow[];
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
  if (["paid", "success", "settlement"].includes(s)) {
    return "bg-success/10 text-success border border-success/20";
  }
  if (["pending", "waiting"].includes(s)) {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  if (["expired", "failed", "refunded", "cancelled"].includes(s)) {
    return "bg-error/10 text-error border border-error/20";
  }
  return "bg-primary/10 text-primary border border-primary/20";
};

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

const resetFilters = (): void => {
  router.get(route("admin.transactions.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Admin Transactions" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Transactions</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Monitor transaksi pembayaran dan revenue konsultasi.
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
                placeholder="Cari user name, email, atau ID transaksi..."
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
                  <th class="px-6 py-4">Transaction</th>
                  <th class="px-6 py-4">Parties</th>
                  <th class="px-6 py-4">Amount</th>
                  <th class="px-6 py-4">Fees & Earning</th>
                  <th class="px-6 py-4">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/60">
                <tr
                  v-for="transaction in props.transactions.data"
                  :key="transaction.id"
                  class="transition-colors hover:bg-surface-container-lowest"
                >
                  <!-- Transaction ID -->
                  <td class="px-6 py-4">
                    <div class="inline-flex items-center gap-1.5 font-semibold text-on-surface">
                      <CreditCard class="h-4 w-4 text-primary" />
                      <span>#{{ transaction.id }}</span>
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5 inline-flex items-center gap-1 flex-wrap">
                      <span>Booking</span>
                      <Link
                        :href="route('admin.appointments.show', { appointment: transaction.appointmentId })"
                        class="text-primary hover:text-primary-hover hover:underline inline-flex items-center gap-0.5 font-medium"
                      >
                        <span>#{{ transaction.appointmentId }}</span>
                        <ArrowUpRight class="h-2.5 w-2.5" />
                      </Link>
                      <span>· {{ transaction.appointmentTitle ?? "-" }}</span>
                    </div>
                  </td>

                  <!-- Parties -->
                  <td class="px-6 py-4">
                    <div class="text-on-surface font-medium">{{ transaction.userName ?? "-" }}</div>
                    <div class="text-xs text-on-surface-variant mt-0.5">Expert: {{ transaction.expertName ?? "-" }}</div>
                  </td>

                  <!-- Amount -->
                  <td class="px-6 py-4 font-semibold text-on-surface">
                    {{ formatCurrency(transaction.amount, transaction.currency) }}
                  </td>

                  <!-- Fees and Earnings -->
                  <td class="px-6 py-4">
                    <div class="text-xs text-on-surface-variant">
                      Platform Fee: <span class="font-medium text-on-surface">{{ formatCurrency(transaction.platformFeeAmount, transaction.currency) }}</span>
                    </div>
                    <div class="text-xs text-on-surface-variant mt-0.5">
                      Expert Share: <span class="font-medium text-success">{{ formatCurrency(transaction.expertEarning, transaction.currency) }}</span>
                    </div>
                  </td>

                  <!-- Status -->
                  <td class="px-6 py-4">
                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', statusClasses(transaction.paymentStatus ?? '')]">
                      {{ transaction.paymentStatus ?? "-" }}
                    </span>
                    <div class="text-xs text-on-surface-variant mt-1 inline-flex items-center gap-1 ml-2">
                      <CalendarDays class="h-3 w-3" />
                      <span>{{ transaction.paidAt ?? transaction.createdAt ?? "-" }}</span>
                    </div>
                  </td>
                </tr>
                <tr v-if="props.transactions.data.length === 0">
                  <td colspan="5" class="px-6 py-12 text-center text-on-surface-variant">
                    Tidak ada transaksi ditemukan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <DataTablePagination
            v-if="props.transactions.last_page > 1"
            :current-page="props.transactions.current_page"
            :last-page="props.transactions.last_page"
            :per-page="props.transactions.per_page"
            :total="props.transactions.total"
            :previous-page-url="props.transactions.prev_page_url"
            :next-page-url="props.transactions.next_page_url"
            item-label="transaksi"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
