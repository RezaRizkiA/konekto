<script setup lang="ts">
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import {
  Banknote,
  Clock,
  CreditCard,
  ExternalLink,
  Receipt,
  ArrowUpRight,
  TrendingUp
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { PageProps, User } from "@/types";

interface PayoutItem {
  id: number;
  bank_name: string | null;
  account_masked: string | null;
  gross_amount: number;
  platform_fee: number;
  net_amount: number;
  total_transactions: number;
  status: "pending" | "completed" | "failed";
  processed_at: string | null;
  created_at: string;
  receipt_url: string | null;
}

interface PaginatedPayouts {
  current_page: number;
  data: PayoutItem[];
  first_page_url: string;
  from: number;
  last_page: number;
  last_page_url: string;
  links: any[];
  next_page_url: string | null;
  path: string;
  per_page: number;
  prev_page_url: string | null;
  to: number;
  total: number;
}

interface PayoutStats {
  total_payouts: number;
  total_earned: number;
  pending_amount: number;
}

const props = defineProps<{
  payouts: PaginatedPayouts;
  stats: PayoutStats;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(value);
};
</script>

<template>
  <Head title="Riwayat Pencairan Dana" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-6xl mx-auto">
      <!-- Header -->
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          Keuangan & Payout
        </p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
          Riwayat Pencairan Dana
        </h1>
        <p class="mt-1.5 text-sm text-on-surface-variant max-w-2xl leading-relaxed">
          Pantau semua transaksi penarikan dana dari pendapatan konsultasi Anda ke rekening bank terdaftar.
        </p>
      </div>

      <!-- Stats row -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Stat card 1 -->
        <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm flex items-start justify-between">
          <div class="space-y-2">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">
              Total Pendapatan Bersih
            </p>
            <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
              {{ formatCurrency(stats.total_earned) }}
            </h3>
            <p class="text-[11px] text-on-surface-variant flex items-center gap-1">
              <TrendingUp class="h-3 w-3" /> Dana yang sukses dicairkan ke rekening
            </p>
          </div>
          <div class="h-12 w-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center">
            <ArrowUpRight class="h-6 w-6" />
          </div>
        </div>

        <!-- Stat card 2 -->
        <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm flex items-start justify-between">
          <div class="space-y-2">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">
              Pencairan Tertunda
            </p>
            <h3 class="text-2xl font-bold text-amber-600 dark:text-amber-400">
              {{ formatCurrency(stats.pending_amount) }}
            </h3>
            <p class="text-[11px] text-on-surface-variant">
              Sedang dalam proses verifikasi & transfer
            </p>
          </div>
          <div class="h-12 w-12 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 flex items-center justify-center">
            <Clock class="h-6 w-6" />
          </div>
        </div>

        <!-- Stat card 3 -->
        <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm flex items-start justify-between">
          <div class="space-y-2">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">
              Frekuensi Pencairan
            </p>
            <h3 class="text-2xl font-bold text-primary">
              {{ stats.total_payouts }} Kali
            </h3>
            <p class="text-[11px] text-on-surface-variant">
              Total penarikan dana terhitung sukses
            </p>
          </div>
          <div class="h-12 w-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
            <CreditCard class="h-6 w-6" />
          </div>
        </div>
      </div>

      <!-- Payouts table card -->
      <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-outline-variant bg-surface-container-low/30">
          <h2 class="text-base font-bold text-on-surface flex items-center gap-2">
            <Banknote class="h-5 w-5 text-primary" />
            Daftar Transaksi Pencairan
          </h2>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-sm">
            <thead>
              <tr class="border-b border-outline-variant bg-surface-container-low/20 text-on-surface-variant font-bold text-xs uppercase tracking-wider">
                <th class="px-6 py-4">Tanggal Request</th>
                <th class="px-6 py-4">Rekening Tujuan</th>
                <th class="px-6 py-4 text-right">Nominal Kotor</th>
                <th class="px-6 py-4 text-right">Potongan Platform</th>
                <th class="px-6 py-4 text-right">Net Diterima</th>
                <th class="px-6 py-4 text-center">Status</th>
                <th class="px-6 py-4">Diproses Pada</th>
                <th class="px-6 py-4 text-center">Bukti</th>
              </tr>
            </thead>
            <tbody>
              <!-- Empty state -->
              <tr v-if="payouts.data.length === 0">
                <td colspan="8" class="text-center py-12 px-6">
                  <div class="flex flex-col items-center justify-center">
                    <Receipt class="h-10 w-10 text-on-surface-variant/40" />
                    <p class="mt-3 text-sm font-bold text-on-surface">Belum ada riwayat transaksi</p>
                    <p class="mt-1 text-xs text-on-surface-variant">Transaksi penarikan dana Anda akan dicatat di sini.</p>
                  </div>
                </td>
              </tr>

              <!-- Items -->
              <tr 
                v-for="payout in payouts.data" 
                :key="payout.id" 
                class="border-b border-outline-variant/60 hover:bg-surface-container-low/20 transition-colors">
                <td class="px-6 py-4 font-medium whitespace-nowrap text-on-surface">
                  {{ payout.created_at }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="block font-semibold text-on-surface text-xs leading-none">
                    {{ payout.bank_name ?? 'N/A' }}
                  </span>
                  <span class="block text-[11px] text-on-surface-variant font-mono mt-1 leading-none">
                    {{ payout.account_masked ?? 'N/A' }}
                  </span>
                </td>
                <td class="px-6 py-4 text-right whitespace-nowrap font-mono text-xs text-on-surface">
                  {{ formatCurrency(payout.gross_amount) }}
                </td>
                <td class="px-6 py-4 text-right whitespace-nowrap font-mono text-xs text-on-surface-variant">
                  -{{ formatCurrency(payout.platform_fee) }}
                </td>
                <td class="px-6 py-4 text-right whitespace-nowrap font-semibold font-mono text-xs text-primary">
                  {{ formatCurrency(payout.net_amount) }}
                </td>
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <span
                    v-if="payout.status === 'completed'"
                    class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-0.5 text-xs font-bold text-emerald-600 border border-emerald-200 dark:border-emerald-800">
                    Selesai
                  </span>
                  <span
                    v-else-if="payout.status === 'pending'"
                    class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/40 px-2.5 py-0.5 text-xs font-bold text-amber-600 border border-amber-200 dark:border-amber-800">
                    Diproses
                  </span>
                  <span
                    v-else
                    class="inline-flex items-center rounded-full bg-red-50 dark:bg-red-950/40 px-2.5 py-0.5 text-xs font-bold text-red-600 border border-red-200 dark:border-red-800">
                    Gagal
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-on-surface-variant text-xs">
                  {{ payout.processed_at ?? '-' }}
                </td>
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <a
                    v-if="payout.receipt_url"
                    :href="payout.receipt_url"
                    target="_blank"
                    class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-tertiary transition-colors"
                    title="Unduh Tanda Terima">
                    <ExternalLink class="h-4 w-4" />
                  </a>
                  <span v-else class="text-on-surface-variant/40 text-xs">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Table pagination -->
        <div v-if="payouts.total > 0" class="border-t border-outline-variant bg-surface-container-low/10">
          <DataTablePagination
            :currentPage="payouts.current_page"
            :lastPage="payouts.last_page"
            :perPage="payouts.per_page"
            :total="payouts.total"
            :previousPageUrl="payouts.prev_page_url"
            :nextPageUrl="payouts.next_page_url"
            itemLabel="pencairan" />
        </div>
      </div>
    </div>
  </DashboardShell>
</template>
