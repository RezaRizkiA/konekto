<script setup lang="ts">
import { computed, ref, watch } from "vue";
import axios from "axios";
import { Calendar, CheckCircle2, Link as LinkIcon, Video } from "lucide-vue-next";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import type { BookingShow } from "@/types";
import type {
  BookingMeetingLinkPayload,
  BookingRescheduleRequestPayload,
} from "@/composables/bookings/useBookingWorkflow";

const props = defineProps<{
  booking: BookingShow;
  countdownLabel: string;
  joinAvailableLabel: string;
  joinMeetingHelper: string;
  isConfirmedSession: boolean;
  canRequestReschedule: boolean;
  canProposeReschedule: boolean;
  canDecideReschedule: boolean;
  canManageMeetingLink: boolean;
  canCompleteSession: boolean;
  canRejectBooking: boolean;
  rescheduleDisabledReason: string | null;
  proposeRescheduleDisabledReason: string | null;
  isSubmittingWorkflow: boolean;
  workflowSuccess: string | null;
  workflowError: string | null;
  expertActionSuccess: string | null;
  expertActionError: string | null;
}>();

const emit = defineEmits<{
  "approve-reschedule": [rescheduleRequestId: number];
  "decline-reschedule": [rescheduleRequestId: number, note?: string | null];
  "complete-session": [];
  "reject-booking": [reason: string];
  "update-meeting-link": [payload: BookingMeetingLinkPayload];
  "propose-reschedule": [payload: BookingRescheduleRequestPayload];
  reschedule: [payload: BookingRescheduleRequestPayload];
}>();

const rescheduleReason = ref<string>("");
const requestedAppointmentDate = ref<string>("");
const requestedStartTime = ref<string>("");
const requestedEndTime = ref<string>("");
const selectedSlotKey = ref<string>("");
const availableSlots = ref<Array<{
  dateIso: string;
  startTime: string;
  endTime: string;
  full: string;
  isAvailable: boolean;
}>>([]);
const isLoadingSlots = ref<boolean>(false);
const slotsError = ref<string | null>(null);
const meetingLink = ref<string>(props.booking.meetingLink ?? "");
const meetingPlatform = ref<string>(props.booking.meetingPlatform ?? "other");
const declineNote = ref<string>("");
const isDecliningReschedule = ref<boolean>(false);
const rejectReason = ref<string>("");
const isRejectingBooking = ref<boolean>(false);
const latestReschedule = computed(() => props.booking.rescheduleRequests[0] ?? null);
const isExpertViewer = computed<boolean>(() => props.booking.viewerRole === "expert");
const isAdminViewer = computed<boolean>(() => props.booking.viewerRole === "admin");
const canSubmitRescheduleForm = computed<boolean>(() => (
  isExpertViewer.value ? props.canProposeReschedule : props.canRequestReschedule
));
const rescheduleUnavailableReason = computed<string | null>(() => (
  isExpertViewer.value ? props.proposeRescheduleDisabledReason : props.rescheduleDisabledReason
));
const showRescheduleShortcut = computed<boolean>(() => (
  !isAdminViewer.value && (canSubmitRescheduleForm.value || latestReschedule.value !== null)
));
const rescheduleHeading = computed<string>(() => (
  isExpertViewer.value ? "Proposal reschedule sesi" : "Request reschedule sesi"
));
const rescheduleDescription = computed<string>(() => (
  isExpertViewer.value
    ? "Kirim proposal jadwal baru untuk disetujui user."
    : "Ajukan jadwal baru untuk disetujui expert melalui two-way consent."
));
const rescheduleSubmitLabel = computed<string>(() => (
  isExpertViewer.value ? "Kirim proposal" : "Kirim reschedule"
));
const showRescheduleForm = computed<boolean>(() => (
  !isAdminViewer.value && canSubmitRescheduleForm.value
));
const canDecideLatestReschedule = computed<boolean>(() => (
  props.canDecideReschedule &&
  latestReschedule.value !== null &&
  latestReschedule.value.waitingOn === props.booking.viewerRole
));
const selectableSlots = computed(() => availableSlots.value.filter((slot) => slot.isAvailable));

const fetchAvailableSlots = async (): Promise<void> => {
  if (!showRescheduleForm.value || !props.booking.expert.slug || !props.booking.package?.id) {
    return;
  }

  isLoadingSlots.value = true;

  try {
    const response = await axios.get<{ slots: typeof availableSlots.value }>(
      route("experts.available-slots", { expert: props.booking.expert.slug }),
      {
        params: {
          consultation_package_id: props.booking.package.id,
          days: 30,
        },
      },
    );
    availableSlots.value = response.data.slots;
    slotsError.value = null;
  } catch {
    slotsError.value = "Gagal memuat slot tersedia expert.";
  } finally {
    isLoadingSlots.value = false;
  }
};

watch(
  () => showRescheduleForm.value,
  (canShow) => {
    if (canShow && availableSlots.value.length === 0) {
      void fetchAvailableSlots();
    }
  },
  { immediate: true },
);

watch(selectedSlotKey, (slotKey) => {
  const slot = selectableSlots.value.find((availableSlot) => `${availableSlot.dateIso}|${availableSlot.startTime}` === slotKey);

  if (!slot) {
    return;
  }

  requestedAppointmentDate.value = slot.dateIso;
  requestedStartTime.value = slot.startTime;
  requestedEndTime.value = slot.endTime;
});

const submitReschedule = (): void => {
  const payload = {
    reason: rescheduleReason.value,
    requested_appointment_date: requestedAppointmentDate.value || null,
    requested_start_time: requestedStartTime.value || null,
    requested_end_time: requestedEndTime.value || null,
  };

  if (isExpertViewer.value) {
    emit("propose-reschedule", payload);
    return;
  }

  emit("reschedule", payload);
};

const submitMeetingLink = (): void => {
  emit("update-meeting-link", {
    meeting_link: meetingLink.value,
    meeting_platform: meetingPlatform.value || null,
  });
};

const submitRejectBooking = (): void => {
  emit("reject-booking", rejectReason.value);
};

const declineLatestProposal = (): void => {
  if (!latestReschedule.value) {
    return;
  }

  emit("decline-reschedule", latestReschedule.value.id, declineNote.value.trim() || null);
  declineNote.value = "";
  isDecliningReschedule.value = false;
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
        v-if="showRescheduleShortcut"
        href="#reschedule-session"
        class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low">
        <Calendar class="h-5 w-5" />
        Reschedule Session
      </a>
      <button
        v-else-if="!isAdminViewer"
        type="button"
        disabled
        :title="rescheduleUnavailableReason ?? undefined"
        class="flex min-h-12 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container px-5 py-3 text-sm font-semibold text-on-surface-variant">
        <Calendar class="h-5 w-5" />
        Reschedule Session
      </button>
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
        v-if="isExpertViewer && props.canRejectBooking"
        class="rounded-lg border border-error/25 bg-error-container/40 p-6 shadow-modern-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-error">Booking decision</p>
            <h2 class="mt-2 text-2xl font-semibold text-on-error-container">Tolak booking</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-error-container/80">
              Gunakan aksi ini hanya jika request booking tidak bisa Anda terima. Alasan akan dicatat dan support case dibuka.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex min-h-11 items-center justify-center rounded-lg border border-error/35 bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-error"
            @click="isRejectingBooking = !isRejectingBooking">
            {{ isRejectingBooking ? "Batal" : "Tolak booking" }}
          </button>
        </div>

        <form
          v-if="isRejectingBooking"
          class="mt-4"
          @submit.prevent="submitRejectBooking">
          <label class="block text-sm font-medium text-on-error-container">
            Alasan penolakan
            <textarea
              v-model="rejectReason"
              required
              minlength="10"
              rows="4"
              :disabled="props.isSubmittingWorkflow"
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"
              placeholder="Jelaskan alasan penolakan booking."></textarea>
          </label>
          <button
            type="submit"
            :disabled="props.isSubmittingWorkflow || rejectReason.trim().length < 10"
            class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg bg-error px-5 py-2 text-sm font-semibold text-on-error disabled:cursor-not-allowed disabled:opacity-60">
            Kirim penolakan
          </button>
        </form>
      </section>

      <section
        v-if="isExpertViewer && (props.canManageMeetingLink || props.booking.meetingLink || props.canCompleteSession)"
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Expert session tools</p>
            <h2 class="mt-2 text-2xl font-semibold text-on-surface">Kelola sesi</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
              Siapkan link meeting dan tandai sesi selesai saat konsultasi sudah berjalan.
            </p>
          </div>
          <button
            v-if="props.canCompleteSession"
            type="button"
            :disabled="props.isSubmittingWorkflow"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-success px-4 py-2 text-sm font-semibold text-on-success disabled:cursor-not-allowed disabled:opacity-60"
            @click="emit('complete-session')">
            <CheckCircle2 class="h-4 w-4" />
            Tandai selesai
          </button>
        </div>

        <form
          class="mt-5 grid gap-3 md:grid-cols-[minmax(0,1fr)_14rem_auto]"
          @submit.prevent="submitMeetingLink">
          <label class="block text-sm font-medium text-on-surface">
            Meeting link
            <input
              v-model="meetingLink"
              type="url"
              :disabled="!props.canManageMeetingLink || props.isSubmittingWorkflow"
              placeholder="https://..."
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60" />
          </label>
          <label class="block text-sm font-medium text-on-surface">
            Platform
            <select
              v-model="meetingPlatform"
              :disabled="!props.canManageMeetingLink || props.isSubmittingWorkflow"
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60">
              <option value="zoom">Zoom</option>
              <option value="google_meet">Google Meet</option>
              <option value="microsoft_teams">Microsoft Teams</option>
              <option value="other">Other</option>
            </select>
          </label>
          <button
            type="submit"
            :disabled="!props.canManageMeetingLink || props.isSubmittingWorkflow || !meetingLink.trim()"
            class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45 md:mt-7">
            <LinkIcon class="h-4 w-4" />
            Simpan
          </button>
        </form>

        <p
          v-if="props.expertActionSuccess || props.expertActionError"
          class="mt-4 rounded-lg px-3 py-2 text-xs font-medium"
          :class="props.expertActionSuccess ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
          {{ props.expertActionSuccess ?? props.expertActionError }}
        </p>
      </section>

      <section
        id="reschedule-session"
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Reschedule</p>
            <h2 class="mt-2 text-2xl font-semibold text-on-surface">{{ rescheduleHeading }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
              {{ rescheduleDescription }}
            </p>
          </div>
          <span
            v-if="!canSubmitRescheduleForm"
            class="rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant">
            Tidak tersedia
          </span>
        </div>

        <form
          v-if="showRescheduleForm"
          class="mt-5"
          @submit.prevent="submitReschedule">
          <div class="grid gap-3 sm:grid-cols-3">
            <label class="block text-sm font-medium text-on-surface sm:col-span-3">
              Pilih slot tersedia expert
              <select
                v-model="selectedSlotKey"
                required
                :disabled="!canSubmitRescheduleForm || props.isSubmittingWorkflow || isLoadingSlots"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60">
                <option value="">{{ isLoadingSlots ? "Memuat slot..." : "Pilih jadwal baru" }}</option>
                <option
                  v-for="slot in selectableSlots"
                  :key="`${slot.dateIso}-${slot.startTime}`"
                  :value="`${slot.dateIso}|${slot.startTime}`">
                  {{ slot.full }}
                </option>
              </select>
              <span
                v-if="slotsError"
                class="mt-1 block text-xs font-medium text-error">
                {{ slotsError }}
              </span>
            </label>
            <label class="block text-sm font-medium text-on-surface">
              Tanggal
              <input
                v-model="requestedAppointmentDate"
                type="date"
                :required="isExpertViewer"
                :disabled="true"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60" />
            </label>
            <label class="block text-sm font-medium text-on-surface">
              Mulai
              <input
                v-model="requestedStartTime"
                type="time"
                :required="isExpertViewer"
                :disabled="true"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60" />
            </label>
            <label class="block text-sm font-medium text-on-surface">
              Selesai
              <input
                v-model="requestedEndTime"
                type="time"
                :required="isExpertViewer"
                :disabled="true"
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
              :disabled="!canSubmitRescheduleForm || props.isSubmittingWorkflow"
              placeholder="Jelaskan alasan dan opsi jadwal yang diinginkan."
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
          </label>

          <button
            type="submit"
            :disabled="!canSubmitRescheduleForm || props.isSubmittingWorkflow || !selectedSlotKey"
            class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45">
            {{ rescheduleSubmitLabel }}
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
            v-if="canDecideLatestReschedule"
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
              @click="isDecliningReschedule = true">
              Tolak proposal
            </button>
          </div>
          <div
            v-if="isDecliningReschedule"
            class="mt-4 rounded-lg border border-outline-variant bg-surface-container-lowest p-3">
            <label class="block text-sm font-medium text-on-surface">
              Catatan penolakan
              <textarea
                v-model="declineNote"
                rows="3"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant"
                placeholder="Opsional: jelaskan alasan atau alternatif jadwal."></textarea>
            </label>
            <div class="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                :disabled="props.isSubmittingWorkflow"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-error-container px-4 py-2 text-sm font-semibold text-on-error-container disabled:cursor-not-allowed disabled:opacity-60"
                @click="declineLatestProposal">
                Kirim penolakan
              </button>
              <button
                type="button"
                :disabled="props.isSubmittingWorkflow"
                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold text-on-surface-variant disabled:cursor-not-allowed disabled:opacity-60"
                @click="isDecliningReschedule = false">
                Batal
              </button>
            </div>
          </div>
        </div>

        <p
          v-if="!canSubmitRescheduleForm && rescheduleUnavailableReason"
          class="mt-4 rounded-lg bg-surface-container-low px-3 py-2 text-xs font-medium text-on-surface-variant">
          {{ rescheduleUnavailableReason }}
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
