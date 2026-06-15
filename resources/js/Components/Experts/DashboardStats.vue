<script setup lang="ts">
import { computed } from "vue";
import type { Component } from "vue";
import { Banknote, CalendarCheck, CheckCircle2, ClipboardList } from "lucide-vue-next";
import type {
  ExpertDashboardEarningsSummary,
  ExpertDashboardMoney,
  ExpertDashboardStats,
} from "@/types/expert-dashboard";

interface StatCard {
  id: string;
  label: string;
  value: string;
  helper: string;
  icon: Component;
  tone: "warning" | "primary" | "success";
}

const props = defineProps<{
  stats: ExpertDashboardStats;
  earningsSummary: ExpertDashboardEarningsSummary;
}>();

const formatCurrency = (value: ExpertDashboardMoney): string => {
  const numericValue =
    typeof value === "string" ? Number.parseFloat(value) : value;

  if (!numericValue) {
    return "Rp 0";
  }

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(numericValue);
};

const iconClasses = (tone: StatCard["tone"]): string => {
  const classes = {
    warning: "bg-warning/10 text-warning",
    primary: "bg-primary/10 text-primary",
    success: "bg-success/10 text-success",
  };

  return classes[tone];
};

const statCards = computed<StatCard[]>(() => [
  {
    id: "pending",
    label: "Request Masuk",
    value: String(props.stats.pending_requests),
    helper: "Menunggu konfirmasi expert",
    icon: ClipboardList,
    tone: props.stats.pending_requests > 0 ? "warning" : "success",
  },
  {
    id: "today",
    label: "Jadwal Hari Ini",
    value: String(props.stats.today_appointments),
    helper: "Sesi terkonfirmasi atau berlangsung",
    icon: CalendarCheck,
    tone: "primary",
  },
  {
    id: "completed",
    label: "Selesai Bulan Ini",
    value: String(props.stats.month_completed),
    helper: "Konsultasi selesai bulan berjalan",
    icon: CheckCircle2,
    tone: "success",
  },
  {
    id: "earnings",
    label: "Pendapatan Bulan Ini",
    value: formatCurrency(props.stats.month_earnings),
    helper: `Pending payout: ${formatCurrency(props.earningsSummary.pending_balance)}`,
    icon: Banknote,
    tone: "primary",
  },
]);
</script>

<template>
  <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
    <article
      v-for="card in statCards"
      :key="card.id"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
      <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
          <p class="text-sm font-medium text-on-surface-variant">
            {{ card.label }}
          </p>
          <p class="mt-2 truncate text-2xl font-semibold text-on-surface">
            {{ card.value }}
          </p>
        </div>
        <span
          :class="[
            'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg',
            iconClasses(card.tone),
          ]">
          <component :is="card.icon" class="h-5 w-5" />
        </span>
      </div>
      <p class="mt-3 text-xs leading-5 text-on-surface-variant">
        {{ card.helper }}
      </p>
    </article>
  </div>
</template>
