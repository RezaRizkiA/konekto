<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, reactive, ref, watch } from "vue";
import {
  CalendarDays,
  CheckCircle2,
  Clock,
  Link as LinkIcon,
  MessageCircle,
  RefreshCw,
  Video,
} from "lucide-vue-next";
import type { ExpertDashboardUpcomingAppointment } from "@/types/expert-dashboard";

const props = defineProps<{
  appointments: ExpertDashboardUpcomingAppointment[];
}>();

const activeProposalId = ref<number | null>(null);
const activeMeetingLinkId = ref<number | null>(null);
const activeCompleteId = ref<number | null>(null);
const processingId = ref<number | null>(null);
const formError = ref<string | null>(null);
const clientNow = ref<number>(Date.now());
const serverNowBaseline = ref<number>(Date.now());
const clientNowBaseline = ref<number>(Date.now());
let ticker: ReturnType<typeof window.setInterval> | null = null;

const proposalForm = reactive({
  requested_appointment_date: "",
  requested_start_time: "",
  requested_end_time: "",
  reason: "",
});

const meetingLinkForm = reactive({
  meeting_link: "",
  meeting_platform: "other",
});

const meetingPlatformOptions = [
  { value: "zoom", label: "Zoom" },
  { value: "google_meet", label: "Google Meet" },
  { value: "microsoft_teams", label: "Microsoft Teams" },
  { value: "other", label: "Lainnya" },
];

const parseTimestamp = (value: string | null | undefined, fallback: number): number => {
  if (!value) {
    return fallback;
  }

  const timestamp = Date.parse(value);

  return Number.isNaN(timestamp) ? fallback : timestamp;
};

const firstServerTimestamp = computed<number>(() =>
  parseTimestamp(props.appointments[0]?.server_now, Date.now()),
);

const serverSyncedNow = computed<number>(
  () => serverNowBaseline.value + (clientNow.value - clientNowBaseline.value),
);

const canSubmitProposal = computed<boolean>(
  () =>
    Boolean(proposalForm.requested_appointment_date) &&
    Boolean(proposalForm.requested_start_time) &&
    Boolean(proposalForm.requested_end_time) &&
    proposalForm.reason.trim().length >= 10,
);

const canSubmitMeetingLink = computed<boolean>(
  () => meetingLinkForm.meeting_link.trim().length > 0,
);

const syncServerClock = (): void => {
  const now = Date.now();

  clientNow.value = now;
  clientNowBaseline.value = now;
  serverNowBaseline.value = firstServerTimestamp.value;
};

const resetProposalForm = (): void => {
  proposalForm.requested_appointment_date = "";
  proposalForm.requested_start_time = "";
  proposalForm.requested_end_time = "";
  proposalForm.reason = "";
};

const openProposal = (appointmentId: number): void => {
  activeProposalId.value = appointmentId;
  activeMeetingLinkId.value = null;
  activeCompleteId.value = null;
  formError.value = null;
  resetProposalForm();
};

const closeProposal = (): void => {
  activeProposalId.value = null;
  formError.value = null;
  resetProposalForm();
};

const openMeetingLink = (appointment: ExpertDashboardUpcomingAppointment): void => {
  activeMeetingLinkId.value = appointment.id;
  activeProposalId.value = null;
  activeCompleteId.value = null;
  formError.value = null;
  meetingLinkForm.meeting_link = appointment.meeting_link ?? "";
  meetingLinkForm.meeting_platform = appointment.meeting_platform ?? "other";
};

const closeMeetingLink = (): void => {
  activeMeetingLinkId.value = null;
  formError.value = null;
  meetingLinkForm.meeting_link = "";
  meetingLinkForm.meeting_platform = "other";
};

const openComplete = (appointmentId: number): void => {
  activeCompleteId.value = appointmentId;
  activeProposalId.value = null;
  activeMeetingLinkId.value = null;
  formError.value = null;
};

const closeComplete = (): void => {
  activeCompleteId.value = null;
  formError.value = null;
};

const firstError = (errors: Record<string, string>): string =>
  Object.values(errors)[0] ?? "Aksi gagal diproses. Coba lagi.";

const submitProposal = (appointmentId: number): void => {
  if (!canSubmitProposal.value) {
    return;
  }

  processingId.value = appointmentId;
  formError.value = null;
  router.post(route("expert.appointments.reschedule-proposals.store", { appointment: appointmentId }), {
    requested_appointment_date: proposalForm.requested_appointment_date,
    requested_start_time: proposalForm.requested_start_time,
    requested_end_time: proposalForm.requested_end_time,
    reason: proposalForm.reason.trim(),
  }, {
    preserveScroll: true,
    onSuccess: closeProposal,
    onError: errors => {
      formError.value = firstError(errors);
    },
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const submitMeetingLink = (appointmentId: number): void => {
  if (!canSubmitMeetingLink.value) {
    return;
  }

  processingId.value = appointmentId;
  formError.value = null;
  router.put(route("expert.appointments.meeting-link.update", { appointment: appointmentId }), {
    meeting_link: meetingLinkForm.meeting_link.trim(),
    meeting_platform: meetingLinkForm.meeting_platform,
  }, {
    preserveScroll: true,
    onSuccess: closeMeetingLink,
    onError: errors => {
      formError.value = firstError(errors);
    },
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const completeAppointment = (appointmentId: number): void => {
  processingId.value = appointmentId;
  formError.value = null;
  router.post(route("expert.appointments.complete", { appointment: appointmentId }), {}, {
    preserveScroll: true,
    onSuccess: closeComplete,
    onError: errors => {
      formError.value = firstError(errors);
    },
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const statusLabel = (appointment: ExpertDashboardUpcomingAppointment): string =>
  appointment.status_label ?? appointment.status ?? "Status belum tersedia";

const statusClasses = (status: string | null): string => {
  const classes: Record<string, string> = {
    confirmed: "border-primary/30 bg-primary/10 text-primary",
    in_progress: "border-success/35 bg-success/10 text-success",
  };

  return classes[status ?? ""] ?? "border-outline-variant bg-surface-container text-on-surface-variant";
};

const joinAvailableLabel = (appointment: ExpertDashboardUpcomingAppointment): string => {
  const timestamp = Date.parse(appointment.join_available_at);

  if (Number.isNaN(timestamp)) {
    return "Join belum tersedia";
  }

  const time = new Intl.DateTimeFormat("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
    timeZone: "Asia/Jakarta",
  }).format(new Date(timestamp));

  return `Bisa join pukul ${time}`;
};

const countdownLabel = (appointment: ExpertDashboardUpcomingAppointment): string => {
  if (!appointment.show_countdown || !appointment.countdown_target) {
    return "00:00";
  }

  const target = Date.parse(appointment.countdown_target);

  if (Number.isNaN(target)) {
    return "00:00";
  }

  const totalSeconds = Math.ceil(Math.max(target - serverSyncedNow.value, 0) / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
};

watch(
  () => props.appointments.map(appointment => `${appointment.id}:${appointment.server_now}`).join("|"),
  syncServerClock,
);

onMounted(() => {
  syncServerClock();
  ticker = window.setInterval(() => {
    clientNow.value = Date.now();
  }, 1000);
});

onUnmounted(() => {
  if (ticker) {
    window.clearInterval(ticker);
  }
});
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <div class="border-b border-outline-variant px-5 py-4">
      <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
        Schedule
      </p>
      <h2 class="mt-1 text-lg font-semibold text-on-surface">Jadwal mendatang</h2>
    </div>

    <div v-if="props.appointments.length > 0" class="divide-y divide-outline-variant">
      <article
        v-for="appointment in props.appointments"
        :key="appointment.id"
        class="px-5 py-4 transition-colors hover:bg-surface-container-low">
        <div class="flex items-start gap-3">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-sm font-semibold text-primary">
            <img
              v-if="appointment.user_avatar"
              :src="appointment.user_avatar"
              :alt="appointment.user_name"
              class="h-full w-full object-cover" />
            <span v-else>{{ appointment.user_name.charAt(0).toUpperCase() }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
              <div class="min-w-0">
                <p class="truncate font-semibold text-on-surface">
                  {{ appointment.user_name }}
                </p>
                <p class="mt-0.5 truncate text-sm text-on-surface-variant">
                  {{ appointment.skill }} - {{ appointment.title }}
                </p>
              </div>
              <span
                :class="[
                  'inline-flex w-fit items-center rounded-full border px-2.5 py-1 text-xs font-semibold',
                  statusClasses(appointment.status),
                ]">
                {{ statusLabel(appointment) }}
              </span>
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-on-surface-variant">
              <span>{{ appointment.appointment_date }}</span>
              <span>•</span>
              <span>{{ appointment.start_time }} - {{ appointment.end_time }}</span>
              <span v-if="appointment.meeting_platform_label">•</span>
              <span v-if="appointment.meeting_platform_label">{{ appointment.meeting_platform_label }}</span>
            </div>

            <div
              v-if="appointment.show_countdown"
              class="mt-3 flex w-fit items-center gap-3 rounded-lg bg-surface-container-low px-3 py-2">
              <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Join dibuka dalam
              </span>
              <span class="text-base font-semibold tabular-nums text-primary">
                {{ countdownLabel(appointment) }}
              </span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
              <a
                v-if="appointment.can_join_meeting && appointment.meeting_link"
                :href="appointment.meeting_link"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-tertiary">
                <Video class="h-3.5 w-3.5" />
                Join Meeting
              </a>
              <button
                v-else-if="appointment.meeting_link"
                type="button"
                disabled
                class="inline-flex min-h-9 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg bg-surface-container-low px-3 py-1.5 text-xs font-semibold text-on-surface-variant">
                <Clock class="h-3.5 w-3.5" />
                {{ joinAvailableLabel(appointment) }}
              </button>
              <button
                v-else-if="appointment.can_manage_meeting_link"
                type="button"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-tertiary"
                @click="openMeetingLink(appointment)">
                <LinkIcon class="h-3.5 w-3.5" />
                Siapkan link meeting
              </button>

              <button
                v-if="appointment.meeting_link && appointment.can_manage_meeting_link"
                type="button"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
                @click="openMeetingLink(appointment)">
                <LinkIcon class="h-3.5 w-3.5" />
                Edit link
              </button>
              <button
                v-if="appointment.can_complete"
                type="button"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-success px-3 py-1.5 text-xs font-semibold text-on-success transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="processingId === appointment.id"
                @click="openComplete(appointment.id)">
                <CheckCircle2 class="h-3.5 w-3.5" />
                Selesaikan sesi
              </button>
              <Link
                v-if="appointment.chat_url"
                :href="appointment.chat_url"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary">
                <MessageCircle class="h-3.5 w-3.5" />
                Chat
              </Link>
              <Link
                v-if="appointment.detail_url"
                :href="appointment.detail_url"
                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary">
                Detail
              </Link>
              <button
                v-if="appointment.can_propose_reschedule"
                type="button"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
                @click="openProposal(appointment.id)">
                <RefreshCw class="h-3.5 w-3.5" />
                Propose Reschedule
              </button>
              <span
                v-else-if="appointment.reschedule_disabled_reason"
                class="inline-flex min-h-9 items-center rounded-lg bg-surface-container-low px-3 py-1.5 text-xs font-medium text-on-surface-variant">
                {{ appointment.reschedule_disabled_reason }}
              </span>
            </div>

            <div
              v-if="activeMeetingLinkId === appointment.id"
              class="mt-3 rounded-lg border border-outline-variant bg-surface-container-low p-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Link meeting
              </p>
              <div class="mt-2 grid gap-2 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <input
                  v-model="meetingLinkForm.meeting_link"
                  type="url"
                  placeholder="https://..."
                  class="rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant" />
                <select
                  v-model="meetingLinkForm.meeting_platform"
                  class="rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface">
                  <option
                    v-for="platform in meetingPlatformOptions"
                    :key="platform.value"
                    :value="platform.value">
                    {{ platform.label }}
                  </option>
                </select>
              </div>
              <p class="mt-2 text-xs leading-5 text-on-surface-variant">
                Link ini wajib disiapkan expert sebelum user bisa join meeting.
              </p>
              <p
                v-if="formError"
                class="mt-2 text-xs font-medium text-error">
                {{ formError }}
              </p>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  :disabled="processingId === appointment.id || !canSubmitMeetingLink"
                  class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="submitMeetingLink(appointment.id)">
                  {{ processingId === appointment.id ? "Menyimpan" : "Simpan link" }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low"
                  @click="closeMeetingLink">
                  Batal
                </button>
              </div>
            </div>

            <div
              v-if="activeCompleteId === appointment.id"
              class="mt-3 rounded-lg border border-success/35 bg-success/10 p-3">
              <p class="text-sm font-semibold text-on-surface">
                Selesaikan sesi ini?
              </p>
              <p class="mt-1 text-xs leading-5 text-on-surface-variant">
                Appointment akan masuk post-session. Expert bisa lanjut mengisi outcome dari detail booking.
              </p>
              <p
                v-if="formError"
                class="mt-2 text-xs font-medium text-error">
                {{ formError }}
              </p>
              <div class="mt-2 flex flex-wrap gap-2">
                <button
                  type="button"
                  :disabled="processingId === appointment.id"
                  class="rounded-lg bg-success px-3 py-1.5 text-xs font-semibold text-on-success disabled:cursor-not-allowed disabled:opacity-60"
                  @click="completeAppointment(appointment.id)">
                  {{ processingId === appointment.id ? "Memproses" : "Ya, selesaikan" }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low"
                  @click="closeComplete">
                  Batal
                </button>
              </div>
            </div>

            <div
              v-if="activeProposalId === appointment.id"
              class="mt-3 rounded-lg border border-outline-variant bg-surface-container-low p-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Proposal reschedule
              </p>
              <div class="mt-2 grid gap-2 sm:grid-cols-3">
                <input
                  v-model="proposalForm.requested_appointment_date"
                  type="date"
                  class="rounded-lg border-outline-variant bg-surface-container-lowest text-xs text-on-surface" />
                <input
                  v-model="proposalForm.requested_start_time"
                  type="time"
                  class="rounded-lg border-outline-variant bg-surface-container-lowest text-xs text-on-surface" />
                <input
                  v-model="proposalForm.requested_end_time"
                  type="time"
                  class="rounded-lg border-outline-variant bg-surface-container-lowest text-xs text-on-surface" />
              </div>
              <textarea
                v-model="proposalForm.reason"
                rows="3"
                minlength="10"
                placeholder="Alasan proposal reschedule minimal 10 karakter."
                class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant"></textarea>
              <p
                v-if="formError"
                class="mt-2 text-xs font-medium text-error">
                {{ formError }}
              </p>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  :disabled="processingId === appointment.id || !canSubmitProposal"
                  class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="submitProposal(appointment.id)">
                  {{ processingId === appointment.id ? "Mengirim" : "Kirim proposal" }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low"
                  @click="closeProposal">
                  Batal
                </button>
                <span class="text-xs text-on-surface-variant">
                  Tersedia maksimal H-24 sebelum sesi. Setelah itu gunakan chat.
                </span>
              </div>
            </div>
          </div>
        </div>
      </article>
    </div>

    <div v-else class="px-5 py-12 text-center">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
        <CalendarDays class="h-6 w-6" />
      </div>
      <h3 class="mt-4 font-semibold text-on-surface">Belum ada jadwal mendatang</h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">
        Sesi yang sudah dikonfirmasi akan muncul di sini.
      </p>
    </div>
  </section>
</template>
