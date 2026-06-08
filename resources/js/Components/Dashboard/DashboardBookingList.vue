<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ChevronRight, Clock } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingListItem } from "@/types";

interface Props {
  bookings: BookingListItem[];
}

defineProps<Props>();
const { t } = useI18n();
</script>

<template>
  <div class="space-y-4">
    <article
      v-for="booking in bookings"
      :key="booking.id"
      class="group grid gap-4 rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm transition-colors hover:border-primary/50 sm:grid-cols-[5.25rem_minmax(0,1fr)_auto] sm:items-center">
      <div class="flex h-20 w-20 shrink-0 flex-col items-center justify-center rounded-md border border-outline-variant bg-surface-container text-center">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-on-surface-variant">
          {{ booking.dateParts.month }}
        </span>
        <span class="text-2xl font-medium leading-none text-on-surface">
          {{ booking.dateParts.day }}
        </span>
        <span class="mt-1 text-[10px] font-medium text-on-surface-variant">
          {{ booking.dateParts.year }}
        </span>
      </div>

      <div class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(9rem,0.42fr)_minmax(8.5rem,0.45fr)] lg:items-center">
        <div class="min-w-0">
          <p class="text-sm font-medium text-primary">{{ booking.code }}</p>
          <p
            class="mt-2 truncate text-base text-on-surface"
            :title="`${booking.title} • ${booking.expert.name ?? t('dashboard.bookingList.unknownExpert')}`">
            {{ booking.title }} <span class="text-on-surface-variant">•</span>
            <span class="font-semibold">{{ booking.expert.name ?? t("dashboard.bookingList.unknownExpert") }}</span>
          </p>
        </div>

        <div class="flex min-w-0 items-center gap-2 text-sm text-on-surface">
          <Clock class="h-4 w-4 shrink-0 text-on-surface-variant" />
          <p class="truncate" :title="booking.timeRange">
            {{ booking.timeRange }}
          </p>
        </div>

        <div class="flex flex-wrap gap-2 lg:flex-col lg:items-start">
          <BookingStatusPill
            v-if="booking.paymentStatusLabel"
            :status="booking.paymentStatus"
            :label="booking.paymentStatusLabel"
            kind="payment" />
          <BookingStatusPill :status="booking.status" :label="booking.statusLabel" />
        </div>
      </div>

      <Link :href="booking.showUrl" class="hidden sm:block">
        <ChevronRight class="h-5 w-5 text-on-surface-variant transition-transform group-hover:translate-x-1 group-hover:text-primary" />
      </Link>
    </article>

    <div
      v-if="bookings.length === 0"
      class="rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest p-6 text-sm font-semibold text-on-surface-variant">
      {{ t("dashboard.empty.recentBookings") }}
    </div>
  </div>
</template>
