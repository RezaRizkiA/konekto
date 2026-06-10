<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  isSyncingPayment: boolean;
}>();
</script>

<template>
  <header class="border-b border-outline-variant pb-6">
    <nav class="mb-4 flex items-center gap-2 text-sm font-medium text-on-surface-variant">
      <Link
        :href="route('bookings.index')"
        class="transition-colors hover:text-primary">
        My Bookings
      </Link>
      <span>/</span>
      <span class="text-on-surface">Details</span>
    </nav>

    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
      <div>
        <h1 class="text-3xl font-semibold tracking-normal text-on-surface md:text-4xl">
          Booking Details
        </h1>
        <p class="mt-2 text-base font-medium text-on-surface-variant">
          ID: {{ props.booking.code }}
        </p>
      </div>

      <div class="flex flex-wrap gap-2">
        <BookingStatusPill
          :status="props.booking.status"
          :label="props.booking.statusLabel" />
        <BookingStatusPill
          v-if="props.booking.transaction?.paymentStatusLabel"
          :status="props.booking.transaction.paymentStatus"
          :label="props.isSyncingPayment ? 'Mengecek pembayaran...' : props.booking.transaction.paymentStatusLabel"
          kind="payment" />
      </div>
    </div>
  </header>
</template>
