<script setup lang="ts">
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingShow } from "@/types";

interface Props {
  booking: BookingShow;
}

const props = defineProps<Props>();
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <h2 class="text-2xl font-semibold text-on-surface">Ringkasan Pembayaran</h2>
    <div class="mt-5 h-px bg-outline-variant"></div>

    <div class="mt-6 space-y-4">
      <div class="flex items-center justify-between gap-4 text-sm">
        <span class="text-on-surface-variant">Harga sesi</span>
        <span class="font-semibold text-on-surface">{{ props.booking.formattedPrice }}</span>
      </div>
      <div class="flex items-center justify-between gap-4 text-sm">
        <span class="text-on-surface-variant">Platform fee</span>
        <span class="font-semibold text-on-surface">{{ props.booking.formattedPlatformFee }}</span>
      </div>
      <div class="flex items-center justify-between gap-4 text-sm">
        <span class="text-on-surface-variant">Biaya payment gateway</span>
        <span class="font-semibold text-on-surface">{{ props.booking.formattedPaymentGatewayFee }}</span>
      </div>
      <div class="flex items-center justify-between gap-4 border-t border-outline-variant pt-4">
        <span class="text-lg font-semibold text-on-surface">Total</span>
        <span class="text-lg font-semibold text-on-surface">{{ props.booking.formattedTotalPayment }}</span>
      </div>
    </div>

    <div class="mt-6 rounded-lg bg-surface-container-low p-4">
      <div class="flex items-center justify-between gap-3">
        <span class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Status</span>
        <BookingStatusPill
          v-if="props.booking.transaction?.paymentStatusLabel"
          :status="props.booking.transaction.paymentStatus"
          :label="props.booking.transaction.paymentStatusLabel"
          kind="payment" />
      </div>
      <div class="mt-4 flex items-center justify-between gap-3 text-sm">
        <span class="text-on-surface-variant">Metode</span>
        <span class="font-semibold text-on-surface">{{ props.booking.transaction?.paymentMethodLabel ?? "Belum dipilih" }}</span>
      </div>
    </div>
  </section>
</template>
