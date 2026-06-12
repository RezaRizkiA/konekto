<script setup lang="ts">
import { ref } from "vue";
import { Calendar, Video } from "lucide-vue-next";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import type { BookingShow } from "@/types";
import type { BookingRescheduleRequestPayload } from "@/composables/bookings/useBookingWorkflow";

const props = defineProps<{
  booking: BookingShow;
  countdownLabel: string;
  joinAvailableLabel: string;
  joinMeetingHelper: string;
  isConfirmedSession: boolean;
  canRequestReschedule: boolean;
  rescheduleDisabledReason: string | null;
  isSubmittingWorkflow: boolean;
  workflowSuccess: string | null;
  workflowError: string | null;
}>();

const emit = defineEmits<{
  "approve-reschedule": [rescheduleRequestId: number];
  "decline-reschedule": [rescheduleRequestId: number, note?: string | null];
  reschedule: [payload: BookingRescheduleRequestPayload];
}>();

const rescheduleReason = ref<string>("");
const requestedAppointmentDate = ref<string>("");
const requestedStartTime = ref<string>("");
const requestedEndTime = ref<string>("");
const latestReschedule = props.booking.rescheduleRequests[0];

const submitReschedule = (): void => {
  emit("reschedule", {
    reason: rescheduleReason.value,
    requested_appointment_date: requestedAppointmentDate.value || null,
    requested_start_time: requestedStartTime.value || null,
    requested_end_time: requestedEndTime.value || null,
  });
};

const declineLatestProposal = (): void => {
  if (!latestReschedule) {
    return;
  }

  const note = window.prompt("Catatan penolakan proposal reschedule:");

  if (note === null) {
    return;
  }

  emit("decline-reschedule", latestReschedule.id, note.trim() || null);
};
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

      <a
        href="#reschedule-session"
        class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low">
        <Calendar class="h-5 w-5" />
        Reschedule Session
      </a>
    </aside>

    <div class="space-y-6">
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

      <section
        id="reschedule-session"
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Reschedule</p>
            <h2 class="mt-2 text-2xl font-semibold text-on-surface">Request reschedule sesi</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
              Ajukan perubahan jadwal untuk ditinjau tim support tanpa mencampur alur outcomes.
            </p>
          </div>
          <span
            v-if="!props.canRequestReschedule"
            class="rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant">
            Tidak tersedia
          </span>
        </div>

        <form
          class="mt-5"
          @submit.prevent="submitReschedule">
          <div class="grid gap-3 sm:grid-cols-3">
            <label class="block text-sm font-medium text-on-surface">
              Tanggal
              <input
                v-model="requestedAppointmentDate"
                type="date"
                :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60" />
            </label>
            <label class="block text-sm font-medium text-on-surface">
              Mulai
              <input
                v-model="requestedStartTime"
                type="time"
                :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60" />
            </label>
            <label class="block text-sm font-medium text-on-surface">
              Selesai
              <input
                v-model="requestedEndTime"
                type="time"
                :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60" />
            </label>
          </div>

          <label class="mt-3 block text-sm font-medium text-on-surface">
            Alasan
            <textarea
              v-model="rescheduleReason"
              required
              minlength="10"
              rows="4"
              :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
              placeholder="Jelaskan alasan dan opsi jadwal yang diinginkan."
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
          </label>

          <button
            type="submit"
            :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
            class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45">
            Kirim reschedule
          </button>
        </form>

        <div
          v-if="latestReschedule"
          class="mt-5 rounded-lg bg-surface-container-low p-4">
          <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Request terakhir
          </p>
          <h3 class="mt-2 font-semibold text-on-surface">
            {{ latestReschedule.statusLabel }}
          </h3>
          <p
            v-if="latestReschedule.waitingOnLabel"
            class="mt-1 text-sm text-on-surface-variant">
            {{ latestReschedule.waitingOnLabel }}
          </p>
          <p class="mt-2 text-sm leading-6 text-on-surface-variant">
            {{ latestReschedule.reason }}
          </p>
          <div
            v-if="latestReschedule.waitingOn === 'user'"
            class="mt-4 flex flex-wrap gap-3">
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="inline-flex min-h-10 items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
              @click="emit('approve-reschedule', latestReschedule.id)">
              Setujui jadwal baru
            </button>
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold text-on-surface-variant disabled:cursor-not-allowed disabled:opacity-60"
              @click="declineLatestProposal">
              Tolak proposal
            </button>
          </div>
        </div>

        <p
          v-if="!props.canRequestReschedule && props.rescheduleDisabledReason"
          class="mt-4 rounded-lg bg-surface-container-low px-3 py-2 text-xs font-medium text-on-surface-variant">
          {{ props.rescheduleDisabledReason }}
        </p>

        <p
          v-if="props.workflowSuccess"
          class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-medium text-on-success-container">
          {{ props.workflowSuccess }}
        </p>
        <p
          v-if="props.workflowError"
          class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
          {{ props.workflowError }}
        </p>
      </section>
    </div>
  </div>
</template>
