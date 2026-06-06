<script setup lang="ts">
import { CalendarCheck, FileText } from "lucide-vue-next";
import type { BookingShow } from "@/types";

interface Props {
  booking: BookingShow;
}

const props = defineProps<Props>();
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <h2 class="text-2xl font-black text-primary">Ringkasan Sesi</h2>
    <div class="mt-5 h-px bg-outline-variant"></div>

    <div class="mt-6 flex items-center gap-4">
      <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-primary">
        <img
          v-if="props.booking.expert.avatar"
          :src="props.booking.expert.avatar"
          :alt="props.booking.expert.name ?? 'Expert Konekto'"
          class="h-full w-full object-cover" />
        <div v-else class="flex h-full w-full items-center justify-center text-xl font-black">
          {{ (props.booking.expert.name ?? 'K').charAt(0).toUpperCase() }}
        </div>
      </div>
      <div class="min-w-0">
        <h3 class="truncate text-lg font-black text-primary">{{ props.booking.expert.name ?? "Expert Konekto" }}</h3>
        <p class="mt-1 text-sm font-semibold leading-6 text-on-surface-variant">{{ props.booking.expert.profession ?? "Konekto Expert" }}</p>
      </div>
    </div>

    <div class="mt-7 space-y-5">
      <div class="flex gap-3">
        <CalendarCheck class="mt-1 h-5 w-5 shrink-0 text-primary" />
        <div>
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Tanggal & waktu</p>
          <p class="mt-1 font-bold text-primary">{{ props.booking.formattedDate ?? props.booking.appointmentDate }}</p>
          <p class="mt-1 font-semibold text-on-surface-variant">{{ props.booking.timeStr }}</p>
        </div>
      </div>

      <div class="flex gap-3">
        <FileText class="mt-1 h-5 w-5 shrink-0 text-primary" />
        <div>
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Tipe sesi</p>
          <p class="mt-1 font-bold text-primary">{{ props.booking.packageName }}</p>
          <p class="mt-1 text-sm font-semibold text-on-surface-variant">{{ props.booking.durationLabel }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
