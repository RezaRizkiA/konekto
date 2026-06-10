<script setup lang="ts">
import { Calendar, Video } from "lucide-vue-next";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  countdownLabel: string;
  joinAvailableLabel: string;
  joinMeetingHelper: string;
  isConfirmedSession: boolean;
  canRequestReschedule: boolean;
  canRequestRefund: boolean;
  isSubmittingWorkflow: boolean;
}>();

const emit = defineEmits<{
  reschedule: [];
  refund: [];
}>();
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[24rem_minmax(0,1fr)]">
    <aside class="space-y-4">
      <BookingSessionSummary :booking="props.booking" />

      <a
        v-if="props.booking.canJoinMeeting"
        :href="props.booking.meetingLink ?? '#'"
        target="_blank"
        class="flex min-h-14 items-center justify-center gap-3 rounded-lg bg-primary px-5 py-4 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
        <Video class="h-5 w-5" />
        Join Meeting
      </a>
      <button
        v-else
        type="button"
        disabled
        class="flex min-h-14 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg bg-primary/45 px-5 py-4 text-sm font-semibold text-on-primary shadow-modern-sm">
        <Video class="h-5 w-5" />
        {{ props.isConfirmedSession ? props.joinAvailableLabel : "Join Meeting" }}
      </button>

      <p class="text-center text-sm text-on-surface-variant">{{ props.joinMeetingHelper }}</p>

      <button
        type="button"
        :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
        class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low disabled:cursor-not-allowed disabled:text-on-surface-variant"
        @click="emit('reschedule')">
        <Calendar class="h-5 w-5" />
        Reschedule Session
      </button>

      <button
        v-if="props.canRequestRefund"
        type="button"
        :disabled="props.isSubmittingWorkflow"
        class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-error transition-colors hover:bg-error-container disabled:cursor-not-allowed disabled:text-on-surface-variant"
        @click="emit('refund')">
        Request Refund
      </button>
    </aside>

    <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Session Window</p>
          <h2 class="mt-2 text-2xl font-semibold text-on-surface">Akses Sesi</h2>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Meeting link aktif sesuai window sesi. Gunakan area ini untuk cek readiness sebelum sesi dimulai.
          </p>
        </div>

        <div
          v-if="props.booking.showCountdown"
          class="rounded-lg bg-primary px-5 py-4 text-on-primary">
          <p class="text-xs font-semibold uppercase tracking-widest text-on-primary/75">Countdown</p>
          <p class="mt-1 text-3xl font-semibold tabular-nums">{{ props.countdownLabel }}</p>
        </div>
      </div>

      <dl class="mt-8 grid gap-4 md:grid-cols-2">
        <div class="rounded-lg bg-surface-container-low p-4">
          <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Jadwal</dt>
          <dd class="mt-2 text-base font-semibold text-on-surface">{{ props.booking.formattedDate ?? props.booking.appointmentDate }}</dd>
          <dd class="mt-1 text-sm text-on-surface-variant">{{ props.booking.timeStr }}</dd>
        </div>

        <div class="rounded-lg bg-surface-container-low p-4">
          <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Meeting</dt>
          <dd class="mt-2 text-base font-semibold text-on-surface">{{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}</dd>
          <dd class="mt-1 text-sm text-on-surface-variant">{{ props.joinMeetingHelper }}</dd>
        </div>
      </dl>
    </section>
  </div>
</template>
