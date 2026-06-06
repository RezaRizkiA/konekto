<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Calendar, CreditCard, Eye, Video } from "lucide-vue-next";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingListItem } from "@/types";

interface Props {
  booking: BookingListItem;
}

const props = defineProps<Props>();
</script>

<template>
  <article class="grid gap-5 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm transition-colors hover:border-primary/50 lg:grid-cols-[minmax(0,1fr)_minmax(15rem,0.75fr)_minmax(13rem,0.55fr)_auto] lg:items-center">
    <div class="flex min-w-0 items-center gap-4">
      <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-primary">
        <img
          v-if="props.booking.expert.avatar"
          :src="props.booking.expert.avatar"
          :alt="props.booking.expert.name ?? 'Expert Konekto'"
          class="h-full w-full object-cover" />
        <span v-else class="text-xl font-black">
          {{ (props.booking.expert.name ?? 'K').charAt(0).toUpperCase() }}
        </span>
      </div>

      <div class="min-w-0">
        <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">{{ props.booking.code }}</p>
        <h2 class="mt-1 truncate text-xl font-black text-primary" :title="props.booking.expert.name ?? ''">
          {{ props.booking.expert.name ?? "Expert Konekto" }}
        </h2>
        <p class="mt-1 truncate text-sm font-semibold uppercase tracking-widest text-on-surface-variant" :title="props.booking.title">
          {{ props.booking.title }}
        </p>
      </div>
    </div>

    <div class="flex min-w-0 items-start gap-3">
      <Calendar class="mt-0.5 h-5 w-5 shrink-0 text-on-surface-variant" />
      <div class="min-w-0">
        <p class="text-xs font-semibold text-on-surface-variant">Tanggal & waktu</p>
        <p class="mt-1 text-base font-black text-primary">
          {{ props.booking.dateLabel }} • {{ props.booking.timeRange }}
        </p>
        <p class="text-sm font-bold text-on-surface-variant">{{ props.booking.timezoneLabel }}</p>
      </div>
    </div>

    <div class="flex flex-wrap gap-2 lg:flex-col lg:items-start">
      <BookingStatusPill :status="props.booking.status" :label="props.booking.statusLabel" />
      <BookingStatusPill
        v-if="props.booking.paymentStatusLabel"
        :status="props.booking.paymentStatus"
        :label="props.booking.paymentStatusLabel"
        kind="payment" />
    </div>

    <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
      <Link
        v-if="props.booking.canContinuePayment"
        :href="props.booking.checkoutUrl"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
        <CreditCard class="h-4 w-4" />
        Lanjut Bayar
      </Link>

      <a
        v-if="props.booking.canJoinMeeting"
        :href="props.booking.meetingLink ?? '#'"
        target="_blank"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
        <Video class="h-4 w-4" />
        Join Meeting
      </a>

      <Link
        :href="props.booking.showUrl"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-black text-primary transition-colors hover:border-primary hover:bg-surface-container-low">
        <Eye class="h-4 w-4" />
        Lihat Detail
      </Link>
    </div>
  </article>
</template>
