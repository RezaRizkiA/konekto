<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Calendar, CheckCircle2, Headphones, MessageCircle } from "lucide-vue-next";
import BookingPaymentSummary from "@/Components/Bookings/BookingPaymentSummary.vue";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  actionRequiredTitle: string;
  actionRequiredMessage: string;
  canUseAppointmentChat: boolean;
  canContactSupport: boolean;
  isSubmittingWorkflow: boolean;
  appointmentChatHref: string;
  supportHref: string;
}>();

const emit = defineEmits<{
  "contact-support": [type?: string];
}>();
</script>

<template>
  <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
        Action Required
      </p>
      <h2 class="mt-2 text-2xl font-semibold text-on-surface">
        {{ props.actionRequiredTitle }}
      </h2>
      <p class="mt-2 max-w-3xl text-sm leading-6 text-on-surface-variant">
        {{ props.actionRequiredMessage }}
      </p>

      <div class="mt-6 grid gap-3 md:grid-cols-3">
        <article class="rounded-lg bg-surface-container-low p-4">
          <div class="flex items-center gap-2 text-sm font-semibold text-on-surface">
            <CheckCircle2 :class="['h-5 w-5', props.canUseAppointmentChat ? 'text-success' : 'text-on-surface-variant']" />
            {{ props.canUseAppointmentChat ? "Pembayaran Berhasil" : "Menunggu Pembayaran" }}
          </div>
          <p class="mt-2 text-xs leading-5 text-on-surface-variant">
            {{ props.canUseAppointmentChat ? "Booking ini sudah masuk alur sesi karena transaksi paid." : "Chat dan konfirmasi expert aktif setelah transaksi paid." }}
          </p>
        </article>

        <article class="rounded-lg bg-surface-container-low p-4">
          <div class="flex items-center gap-2 text-sm font-semibold text-on-surface">
            <MessageCircle class="h-5 w-5 text-primary" />
            Chat Expert
          </div>
          <p class="mt-2 text-xs leading-5 text-on-surface-variant">
            Gunakan chat untuk konfirmasi, konteks sesi, atau koordinasi awal.
          </p>
          <a
            v-if="props.canUseAppointmentChat"
            :href="props.appointmentChatHref"
            class="mt-3 inline-flex text-xs font-semibold text-primary">
            Buka chat
          </a>
          <p
            v-else
            class="mt-3 text-xs font-semibold text-on-surface-variant">
            Aktif setelah paid
          </p>
        </article>

        <article
          :class="[
            'rounded-lg p-4',
            ['urgent_h1', 'overdue'].includes(props.booking.expertResponseState) ? 'bg-error-container text-on-error-container' : 'bg-surface-container-low',
          ]">
          <div class="flex items-center gap-2 text-sm font-semibold">
            <Headphones class="h-5 w-5" />
            Support Escalation
          </div>
          <p class="mt-2 text-xs leading-5">
            Eskalasi tersedia saat expert belum merespons menjelang jadwal.
          </p>
          <a
            :href="props.supportHref"
            :class="[
              'mt-3 inline-flex text-xs font-semibold',
              props.canContactSupport ? 'text-primary' : 'pointer-events-none text-on-surface-variant',
            ]"
            @click.prevent="emit('contact-support', props.booking.expertResponseState === 'overdue' ? 'expert_no_response' : 'manual_support')">
            {{ props.isSubmittingWorkflow ? "Memproses" : props.canContactSupport ? "Hubungi support" : "Tidak tersedia" }}
          </a>
        </article>
      </div>
    </section>

    <aside class="space-y-6">
      <BookingSessionSummary :booking="props.booking" />
      <BookingPaymentSummary :booking="props.booking" />

      <Link
        v-if="props.booking.canContinuePayment"
        :href="route('bookings.checkout', { appointment: props.booking.id })"
        class="flex min-h-12 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
        <Calendar class="h-5 w-5" />
        Lanjutkan Pembayaran
      </Link>
    </aside>
  </div>
</template>
