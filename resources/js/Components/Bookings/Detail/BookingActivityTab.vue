<script setup lang="ts">
import { Clock, CreditCard, Headphones, RefreshCw } from "lucide-vue-next";
import type { Component } from "vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
}>();

const activityItems = (): Array<{
  key: string;
  title: string;
  description: string;
  meta: string | null;
  icon: Component;
}> => [
  {
    key: "created",
    title: "Booking dibuat",
    description: props.booking.packageName,
    meta: props.booking.formattedDate,
    icon: Clock,
  },
  {
    key: "payment",
    title: "Status pembayaran",
    description: props.booking.transaction?.paymentStatusLabel ?? "Belum ada transaksi",
    meta: props.booking.transaction?.paymentMethodLabel ?? null,
    icon: CreditCard,
  },
  {
    key: "support",
    title: "Support case",
    description: props.booking.supportCase?.subject ?? "Belum ada case aktif",
    meta: props.booking.supportCase?.createdAtLabel ?? null,
    icon: Headphones,
  },
  {
    key: "reschedule",
    title: "Reschedule",
    description: `${props.booking.rescheduleRequests.length} request`,
    meta: props.booking.rescheduleRequests[0]?.createdAtLabel ?? null,
    icon: RefreshCw,
  },
];
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <h2 class="text-2xl font-semibold text-on-surface">Activity</h2>
    <p class="mt-2 text-sm leading-6 text-on-surface-variant">
      Ringkasan aktivitas booking. Timeline audit lengkap bisa ditambahkan dari backend nanti.
    </p>

    <div class="mt-6 space-y-3">
      <article
        v-for="item in activityItems()"
        :key="item.key"
        class="flex gap-4 rounded-lg bg-surface-container-low p-4">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
          <component
            :is="item.icon"
            class="h-5 w-5" />
        </div>
        <div class="min-w-0">
          <h3 class="font-semibold text-on-surface">{{ item.title }}</h3>
          <p class="mt-1 text-sm text-on-surface-variant">{{ item.description }}</p>
          <p
            v-if="item.meta"
            class="mt-1 text-xs font-medium text-on-surface-variant">
            {{ item.meta }}
          </p>
        </div>
      </article>
    </div>
  </section>
</template>
