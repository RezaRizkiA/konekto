<script setup lang="ts">
import { computed, ref, watch } from "vue";
import type { Component } from "vue";
import axios from "axios";
import {
  AlertCircle,
  Calendar,
  CheckCircle2,
  Link as LinkIcon,
  Video,
  X,
  XCircle,
} from "lucide-vue-next";
import BookingSessionControlPanel from "@/Components/Bookings/Detail/BookingSessionControlPanel.vue";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import BookingMessagesTab from "@/Components/Bookings/Detail/BookingMessagesTab.vue";
import CalendarModal from "@/Components/Layout/App/CalendarModal.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import type { AppointmentMessage } from "@/composables/bookings/useBookingMessages";
import type { AvailableSlot, BookingShow } from "@/types";
import type {
  BookingMeetingLinkPayload,
  BookingRescheduleRequestPayload,
} from "@/composables/bookings/useBookingWorkflow";

interface SessionControlAction {
  key: "approve" | "complete" | "join" | "meeting-link" | "reschedule";
  label: string;
  icon: Component;
  enabled: boolean;
  disabledReason: string | null;
  statusLabel?: string;
  statusTone?: "ready" | "waiting" | "blocked" | "neutral";
  helperText?: string;
  detailText?: string;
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
const isRescheduleCalendarOpen = ref<boolean>(false);
const pendingPrimaryAction = ref<SessionControlAction | null>(null);
const meetingPlatformOptions = [
  { value: "zoom", label: "Zoom" },
  { value: "google_meet", label: "Google Meet" },
  { value: "microsoft_teams", label: "Microsoft Teams" },
  { value: "other", label: "Other" },
];

const latestReschedule = computed(() => props.booking.rescheduleRequests[0] ?? null);
const reschedulePolicy = computed(() => props.booking.reschedulePolicy);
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
const rescheduleQuotaLabel = computed<string>(() => (
  `${reschedulePolicy.value.used}/${reschedulePolicy.value.limit} digunakan`
));
const rescheduleActionStatusLabel = computed<string>(() => {
  if (canSubmitRescheduleForm.value) {
    return `${reschedulePolicy.value.used}/${reschedulePolicy.value.limit}`;
  }

  return reschedulePolicy.value.statusLabel;
});
const canSubmitRescheduleRequest = computed<boolean>(() => (
  canSubmitRescheduleForm.value &&
  Boolean(selectedSlotKey.value) &&
  rescheduleReason.value.trim().length >= 10
));
const canDecideLatestReschedule = computed<boolean>(() => (
  props.canDecideReschedule &&
  latestReschedule.value !== null &&
  latestReschedule.value.waitingOn === props.booking.viewerRole
));
const selectableSlots = computed<AvailableSlot[]>(() => availableSlots.value.filter((slot) => slot.isAvailable));
const visibleRescheduleSlots = computed<AvailableSlot[]>(() => selectableSlots.value.slice(0, 8));
const hiddenRescheduleSlotCount = computed<number>(() => (
  Math.max(selectableSlots.value.length - visibleRescheduleSlots.value.length, 0)
));
const selectedRescheduleSlot = computed<AvailableSlot | null>(() => {
  if (!selectedSlotKey.value) {
    return null;
  }

  return availableSlots.value.find((slot) => `${slot.dateIso}|${slot.startTime}` === selectedSlotKey.value) ?? null;
});
const selectedRescheduleScheduleLabel = computed<{ date: string; time: string } | null>(() => {
  const slot = selectedRescheduleSlot.value;

  if (!slot) {
    return null;
  }

  return {
    date: slot.day && slot.date ? `${slot.day}, ${slot.date}` : slot.dateIso,
    time: `${slot.startTime} - ${slot.endTime} WIB`,
  };
});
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
    return "Expert belum menyiapkan link meeting.";
  }

  if (!props.booking.canJoinMeeting) {
    return `Bisa digunakan ${props.joinAvailableLabel}.`;
  }

  return null;
});
const joinMeetingHelperText = computed<string>(() => {
  if (!hasMeetingLink.value) {
    return "Expert belum menyiapkan link meeting.";
  }

  if (!props.booking.canJoinMeeting) {
    return `Bisa digunakan ${props.joinAvailableLabel}.`;
  }

  return "Window join sedang aktif.";
});
const joinMeetingStatusLabel = computed<string>(() => {
  if (props.booking.canJoinMeeting && hasMeetingLink.value) {
    return "Aktif";
  }

  if (!hasMeetingLink.value) {
    return "Menunggu link";
  }

  return "Aktif H-5";
});
const meetingLinkDisabledReason = computed<string | null>(() => {
  if (!props.canManageMeetingLink && !hasMeetingLink.value) {
    return "Tersedia setelah booking dikonfirmasi.";
  }

  return null;
});
const meetingLinkHelperText = computed<string>(() => {
  if (hasMeetingLink.value) {
    return "Link meeting sudah tersimpan.";
  }

  if (props.canManageMeetingLink) {
    return "Tambahkan link agar user bisa join saat sesi dibuka.";
  }

  return "Tersedia setelah booking dikonfirmasi.";
});
const meetingLinkStatusLabel = computed<string>(() => {
  if (hasMeetingLink.value) {
    return "Tersimpan";
  }

  if (props.canManageMeetingLink) {
    return "Siapkan";
  }

  return "Menunggu konfirmasi";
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
const rescheduleActionHelperText = computed<string>(() => {
  if (canSubmitRescheduleForm.value) {
    return `Kuota ${reschedulePolicy.value.used}/${reschedulePolicy.value.limit} digunakan.`;
  }

  return reschedulePolicy.value.disabledReason
    ?? rescheduleActionDisabledReason.value
    ?? reschedulePolicy.value.statusLabel;
});
const rescheduleActionStatusTone = computed<SessionControlAction["statusTone"]>(() => {
  if (canSubmitRescheduleForm.value || latestReschedule.value !== null) {
    return "ready";
  }

  if (reschedulePolicy.value.statusLabel === "Limit" || reschedulePolicy.value.statusLabel === "H-24") {
    return "blocked";
  }

  return "waiting";
});
const joinAction = computed<SessionControlAction>(() => ({
  key: "join",
  label: "Join session",
  icon: Video,
  enabled: !isAdminViewer.value && props.booking.canJoinMeeting && hasMeetingLink.value,
  disabledReason: joinMeetingDisabledReason.value,
  statusLabel: joinMeetingStatusLabel.value,
  statusTone: props.booking.canJoinMeeting && hasMeetingLink.value ? "ready" : "waiting",
  helperText: joinMeetingHelperText.value,
  detailText: props.booking.canJoinMeeting && hasMeetingLink.value
    ? "Tombol ini membuka link meeting di tab baru."
    : joinMeetingDisabledReason.value ?? joinMeetingHelperText.value,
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
  statusLabel: meetingLinkStatusLabel.value,
  statusTone: hasMeetingLink.value ? "ready" : (props.canManageMeetingLink ? "neutral" : "waiting"),
  helperText: meetingLinkHelperText.value,
  detailText: hasMeetingLink.value
    ? "Link meeting ini akan digunakan tombol Join session saat window sesi dibuka."
    : meetingLinkDisabledReason.value ?? meetingLinkHelperText.value,
  run: openMeetingLinkModal,
}));
const rescheduleAction = computed<SessionControlAction>(() => ({
  key: "reschedule",
  label: rescheduleShortcutLabel.value,
  icon: Calendar,
  enabled: !isAdminViewer.value && (canSubmitRescheduleForm.value || latestReschedule.value !== null),
  disabledReason: rescheduleActionDisabledReason.value,
  statusLabel: rescheduleActionStatusLabel.value,
  statusTone: rescheduleActionStatusTone.value,
  helperText: rescheduleActionHelperText.value,
  detailText: reschedulePolicy.value.disabledReason
    ?? rescheduleActionDisabledReason.value
    ?? "Ajukan perubahan jadwal untuk diproses melalui persetujuan dua pihak.",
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
const primaryActionConfirmTitle = computed<string>(() => {
  if (pendingPrimaryAction.value?.key === "complete") {
    return "Tandai sesi selesai?";
  }

  return "Konfirmasi booking?";
});
const primaryActionConfirmMessage = computed<string>(() => {
  if (pendingPrimaryAction.value?.key === "complete") {
    return "Pastikan konsultasi sudah selesai. Setelah ditandai selesai, status sesi akan berubah dan user dapat melihat hasil sesi.";
  }

  return "User akan mendapat kepastian jadwal. Setelah dikonfirmasi, Anda bisa menambahkan link meeting untuk sesi ini.";
});
const primaryActionConfirmLabel = computed<string>(() => (
  pendingPrimaryAction.value?.label ?? "Konfirmasi"
));
const invokeAction = (action: SessionControlAction): void => {
  if (!action.enabled || props.isSubmittingWorkflow) {
    return;
  }

  if (action.key === "approve" || action.key === "complete") {
    pendingPrimaryAction.value = action;
    return;
  }

  action.run?.();
};
const closePrimaryActionConfirm = (): void => {
  if (props.isSubmittingWorkflow) {
    return;
  }

  pendingPrimaryAction.value = null;
};
const confirmPrimaryAction = (): void => {
  const action = pendingPrimaryAction.value;

  if (!action || props.isSubmittingWorkflow) {
    return;
  }

  action.run?.();
  pendingPrimaryAction.value = null;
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

const selectRescheduleSlot = (slot: AvailableSlot): void => {
  if (!slot.isAvailable) {
    return;
  }

  selectedSlotKey.value = `${slot.dateIso}|${slot.startTime}`;
  requestedAppointmentDate.value = slot.dateIso;
  requestedStartTime.value = slot.startTime;
  requestedEndTime.value = slot.endTime;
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

watch(
  () => props.workflowSuccess,
  (success) => {
    if (!success || !isRescheduleModalOpen.value) {
      return;
    }

    isRescheduleModalOpen.value = false;
    isRescheduleCalendarOpen.value = false;
    rescheduleReason.value = "";
    requestedAppointmentDate.value = "";
    requestedStartTime.value = "";
    requestedEndTime.value = "";
    selectedSlotKey.value = "";
  },
);

const submitReschedule = (): void => {
  if (!canSubmitRescheduleRequest.value) {
    return;
  }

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
  isRescheduleCalendarOpen.value = false;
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

      <BookingSessionControlPanel
        :title="isExpertViewer ? 'Panel kontrol konsultan' : 'Panel kontrol sesi'"
        :primary-action="primaryControlAction"
        :access-actions="accessActions"
        :schedule-actions="scheduleActions"
        :is-submitting-workflow="props.isSubmittingWorkflow"
        surface="section"
        @invoke="invokeAction" />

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

        <BookingSessionControlPanel
          :primary-action="primaryControlAction"
          :access-actions="accessActions"
          :schedule-actions="scheduleActions"
          :is-submitting-workflow="props.isSubmittingWorkflow"
          surface="embedded"
          @invoke="invokeAction" />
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
              <X class="h-5 w-5" />
            </button>
          </header>

          <form
            v-if="props.canManageMeetingLink"
            class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6"
            @submit.prevent="submitMeetingLink">
            <div class="grid gap-5">
              <label class="block text-sm font-semibold text-on-surface">
                Link meeting
                <input
                  v-model="meetingLink"
                  type="url"
                  :disabled="props.isSubmittingWorkflow"
                  placeholder="https://..."
                  class="mt-2 min-h-12 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:border-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60" />
                <span class="mt-2 block text-xs font-medium leading-5 text-on-surface-variant">
                  Link ini akan digunakan tombol Join session saat window sesi dibuka.
                </span>
              </label>

              <fieldset>
                <legend class="text-sm font-semibold text-on-surface">Platform</legend>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                  <button
                    v-for="option in meetingPlatformOptions"
                    :key="option.value"
                    type="button"
                    :disabled="props.isSubmittingWorkflow"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                    :class="meetingPlatform === option.value
                      ? 'border-primary bg-primary-container text-on-primary-container shadow-modern-sm'
                      : 'border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary/40 hover:text-primary'"
                    :aria-pressed="meetingPlatform === option.value"
                    @click="meetingPlatform = option.value">
                    {{ option.label }}
                  </button>
                </div>
              </fieldset>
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
              Simpan link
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
            <dl class="grid gap-3 rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3 sm:grid-cols-3">
              <div>
                <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Kuota</dt>
                <dd class="mt-1 text-sm font-semibold text-on-surface">{{ rescheduleQuotaLabel }}</dd>
              </div>
              <div>
                <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Batas pengajuan</dt>
                <dd class="mt-1 text-sm font-semibold text-on-surface">{{ reschedulePolicy.deadlineLabel }}</dd>
              </div>
              <div>
                <dt class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Status</dt>
                <dd
                  class="mt-1 text-sm font-semibold"
                  :class="canSubmitRescheduleForm ? 'text-primary' : 'text-on-surface-variant'">
                  {{ reschedulePolicy.statusLabel }}
                </dd>
              </div>
            </dl>
            <p
              v-if="!showRescheduleForm && reschedulePolicy.disabledReason"
              class="mt-3 rounded-lg bg-surface-container-low px-3 py-2 text-sm font-medium leading-6 text-on-surface-variant">
              {{ reschedulePolicy.disabledReason }}
            </p>

            <form
              v-if="showRescheduleForm"
              id="booking-reschedule-form"
              class="mt-5"
              @submit.prevent="submitReschedule">
              <div class="grid gap-4">
                <section class="grid gap-3">
                  <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                      <h3 class="text-sm font-semibold text-on-surface">Pilih slot tersedia expert</h3>
                      <p class="mt-1 text-xs leading-5 text-on-surface-variant">
                        Pilih salah satu slot cepat atau buka kalender lengkap.
                      </p>
                    </div>
                    <button
                      v-if="selectableSlots.length > 0"
                      type="button"
                      :disabled="props.isSubmittingWorkflow"
                      class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-xs font-semibold text-primary transition-colors hover:bg-surface-container disabled:cursor-not-allowed disabled:opacity-60"
                      @click="isRescheduleCalendarOpen = true">
                      Lihat kalender lengkap
                    </button>
                  </div>

                  <div
                    v-if="isLoadingSlots"
                    class="flex min-h-32 flex-col items-center justify-center rounded-lg border border-outline-variant bg-surface-container-low px-4 py-6 text-center">
                    <p class="text-sm font-semibold text-on-surface">Memuat slot...</p>
                    <p class="mt-1 text-xs leading-5 text-on-surface-variant">Jadwal tersedia sedang disiapkan.</p>
                  </div>

                  <div
                    v-else-if="slotsError"
                    class="flex min-h-32 flex-col items-center justify-center rounded-lg border border-error/25 bg-error-container/20 px-4 py-6 text-center">
                    <p class="text-sm font-semibold text-error">Slot gagal dimuat</p>
                    <p class="mt-1 text-xs leading-5 text-on-error-container/80">{{ slotsError }}</p>
                    <button
                      type="button"
                      class="mt-3 inline-flex min-h-9 items-center justify-center rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-on-primary"
                      @click="fetchAvailableSlots">
                      Coba lagi
                    </button>
                  </div>

                  <div
                    v-else-if="selectableSlots.length === 0"
                    class="flex min-h-32 flex-col items-center justify-center rounded-lg border border-outline-variant bg-surface-container-low px-4 py-6 text-center">
                    <p class="text-sm font-semibold text-on-surface">Belum ada slot tersedia</p>
                    <p class="mt-1 text-xs leading-5 text-on-surface-variant">
                      Coba cek kembali nanti atau koordinasikan jadwal melalui chat.
                    </p>
                  </div>

                  <div
                    v-else
                    class="grid grid-cols-2 gap-2.5"
                    role="radiogroup"
                    aria-label="Pilih waktu reschedule">
                    <button
                      v-for="slot in visibleRescheduleSlots"
                      :key="`${slot.dateIso}-${slot.startTime}-${slot.endTime}`"
                      type="button"
                      role="radio"
                      :aria-checked="selectedSlotKey === `${slot.dateIso}|${slot.startTime}`"
                      :aria-label="`${slot.day}, ${slot.date}, pukul ${slot.startTime} sampai ${slot.endTime} WIB${slot.isAvailable ? '' : ', tidak tersedia'}`"
                      :disabled="!slot.isAvailable || props.isSubmittingWorkflow"
                      class="flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-all"
                      :class="
                        !slot.isAvailable
                          ? 'cursor-not-allowed border-outline-variant bg-surface-container text-outline opacity-70'
                          : selectedSlotKey === `${slot.dateIso}|${slot.startTime}`
                            ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                            : 'border-outline-variant bg-surface-container-lowest hover:border-primary/50'
                      "
                      @click="selectRescheduleSlot(slot)">
                      <span
                        class="text-xs font-semibold"
                        :class="slot.isAvailable ? 'text-on-surface' : 'text-outline'">
                        {{ slot.day }}, {{ slot.date }}
                      </span>
                      <span
                        class="mt-0.5 text-sm font-bold"
                        :class="slot.isAvailable ? 'text-primary' : 'text-outline'">
                        {{ slot.startTime }} WIB
                      </span>
                      <span
                        v-if="slot.isSoldOut"
                        class="mt-1 rounded-full bg-surface-container-high px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-outline">
                        Sold Out
                      </span>
                    </button>
                  </div>

                  <p
                    v-if="hiddenRescheduleSlotCount > 0"
                    class="text-[11px] text-on-surface-variant">
                    +{{ hiddenRescheduleSlotCount }} slot lainnya di kalender lengkap.
                  </p>
                </section>

                <section class="rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3">
                  <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                    Jadwal dipilih
                  </p>
                  <template v-if="selectedRescheduleScheduleLabel">
                    <p class="mt-2 text-sm font-semibold text-on-surface">
                      {{ selectedRescheduleScheduleLabel.date }}
                    </p>
                    <p class="mt-1 text-sm text-on-surface-variant">
                      {{ selectedRescheduleScheduleLabel.time }}
                    </p>
                  </template>
                  <template v-else>
                    <p class="mt-2 text-sm font-semibold text-on-surface">Belum ada jadwal dipilih</p>
                    <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                      Pilih salah satu slot tersedia atau buka kalender lengkap.
                    </p>
                  </template>
                </section>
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
                  class="mt-2 min-h-32 w-full resize-none rounded-lg border border-outline-variant bg-surface-container-lowest p-3 text-sm leading-6 text-on-surface placeholder:text-on-surface-variant transition-colors focus:border-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60"></textarea>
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
              type="submit"
              form="booking-reschedule-form"
              :disabled="props.isSubmittingWorkflow || !canSubmitRescheduleRequest"
              class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
            >
              {{ rescheduleSubmitLabel }}
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>

  <Teleport to="body">
    <CalendarModal
      :show="isRescheduleCalendarOpen"
      :available-slots="selectableSlots"
      @close="isRescheduleCalendarOpen = false"
      @select="selectRescheduleSlot" />
  </Teleport>

  <ConfirmDialog
    :open="pendingPrimaryAction !== null"
    :title="primaryActionConfirmTitle"
    :message="primaryActionConfirmMessage"
    :confirm-label="primaryActionConfirmLabel"
    cancel-label="Batal"
    :loading="props.isSubmittingWorkflow"
    variant="primary"
    @close="closePrimaryActionConfirm"
    @confirm="confirmPrimaryAction" />
</template>
