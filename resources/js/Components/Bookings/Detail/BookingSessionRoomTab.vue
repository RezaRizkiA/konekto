<script setup lang="ts">
import { computed, ref, watch } from "vue";
import type { Component } from "vue";
import axios from "axios";
import {
  AlertCircle,
  Calendar,
  CheckCircle2,
  CircleHelp,
  Link as LinkIcon,
  Video,
  XCircle,
} from "lucide-vue-next";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import BookingMessagesTab from "@/Components/Bookings/Detail/BookingMessagesTab.vue";
import type { AppointmentMessage } from "@/composables/bookings/useBookingMessages";
import type { BookingShow } from "@/types";
import type {
  BookingMeetingLinkPayload,
  BookingRescheduleRequestPayload,
} from "@/composables/bookings/useBookingWorkflow";

interface AvailableSlot {
  dateIso: string;
  startTime: string;
  endTime: string;
  full: string;
  isAvailable: boolean;
}

interface SessionControlAction {
  key: "approve" | "complete" | "join" | "meeting-link" | "reschedule";
  label: string;
  icon: Component;
  enabled: boolean;
  disabledReason: string | null;
  run?: () => void;
}

const props = defineProps<{
  booking: BookingShow;
  messages: AppointmentMessage[];
  messageBody: string;
  countdownLabel: string;
  joinAvailableLabel: string;
  joinMeetingHelper: string;
  isConfirmedSession: boolean;
  canReadAppointmentChat: boolean;
  canWriteAppointmentChat: boolean;
  canRequestReschedule: boolean;
  canProposeReschedule: boolean;
  canDecideReschedule: boolean;
  canApproveBooking: boolean;
  canManageMeetingLink: boolean;
  canCompleteSession: boolean;
  canRejectBooking: boolean;
  rescheduleDisabledReason: string | null;
  proposeRescheduleDisabledReason: string | null;
  isRealtimeConnected: boolean;
  isLoadingMessages: boolean;
  isSendingMessage: boolean;
  isSubmittingWorkflow: boolean;
  workflowSuccess: string | null;
  workflowError: string | null;
  expertActionSuccess: string | null;
  expertActionError: string | null;
  chatError: string | null;
  viewerRole: BookingShow["viewerRole"];
}>();

const emit = defineEmits<{
  "update:messageBody": [value: string];
  "approve-booking": [];
  "approve-reschedule": [rescheduleRequestId: number];
  "decline-reschedule": [rescheduleRequestId: number, note?: string | null];
  "complete-session": [];
  "reject-booking": [reason: string];
  "update-meeting-link": [payload: BookingMeetingLinkPayload];
  "propose-reschedule": [payload: BookingRescheduleRequestPayload];
  reschedule: [payload: BookingRescheduleRequestPayload];
  send: [];
}>();

const rescheduleReason = ref<string>("");
const requestedAppointmentDate = ref<string>("");
const requestedStartTime = ref<string>("");
const requestedEndTime = ref<string>("");
const selectedSlotKey = ref<string>("");
const availableSlots = ref<AvailableSlot[]>([]);
const isLoadingSlots = ref<boolean>(false);
const slotsError = ref<string | null>(null);
const meetingLink = ref<string>(props.booking.meetingLink ?? "");
const meetingPlatform = ref<string>(props.booking.meetingPlatform ?? "other");
const declineNote = ref<string>("");
const isDecliningReschedule = ref<boolean>(false);
const rejectReason = ref<string>("");
const isRejectingBooking = ref<boolean>(false);
const isMeetingLinkModalOpen = ref<boolean>(false);
const isRescheduleModalOpen = ref<boolean>(false);

const latestReschedule = computed(() => props.booking.rescheduleRequests[0] ?? null);
const isExpertViewer = computed<boolean>(() => props.booking.viewerRole === "expert");
const isAdminViewer = computed<boolean>(() => props.booking.viewerRole === "admin");
const hasMeetingLink = computed<boolean>(() => Boolean(props.booking.meetingLink));
const canSubmitRescheduleForm = computed<boolean>(() => (
  isExpertViewer.value ? props.canProposeReschedule : props.canRequestReschedule
));
const rescheduleUnavailableReason = computed<string | null>(() => (
  isExpertViewer.value ? props.proposeRescheduleDisabledReason : props.rescheduleDisabledReason
));
const showRescheduleShortcut = computed<boolean>(() => (
  !isAdminViewer.value && (canSubmitRescheduleForm.value || latestReschedule.value !== null)
));
const showRescheduleForm = computed<boolean>(() => (
  !isAdminViewer.value && canSubmitRescheduleForm.value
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
const rescheduleShortcutLabel = computed<string>(() => (
  canSubmitRescheduleForm.value ? "Ajukan reschedule" : "Lihat reschedule"
));
const canDecideLatestReschedule = computed<boolean>(() => (
  props.canDecideReschedule &&
  latestReschedule.value !== null &&
  latestReschedule.value.waitingOn === props.booking.viewerRole
));
const selectableSlots = computed<AvailableSlot[]>(() => availableSlots.value.filter((slot) => slot.isAvailable));
const canShowMeetingLinkPanel = computed<boolean>(() => (
  isExpertViewer.value && (props.canManageMeetingLink || hasMeetingLink.value)
));
const meetingLinkActionLabel = computed<string>(() => (
  hasMeetingLink.value ? "Kelola link meeting" : "Input link meeting"
));
const joinMeetingDisabledReason = computed<string | null>(() => {
  if (isAdminViewer.value) {
    return "Admin dapat memantau status akses tanpa bergabung dari halaman ini.";
  }

  if (!hasMeetingLink.value) {
    return "Link meeting belum tersedia.";
  }

  if (!props.booking.canJoinMeeting) {
    return `Aktif ${props.joinAvailableLabel}.`;
  }

  return null;
});
const meetingLinkDisabledReason = computed<string | null>(() => {
  if (!props.canManageMeetingLink && !hasMeetingLink.value) {
    return "Link belum dapat diatur pada status booking ini.";
  }

  return null;
});
const rescheduleActionDisabledReason = computed<string | null>(() => {
  if (isAdminViewer.value) {
    return "Admin memantau reschedule dari support context.";
  }

  if (canSubmitRescheduleForm.value || latestReschedule.value !== null) {
    return null;
  }

  return rescheduleUnavailableReason.value ?? "Reschedule tidak tersedia pada status ini.";
});
const joinAction = computed<SessionControlAction>(() => ({
  key: "join",
  label: "Join session",
  icon: Video,
  enabled: !isAdminViewer.value && props.booking.canJoinMeeting && hasMeetingLink.value,
  disabledReason: joinMeetingDisabledReason.value,
  run: () => {
    if (!props.booking.meetingLink) {
      return;
    }

    window.open(props.booking.meetingLink, "_blank", "noopener,noreferrer");
  },
}));
const meetingLinkAction = computed<SessionControlAction>(() => ({
  key: "meeting-link",
  label: meetingLinkActionLabel.value,
  icon: LinkIcon,
  enabled: isExpertViewer.value && (props.canManageMeetingLink || hasMeetingLink.value),
  disabledReason: meetingLinkDisabledReason.value,
  run: openMeetingLinkModal,
}));
const rescheduleAction = computed<SessionControlAction>(() => ({
  key: "reschedule",
  label: rescheduleShortcutLabel.value,
  icon: Calendar,
  enabled: !isAdminViewer.value && (canSubmitRescheduleForm.value || latestReschedule.value !== null),
  disabledReason: rescheduleActionDisabledReason.value,
  run: openRescheduleModal,
}));
const primaryControlAction = computed<SessionControlAction | null>(() => {
  if (!isExpertViewer.value) {
    return null;
  }

  if (props.canCompleteSession) {
    return {
      key: "complete",
      label: "Tandai selesai",
      icon: CheckCircle2,
      enabled: true,
      disabledReason: null,
      run: () => emit("complete-session"),
    };
  }

  if (props.canApproveBooking) {
    return {
      key: "approve",
      label: "Konfirmasi booking",
      icon: CheckCircle2,
      enabled: true,
      disabledReason: null,
      run: () => emit("approve-booking"),
    };
  }

  return null;
});
const accessActions = computed<SessionControlAction[]>(() => {
  if (isAdminViewer.value) {
    return [];
  }

  if (isExpertViewer.value) {
    return [
      joinAction.value,
      meetingLinkAction.value,
    ];
  }

  return [joinAction.value];
});
const scheduleActions = computed<SessionControlAction[]>(() => (
  isAdminViewer.value ? [] : [rescheduleAction.value]
));
const actionRowClasses = (action: SessionControlAction): string[] => [
  "flex min-h-11 w-full items-center gap-3 rounded-lg border px-3 py-2.5 text-left text-sm transition-colors",
  action.enabled
    ? "border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-sm hover:border-primary/35 hover:bg-surface-container-low"
    : "cursor-not-allowed border-outline-variant bg-surface-container-low text-on-surface-variant",
];
const actionTooltip = (action: SessionControlAction): string | undefined => (
  action.enabled ? undefined : action.disabledReason ?? "Aksi belum tersedia."
);
const helpButtonClasses = (action: SessionControlAction): string[] => [
  "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs transition-colors",
  action.enabled
    ? "border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary/35 hover:text-primary"
    : "border-outline-variant bg-surface-container text-on-surface-variant",
];
const invokeAction = (action: SessionControlAction): void => {
  if (!action.enabled || props.isSubmittingWorkflow) {
    return;
  }

  action.run?.();
};
const showUrgencyBanner = computed<boolean>(() => (
  props.canCompleteSession ||
  (props.booking.canJoinMeeting && hasMeetingLink.value) ||
  canDecideLatestReschedule.value
));
const urgencyBannerCopy = computed<string>(() => {
  if (props.canCompleteSession) {
    return "Sesi bisa ditandai selesai setelah konsultasi berakhir.";
  }

  if (canDecideLatestReschedule.value) {
    return "Ada proposal reschedule yang menunggu keputusan Anda.";
  }

  if (props.booking.canJoinMeeting && hasMeetingLink.value) {
    return "Window join sedang aktif. Gunakan panel kontrol untuk masuk ke sesi.";
  }

  return "";
});

const fetchAvailableSlots = async (): Promise<void> => {
  if (!showRescheduleForm.value || !props.booking.expert.slug || !props.booking.package?.id) {
    return;
  }

  isLoadingSlots.value = true;

  try {
    const response = await axios.get<{ slots: AvailableSlot[] }>(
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

watch(
  () => props.booking.meetingLink,
  (value) => {
    meetingLink.value = value ?? "";
  },
);

watch(
  () => props.booking.meetingPlatform,
  (value) => {
    meetingPlatform.value = value ?? "other";
  },
);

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

const openMeetingLinkModal = (): void => {
  if (!canShowMeetingLinkPanel.value) {
    return;
  }

  isMeetingLinkModalOpen.value = true;
};

const closeMeetingLinkModal = (): void => {
  if (props.isSubmittingWorkflow) {
    return;
  }

  isMeetingLinkModalOpen.value = false;
};

const openRescheduleModal = (): void => {
  if (!showRescheduleShortcut.value) {
    return;
  }

  isRescheduleModalOpen.value = true;
};

const closeRescheduleModal = (): void => {
  if (props.isSubmittingWorkflow) {
    return;
  }

  isRescheduleModalOpen.value = false;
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
  <div class="grid gap-5 lg:grid-cols-12 lg:items-start">
    <aside class="hidden space-y-4 lg:sticky lg:top-6 lg:col-span-4 lg:block">
      <BookingSessionSummary
        :booking="props.booking"
        variant="compact" />

      <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
          {{ isExpertViewer ? "Panel kontrol konsultan" : "Panel kontrol sesi" }}
        </p>

        <div
          v-if="primaryControlAction"
          class="mt-4 grid gap-2">
          <button
            type="button"
            :disabled="props.isSubmittingWorkflow || !primaryControlAction.enabled"
            :title="actionTooltip(primaryControlAction)"
            class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
            @click="invokeAction(primaryControlAction)">
            <component
              :is="primaryControlAction.icon"
              class="h-5 w-5" />
            {{ primaryControlAction.label }}
          </button>
        </div>

        <div
          v-if="accessActions.length > 0"
          class="mt-4 border-t border-outline-variant/70 pt-4">
          <div class="mt-3 grid gap-2">
            <div
              v-for="action in accessActions"
              :key="action.key"
              class="flex items-center gap-2">
              <button
                type="button"
                :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                :title="actionTooltip(action)"
                :class="actionRowClasses(action)"
                @click="invokeAction(action)">
                <span class="flex min-w-0 flex-1 items-center gap-2">
                  <component
                    :is="action.icon"
                    class="h-4 w-4 shrink-0" />
                  <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
                </span>
                <span
                  class="shrink-0 text-xs font-semibold"
                  :class="action.enabled ? 'text-primary' : 'text-on-surface-variant'">
                  {{ action.enabled ? "Buka" : "Belum" }}
                </span>
              </button>
              <button
                type="button"
                :class="helpButtonClasses(action)"
                :title="actionTooltip(action) ?? 'Aksi tersedia.'"
                :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
                <CircleHelp class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        <div
          v-if="scheduleActions.length > 0"
          class="mt-4 border-t border-outline-variant/70 pt-4">
          <div class="mt-3 grid gap-2">
            <div
              v-for="action in scheduleActions"
              :key="action.key"
              class="flex items-center gap-2">
              <button
                type="button"
                :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                :title="actionTooltip(action)"
                :class="actionRowClasses(action)"
                @click="invokeAction(action)">
                <span class="flex min-w-0 flex-1 items-center gap-2">
                  <component
                    :is="action.icon"
                    class="h-4 w-4 shrink-0" />
                  <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
                </span>
                <span
                  class="shrink-0 text-xs font-semibold"
                  :class="action.enabled ? 'text-primary' : 'text-on-surface-variant'">
                  {{ action.enabled ? "Buka" : "Belum" }}
                </span>
              </button>
              <button
                type="button"
                :class="helpButtonClasses(action)"
                :title="actionTooltip(action) ?? 'Aksi tersedia.'"
                :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
                <CircleHelp class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Meeting</p>
        <h3 class="mt-2 text-lg font-semibold text-on-surface">
          {{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}
        </h3>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          {{ props.joinMeetingHelper }}
        </p>
        <dl class="mt-4 rounded-lg bg-surface-container-low p-3">
          <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Status akses</dt>
          <dd class="mt-2 text-sm font-semibold text-on-surface">
            {{ props.booking.canJoinMeeting ? "Siap digunakan" : props.joinAvailableLabel }}
          </dd>
        </dl>
        <div
          v-if="props.booking.showCountdown"
          class="mt-3 rounded-lg bg-primary px-4 py-3 text-on-primary">
          <p class="text-xs font-semibold uppercase tracking-widest text-on-primary/75">Countdown</p>
          <p class="mt-1 text-2xl font-semibold tabular-nums">{{ props.countdownLabel }}</p>
        </div>
      </section>

      <section
        v-if="isExpertViewer && props.canRejectBooking"
        class="rounded-lg border border-error/25 bg-error-container/20 p-4 shadow-modern-sm">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-error">Area penolakan</p>
            <p class="mt-2 text-sm leading-6 text-on-error-container/80">
              Gunakan jika request booking tidak bisa diterima.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-error/35 bg-surface-container-lowest px-3 py-2 text-sm font-semibold text-error"
            @click="isRejectingBooking = !isRejectingBooking">
            <XCircle class="h-4 w-4" />
            {{ isRejectingBooking ? "Batal" : "Tolak" }}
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
            class="mt-3 inline-flex min-h-10 items-center justify-center rounded-lg bg-error px-4 py-2 text-sm font-semibold text-on-error disabled:cursor-not-allowed disabled:opacity-60">
            Kirim penolakan
          </button>
        </form>
      </section>
    </aside>

    <main class="min-w-0 space-y-4 lg:col-span-8">
      <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm lg:hidden">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
              {{ props.booking.statusLabel ?? "Status sesi" }}
            </p>
            <h2 class="mt-1 truncate text-base font-semibold text-on-surface">
              {{ props.booking.expert.name ?? "Expert Konekto" }}
            </h2>
            <p class="mt-1 text-sm leading-5 text-on-surface-variant">
              {{ props.booking.formattedDate ?? props.booking.appointmentDate }} · {{ props.booking.timeStr }}
            </p>
          </div>
          <div
            v-if="props.booking.showCountdown"
            class="shrink-0 rounded-lg bg-primary px-3 py-2 text-right text-on-primary">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-on-primary/75">Countdown</p>
            <p class="mt-0.5 text-sm font-semibold tabular-nums">{{ props.countdownLabel }}</p>
          </div>
        </div>

        <div
          v-if="primaryControlAction"
          class="mt-4">
          <button
            type="button"
            :disabled="props.isSubmittingWorkflow || !primaryControlAction.enabled"
            :title="actionTooltip(primaryControlAction)"
            class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
            @click="invokeAction(primaryControlAction)">
            <component
              :is="primaryControlAction.icon"
              class="h-5 w-5" />
            {{ primaryControlAction.label }}
          </button>
        </div>

        <div class="mt-4 grid gap-3 border-t border-outline-variant/70 pt-4">
          <div v-if="accessActions.length > 0">
            <div class="mt-2 grid gap-2">
              <div
                v-for="action in accessActions"
                :key="action.key"
                class="flex items-center gap-2">
                <button
                  type="button"
                  :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                  :title="actionTooltip(action)"
                  :class="actionRowClasses(action)"
                  @click="invokeAction(action)">
                  <span class="flex min-w-0 flex-1 items-center gap-2">
                    <component
                      :is="action.icon"
                      class="h-4 w-4 shrink-0" />
                    <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
                  </span>
                </button>
                <button
                  type="button"
                  :class="helpButtonClasses(action)"
                  :title="actionTooltip(action) ?? 'Aksi tersedia.'"
                  :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
                  <CircleHelp class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>

          <div v-if="scheduleActions.length > 0">
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Jadwal</p>
            <div class="mt-2 grid gap-2">
              <div
                v-for="action in scheduleActions"
                :key="action.key"
                class="flex items-center gap-2">
                <button
                  type="button"
                  :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                  :title="actionTooltip(action)"
                  :class="actionRowClasses(action)"
                  @click="invokeAction(action)">
                  <span class="flex min-w-0 flex-1 items-center gap-2">
                    <component
                      :is="action.icon"
                      class="h-4 w-4 shrink-0" />
                    <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
                  </span>
                </button>
                <button
                  type="button"
                  :class="helpButtonClasses(action)"
                  :title="actionTooltip(action) ?? 'Aksi tersedia.'"
                  :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
                  <CircleHelp class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="grid gap-2 lg:hidden">
        <details class="group rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-3 shadow-modern-sm">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-on-surface">
            Detail sesi
            <span class="text-xs font-medium text-on-surface-variant group-open:hidden">Lihat</span>
            <span class="hidden text-xs font-medium text-on-surface-variant group-open:inline">Tutup</span>
          </summary>
          <div class="mt-3 grid gap-3 border-t border-outline-variant pt-3 text-sm">
            <div>
              <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Tipe sesi</p>
              <p class="mt-1 font-semibold text-on-surface">{{ props.booking.packageName }}</p>
              <p class="mt-1 text-on-surface-variant">{{ props.booking.durationLabel }}</p>
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Meeting</p>
              <p class="mt-1 font-semibold text-on-surface">{{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}</p>
              <p class="mt-1 leading-6 text-on-surface-variant">{{ props.joinMeetingHelper }}</p>
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Status akses</p>
              <p class="mt-1 font-semibold text-on-surface">
                {{ props.booking.canJoinMeeting ? "Siap digunakan" : props.joinAvailableLabel }}
              </p>
            </div>
          </div>
        </details>

        <details
          v-if="isExpertViewer && props.canRejectBooking"
          class="group rounded-xl border border-error/25 bg-error-container/15 px-4 py-3 shadow-modern-sm">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-error">
            Tolak konsultasi
            <span class="text-xs font-medium group-open:hidden">Buka</span>
            <span class="hidden text-xs font-medium group-open:inline">Tutup</span>
          </summary>
          <form
            class="mt-3 border-t border-error/20 pt-3"
            @submit.prevent="submitRejectBooking">
            <label class="block text-sm font-medium text-on-error-container">
              Alasan penolakan
              <textarea
                v-model="rejectReason"
                required
                minlength="10"
                rows="3"
                :disabled="props.isSubmittingWorkflow"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"
                placeholder="Jelaskan alasan penolakan booking."></textarea>
            </label>
            <button
              type="submit"
              :disabled="props.isSubmittingWorkflow || rejectReason.trim().length < 10"
              class="mt-3 inline-flex min-h-10 items-center justify-center rounded-lg bg-error px-4 py-2 text-sm font-semibold text-on-error disabled:cursor-not-allowed disabled:opacity-60">
              Kirim penolakan
            </button>
          </form>
        </details>
      </div>

      <section
        v-if="showUrgencyBanner"
        class="hidden items-start gap-3 rounded-lg border border-primary/20 bg-primary-container px-4 py-3 text-on-primary-container shadow-modern-sm lg:flex">
        <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
        <p class="text-sm font-medium leading-6">{{ urgencyBannerCopy }}</p>
      </section>

      <BookingMessagesTab
        :message-body="props.messageBody"
        :booking="props.booking"
        :messages="props.messages"
        :can-read-appointment-chat="props.canReadAppointmentChat"
        :can-write-appointment-chat="props.canWriteAppointmentChat"
        :is-realtime-connected="props.isRealtimeConnected"
        :is-loading-messages="props.isLoadingMessages"
        :is-sending-message="props.isSendingMessage"
        :is-submitting-workflow="props.isSubmittingWorkflow"
        :chat-error="props.chatError"
        :viewer-role="props.viewerRole"
        surface="embedded"
        @update:message-body="emit('update:messageBody', $event)"
        @approve-reschedule="emit('approve-reschedule', $event)"
        @decline-reschedule="(requestId, note) => emit('decline-reschedule', requestId, note)"
        @send="emit('send')" />
    </main>
  </div>

  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isMeetingLinkModalOpen"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm lg:items-center lg:py-6"
        role="presentation"
        @click.self="closeMeetingLinkModal">
        <section
          class="flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
          role="dialog"
          aria-modal="true"
          aria-labelledby="meeting-link-modal-title">
          <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
            <div class="min-w-0">
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Link meeting
              </p>
              <h2
                id="meeting-link-modal-title"
                class="mt-1 text-lg font-bold text-on-surface">
                {{ props.canManageMeetingLink ? "Kelola link meeting" : "Detail link meeting" }}
              </h2>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                {{ props.canManageMeetingLink
                  ? "Siapkan link meeting yang akan dipakai user saat window sesi dibuka."
                  : "Link meeting sudah tersedia untuk sesi ini dan tidak dapat diubah pada status booking saat ini." }}
              </p>
            </div>
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              aria-label="Tutup modal link meeting"
              @click="closeMeetingLinkModal">
              ×
            </button>
          </header>

          <form
            v-if="props.canManageMeetingLink"
            class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6"
            @submit.prevent="submitMeetingLink">
            <div class="grid gap-4">
              <label class="block text-sm font-medium text-on-surface">
                Meeting link
                <input
                  v-model="meetingLink"
                  type="url"
                  :disabled="props.isSubmittingWorkflow"
                  placeholder="https://..."
                  class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60" />
              </label>
              <label class="block text-sm font-medium text-on-surface">
                Platform
                <select
                  v-model="meetingPlatform"
                  :disabled="props.isSubmittingWorkflow"
                  class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60">
                  <option value="zoom">Zoom</option>
                  <option value="google_meet">Google Meet</option>
                  <option value="microsoft_teams">Microsoft Teams</option>
                  <option value="other">Other</option>
                </select>
              </label>
            </div>

            <p
              v-if="props.expertActionSuccess || props.expertActionError"
              class="mt-4 rounded-lg px-3 py-2 text-xs font-medium"
              :class="props.expertActionSuccess ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
              {{ props.expertActionSuccess ?? props.expertActionError }}
            </p>
          </form>

          <div
            v-else
            class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="rounded-lg bg-surface-container-low p-4">
              <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                {{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}
              </p>
              <a
                v-if="props.booking.meetingLink"
                :href="props.booking.meetingLink"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-3 inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-primary transition-colors hover:bg-surface-container">
                <Video class="h-4 w-4" />
                Buka link meeting
              </a>
              <p class="mt-3 text-sm leading-6 text-on-surface-variant">
                Link meeting tersedia sebagai informasi. Perubahan link hanya bisa dilakukan saat status booking mengizinkan.
              </p>
            </div>
          </div>

          <footer class="flex shrink-0 flex-col-reverse gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              @click="closeMeetingLinkModal">
              Tutup
            </button>
            <button
              v-if="props.canManageMeetingLink"
              type="button"
              :disabled="props.isSubmittingWorkflow || !meetingLink.trim()"
              class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
              @click="submitMeetingLink">
              <LinkIcon class="h-4 w-4" />
              Simpan
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>

  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isRescheduleModalOpen"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm lg:items-center lg:py-6"
        role="presentation"
        @click.self="closeRescheduleModal">
        <section
          class="flex max-h-[92dvh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
          role="dialog"
          aria-modal="true"
          aria-labelledby="reschedule-modal-title">
          <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
            <div class="min-w-0">
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Reschedule
              </p>
              <h2
                id="reschedule-modal-title"
                class="mt-1 text-lg font-bold text-on-surface">
                {{ rescheduleHeading }}
              </h2>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                {{ rescheduleDescription }}
              </p>
            </div>
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              aria-label="Tutup modal reschedule"
              @click="closeRescheduleModal">
              ×
            </button>
          </header>

          <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <form
              v-if="showRescheduleForm"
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
              v-if="props.workflowSuccess"
              class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-medium text-on-success-container">
              {{ props.workflowSuccess }}
            </p>
            <p
              v-if="props.workflowError"
              class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
              {{ props.workflowError }}
            </p>
          </div>

          <footer class="flex shrink-0 flex-col-reverse gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              @click="closeRescheduleModal">
              Tutup
            </button>
            <button
              v-if="showRescheduleForm"
              type="button"
              :disabled="!canSubmitRescheduleForm || props.isSubmittingWorkflow || !selectedSlotKey"
              class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
              @click="submitReschedule">
              {{ rescheduleSubmitLabel }}
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>
