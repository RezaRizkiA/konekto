<script setup lang="ts">
import { BadgeCheck, MessageSquareText, Star, Wallet } from "lucide-vue-next";
import { computed } from "vue";
import type { Component } from "vue";
import { router } from "@inertiajs/vue3";

const disconnectCalendar = () => {
  if (confirm("Apakah Anda yakin ingin memutuskan sinkronisasi Google Calendar?")) {
    router.delete(route("expert.google-calendar.disconnect"), {
      preserveScroll: true,
    });
  }
};
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import type {
  ExpertDashboardMoney,
  ExpertDashboardStats,
  ExpertDashboardSummary,
} from "@/types/expert-dashboard";

interface HeaderStat {
  id: string;
  label: string;
  value: string;
  detail?: string;
  icon: Component;
}

const props = defineProps<{
  expert: ExpertDashboardSummary;
  stats: ExpertDashboardStats;
}>();

const formatPrice = (price: ExpertDashboardMoney): string => {
  const numericValue =
    typeof price === "string" ? Number.parseFloat(price) : price;

  if (!numericValue) {
    return "Rp 0";
  }

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(numericValue);
};

const formatRating = (rating: number | string | null): string => {
  if (rating === null || rating === undefined) {
    return "-";
  }

  const num = typeof rating === "string" ? parseFloat(rating) : rating;

  return Number.isNaN(num) ? "-" : num.toFixed(1);
};

const statusTone = computed<"success" | "warning" | "danger" | "neutral">(() => {
  if (props.expert.status === "approved") {
    return "success";
  }

  if (props.expert.status === "pending" || props.expert.status === "suspended") {
    return "warning";
  }

  if (props.expert.status === "rejected") {
    return "danger";
  }

  return "neutral";
});

const headerStats = computed<HeaderStat[]>(() => [
  {
    id: "rate",
    label: "Mulai dari",
    value: props.expert.starting_package_price === null
      ? "Belum tersedia"
      : formatPrice(props.expert.starting_package_price),
    detail: `${props.expert.active_package_count} paket aktif`,
    icon: Wallet,
  },
  {
    id: "rating",
    label: "Rating",
    value: formatRating(props.stats.rating ?? props.expert.rating),
    detail: `${props.expert.total_reviews} review`,
    icon: Star,
  },
  {
    id: "completed",
    label: "Total Konsultasi",
    value: String(props.stats.total_completed),
    detail: "Sesi selesai",
    icon: MessageSquareText,
  },
]);
</script>

<template>
  <section
    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm md:p-6">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
      <div class="flex min-w-0 items-start gap-4">
        <div
          class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-xl font-bold text-primary md:h-20 md:w-20">
          <img
            v-if="props.expert.avatar"
            :src="props.expert.avatar"
            :alt="props.expert.name"
            class="h-full w-full object-cover" />
          <span v-else>
            {{ props.expert.name.charAt(0).toUpperCase() }}
          </span>
        </div>

        <div class="min-w-0">
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            Expert Dashboard
          </p>
          <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
            Halo, {{ props.expert.name }}!
          </h1>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant md:text-base">
            Selamat datang kembali. Pantau request, jadwal konsultasi, dan performa profil expert Anda.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <DashboardStatusBadge
          :label="props.expert.statusLabel"
          :tone="statusTone" />
        <span
          v-if="props.expert.isTrusted"
          class="inline-flex items-center gap-2 rounded-full border border-primary/25 bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary">
          <BadgeCheck class="h-3.5 w-3.5" />
          Trusted Expert
        </span>

        <!-- Google Calendar Connection Button -->
        <a
          v-if="!props.expert.calendar_connected"
          :href="route('expert.google-calendar.connect')"
          class="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition active:scale-95">
          <span>📅</span> Hubungkan Google Calendar
        </a>
        <div v-else class="flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/30 rounded-full px-3 py-1 text-xs font-bold text-emerald-600 dark:text-emerald-400">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          Calendar Terhubung
          <span class="text-white/20 select-none">|</span>
          <button
            @click="disconnectCalendar"
            class="text-red-500 hover:text-red-700 font-semibold underline transition">
            Putuskan
          </button>
        </div>
      </div>
    </div>

    <div class="mt-6 grid gap-3 border-t border-outline-variant pt-5 sm:grid-cols-3">
      <div
        v-for="item in headerStats"
        :key="item.id"
        class="rounded-lg bg-surface-container-low p-4">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
            <component :is="item.icon" class="h-5 w-5" />
          </span>
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              {{ item.label }}
            </p>
            <p class="mt-1 truncate text-lg font-semibold text-on-surface">
              {{ item.value }}
            </p>
          </div>
        </div>
        <p
          v-if="item.detail"
          class="mt-3 text-xs font-medium text-on-surface-variant">
          {{ item.detail }}
        </p>
      </div>
    </div>
  </section>
</template>
