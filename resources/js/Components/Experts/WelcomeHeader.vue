<script setup lang="ts">
import { BadgeCheck, CircleDot, MessageSquareText, Star, Wallet } from "lucide-vue-next";
import { computed } from "vue";
import type { Component } from "vue";

interface Expert {
  name: string;
  avatar: string | null;
  hourly_rate: number | null;
  rating: number | string | null;
  total_reviews: number;
  isTrusted: boolean;
  status: string | null;
  statusLabel: string;
}

interface Stats {
  total_completed: number;
  rating: number | string | null;
}

interface HeaderStat {
  id: string;
  label: string;
  value: string;
  detail?: string;
  icon: Component;
}

const props = defineProps<{
  expert: Expert;
  stats: Stats;
}>();

const formatPrice = (price: number | null): string => {
  if (!price) {
    return "Rp 0";
  }

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(price);
};

const formatRating = (rating: number | string | null): string => {
  if (rating === null || rating === undefined) {
    return "-";
  }

  const num = typeof rating === "string" ? parseFloat(rating) : rating;

  return Number.isNaN(num) ? "-" : num.toFixed(1);
};

const statusBadgeClasses = (status: string | null): string => {
  const classes: Record<string, string> = {
    approved: "border-success/35 bg-success/10 text-success",
    pending: "border-warning/45 bg-warning/10 text-warning",
    rejected: "border-error/35 bg-error/10 text-error",
    suspended: "border-warning/45 bg-warning/10 text-warning",
  };

  return classes[status ?? ""] ?? "border-outline-variant bg-surface-container text-on-surface-variant";
};

const headerStats = computed<HeaderStat[]>(() => [
  {
    id: "rate",
    label: "Tarif/Jam",
    value: formatPrice(props.expert.hourly_rate),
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
        <span
          :class="[
            'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold',
            statusBadgeClasses(props.expert.status),
          ]">
          <CircleDot class="h-3.5 w-3.5" />
          {{ props.expert.statusLabel }}
        </span>
        <span
          v-if="props.expert.isTrusted"
          class="inline-flex items-center gap-2 rounded-full border border-primary/25 bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary">
          <BadgeCheck class="h-3.5 w-3.5" />
          Trusted Expert
        </span>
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
