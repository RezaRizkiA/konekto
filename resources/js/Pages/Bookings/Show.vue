<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import axios from "axios";
import {
  Calendar,
  CalendarCheck,
  ClipboardList,
  Grid2X2,
  LifeBuoy,
  Plus,
  Settings,
  ShieldCheck,
  Star,
  UserCircle,
  Users,
} from "lucide-vue-next";
import BookingActivityTab from "@/Components/Bookings/Detail/BookingActivityTab.vue";
import BookingDetailHeader from "@/Components/Bookings/Detail/BookingDetailHeader.vue";
import BookingOutcomesTab from "@/Components/Bookings/Detail/BookingOutcomesTab.vue";
import BookingOverviewTab from "@/Components/Bookings/Detail/BookingOverviewTab.vue";
import BookingPreparationTab from "@/Components/Bookings/Detail/BookingPreparationTab.vue";
import BookingSessionRoomTab from "@/Components/Bookings/Detail/BookingSessionRoomTab.vue";
import BookingWorkspaceTabs, {
  type BookingWorkspaceTab,
} from "@/Components/Bookings/Detail/BookingWorkspaceTabs.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useBookingCountdown } from "@/composables/bookings/useBookingCountdown";
import { useBookingMessages } from "@/composables/bookings/useBookingMessages";
import { useBookingWorkflow } from "@/composables/bookings/useBookingWorkflow";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import { useUserDashboardNav } from "@/Pages/User/useUserDashboardNav";
import type { BookingShow, PageProps, User } from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  booking: BookingShow;
}>();

type OverviewTone = "danger" | "warning" | "success" | "neutral";
type OverviewActionVariant = "primary" | "secondary" | "danger";
type OverviewLifecycleState = "complete" | "active" | "pending" | "blocked";
type OverviewActionEvent =
  | "contact-support"
  | "approve-booking"
  | "reject-booking"
  | "complete-session";

interface OverviewAction {
  id: string;
  label: string;
  href?: string;
  tab?: string;
  external?: boolean;
  event?: OverviewActionEvent;
  variant?: OverviewActionVariant;
}

interface OverviewLifecycleStep {
  id: string;
  label: string;
  state: OverviewLifecycleState;
  tone?: OverviewTone;
}

const page = usePage<PageProps>();
const { t } = useI18n();
const { logout } = useLogout();
const user = computed<User | null>(() => page.props.auth.user);
const userId = computed<number | null>(() => user.value?.id ?? null);
const viewerRole = computed<BookingShow["viewerRole"]>(() => props.booking.viewerRole);
const isClient = computed<boolean>(() => viewerRole.value === "user");
const isAdmin = computed<boolean>(() => viewerRole.value === "admin");
const isExpert = computed<boolean>(() => viewerRole.value === "expert");
const expertNav = useExpertDashboardNav();
const userNav = useUserDashboardNav();
const usesClientNeedsCopy = computed<boolean>(() => !isClient.value);
const isSyncingPayment = ref<boolean>(false);
const preparationNotice = ref<string | null>(null);
let preparationNoticeTimer: number | null = null;

const preparationTabLabel = computed<string>(() => (
  usesClientNeedsCopy.value
    ? t("bookingDetails.tabs.clientNeeds")
    : t("bookingDetails.tabs.preparation")
));
const completePreparationActionLabel = computed<string>(() => (
  usesClientNeedsCopy.value
    ? t("bookingDetails.actions.reviewClientNeeds")
    : t("bookingDetails.actions.completePreparation")
));
const openPreparationActionLabel = computed<string>(() => (
  usesClientNeedsCopy.value
    ? t("bookingDetails.actions.openClientNeeds")
    : t("bookingDetails.actions.openPreparation")
));

const workspaceTabs = computed<BookingWorkspaceTab[]>(() => [
  { key: "overview", label: t("bookingDetails.tabs.overview") },
  { key: "preparation", label: preparationTabLabel.value },
  { key: "session-room", label: t("bookingDetails.tabs.sessionRoom") },
  { key: "outcomes", label: t("bookingDetails.tabs.outcomes") },
  { key: "activity", label: t("bookingDetails.tabs.activity") },
]);

const workspaceTabKeys = computed<string[]>(() => workspaceTabs.value.map((tab) => tab.key));
const readTabFromUrl = (): string => {
  if (typeof window === "undefined") {
    return "overview";
  }

  const tab = new URL(window.location.href).searchParams.get("tab");

  return tab !== null && workspaceTabKeys.value.includes(tab) ? tab : "overview";
};
const replaceTabQuery = (tab: string): void => {
  if (typeof window === "undefined") {
    return;
  }

  const url = new URL(window.location.href);

  if (tab === "overview") {
    url.searchParams.delete("tab");
  } else {
    url.searchParams.set("tab", tab);
  }

  window.history.replaceState(window.history.state, "", url);
};
const activeTab = ref<string>(readTabFromUrl());

const brandHref = computed<string>(() => {
  if (isAdmin.value) {
    return route("admin.dashboard");
  }

  if (isExpert.value) {
    return route("expert.dashboard");
  }

  return route("user.dashboard");
});

const navItems = computed<DashboardNavItem[]>(() => {
  if (isAdmin.value) {
    return [
      {
        label: "Dashboard",
        href: route("admin.dashboard"),
        icon: Grid2X2,
        active: route().current("admin.dashboard"),
      },
      {
        label: "Appointments",
        href: route("admin.appointments.index"),
        icon: ClipboardList,
        active: route().current("admin.appointments.*") || route().current("bookings.show"),
      },
      {
        label: "Support Queue",
        href: route("admin.support-queue.index"),
        icon: LifeBuoy,
        active: route().current("admin.support-queue.*"),
      },
      {
        label: "Experts",
        href: route("admin.experts.index"),
        icon: ShieldCheck,
        active: route().current("admin.experts.*"),
      },
      {
        label: "Users",
        href: route("admin.users.index"),
        icon: Users,
        active: route().current("admin.users.*"),
      },
      {
        label: "Settings",
        href: route("admin.settings.index"),
        icon: Settings,
        active: route().current("admin.settings.*"),
      },
    ];
  }

  if (isExpert.value) {
    return [
      {
        label: "Overview",
        href: route("expert.dashboard"),
        icon: Grid2X2,
        active: route().current("expert.dashboard"),
      },
      {
        label: "Daftar Konsultasi",
        href: route("expert.appointments.index"),
        icon: ClipboardList,
        active: route().current("expert.appointments.*") || route().current("bookings.show"),
      },
      {
        label: "Availability",
        href: route("expert.availability.index"),
        icon: CalendarCheck,
        active: route().current("expert.availability.*"),
      },
      {
        label: "Reviews",
        href: route("expert.reviews.index"),
        icon: Star,
        active: route().current("expert.reviews.*"),
      },
      {
        label: "Profil Expert",
        href: route("expert.profile.edit"),
        icon: UserCircle,
        active: route().current("expert.profile.*"),
      },
    ];
  }

  return [
    {
      label: t("dashboard.nav.overview"),
      href: route("user.dashboard"),
      icon: Grid2X2,
      active: route().current("user.dashboard"),
    },
    {
      label: t("dashboard.nav.myBookings"),
      href: route("bookings.index"),
      icon: Calendar,
      active: route().current("bookings.*"),
    },
    {
      label: t("dashboard.nav.profile"),
      href: route("profile.edit"),
      icon: UserCircle,
    },
    {
      label: t("dashboard.nav.settings"),
      href: route("profile.edit"),
      icon: Settings,
    },
  ];
});

const primaryAction = computed<DashboardPrimaryAction>(() => {
  if (isAdmin.value) {
    return {
      label: "Support Queue",
      href: route("admin.support-queue.index"),
      icon: LifeBuoy,
    };
  }

  if (isExpert.value) {
    return {
      label: "Atur Jadwal",
      href: route("expert.availability.index"),
      icon: CalendarCheck,
    };
  }

  return {
    label: t("dashboard.actions.newConsultation"),
    href: route("experts.index"),
    icon: Plus,
  };
});

const computedNavGroups = computed(() => {
  if (isExpert.value) {
    return expertNav.navGroups.value;
  }
  if (isClient.value) {
    return userNav.navGroups.value;
  }
  return undefined;
});

const computedNavItems = computed(() => {
  if (isExpert.value || isClient.value) {
    return undefined;
  }
  return navItems.value;
});

const computedPrimaryAction = computed(() => {
  if (isExpert.value) {
    return expertNav.primaryAction.value;
  }
  if (isClient.value) {
    return userNav.primaryAction.value;
  }
  return primaryAction.value;
});

const shouldSyncMidtransPayment = computed<boolean>(() => (
  props.booking.canContinuePayment && props.booking.transaction?.paymentGateway === "midtrans"
));

const isPendingExpert = computed<boolean>(() => props.booking.status === "pending_expert");
const isConfirmedSession = computed<boolean>(() => (
  props.booking.status === "confirmed" || props.booking.status === "in_progress"
));
const isFinalUnsuccessful = computed<boolean>(() => (
  ["cancelled", "rejected", "expired"].includes(props.booking.status ?? "")
));
const isCompleted = computed<boolean>(() => props.booking.status === "completed");
const canShowSupportShortcut = computed<boolean>(() => (
  props.booking.requiresSupportReview
    || ["urgent_h1", "overdue"].includes(props.booking.expertResponseState)
    || props.booking.supportCase !== null
));
const canReadAppointmentChat = computed<boolean>(() => (
  props.booking.transaction?.paymentStatus === "paid"
));
const canWriteAppointmentChat = computed<boolean>(() => (
  canReadAppointmentChat.value
    && ["pending_expert", "confirmed", "in_progress"].includes(props.booking.status ?? "")
    && !isAdmin.value
));
const noteText = computed<string>(() => (
  props.booking.description?.trim() || t("bookingDetails.fallbacks.noBrief")
));

const {
  countdownLabel,
  joinAvailableLabel,
} = useBookingCountdown(props.booking);

const {
  supportError,
  supportSuccess,
  rescheduleError,
  rescheduleSuccess,
  refundError,
  refundSuccess,
  expertActionError,
  expertActionSuccess,
  isSubmittingWorkflow,
  canContactSupport,
  canRequestReschedule,
  canRequestRefund,
  canRejectBooking,
  canManageMeetingLink,
  canCompleteSession,
  canProposeReschedule,
  canDecideReschedule,
  contactSupportDisabledReason,
  rescheduleDisabledReason,
  proposeRescheduleDisabledReason,
  refundDisabledReason,
  createSupportCase,
  requestReschedule,
  proposeReschedule,
  approveReschedule,
  declineReschedule,
  requestRefund,
  approveBooking,
  rejectBooking,
  updateMeetingLink,
  completeSession,
} = useBookingWorkflow(props.booking);

const {
  appointmentMessages,
  messageBody,
  isLoadingMessages,
  isSendingMessage,
  chatError,
  isRealtimeConnected,
  appendIncomingMessage,
  fetchMessages,
  sendMessage,
} = useBookingMessages(
  props.booking.id,
  userId,
  canReadAppointmentChat,
  canWriteAppointmentChat,
);

const joinMeetingHelper = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return t("bookingDetails.session.joinReady");
  }

  if (props.booking.meetingLink) {
    return t("bookingDetails.session.joinAvailable", { time: joinAvailableLabel.value });
  }

  return t("bookingDetails.session.meetingPending");
});

const sessionHasStarted = computed<boolean>(() => (
  new Date(props.booking.serverNow).getTime() >= new Date(props.booking.startsAt).getTime()
));

const actionRequiredTitle = computed<string>(() => {
  if (isAdmin.value) {
    return props.booking.activeWorkflow
      ? "Workflow membutuhkan review admin"
      : "Snapshot booking";
  }

  if (isExpert.value && isPendingExpert.value && sessionHasStarted.value && canReadAppointmentChat.value) {
    return "Koordinasikan jadwal lewat chat";
  }

  if (isExpert.value && props.booking.canApproveBooking) {
    return "Tinjau kebutuhan klien";
  }

  if (canDecideReschedule.value) {
    return "Review reschedule";
  }

  if (props.booking.canJoinMeeting && props.booking.meetingLink) {
    return "Window join sedang aktif";
  }

  if (isExpert.value && props.booking.canCompleteSession) {
    return "Sesi dapat diselesaikan";
  }

  if (props.booking.activeWorkflow) {
    return props.booking.activeWorkflow.label;
  }

  if (isCompleted.value) {
    return t("bookingDetails.currentState.completed.title");
  }

  if (isFinalUnsuccessful.value) {
    return t("bookingDetails.currentState.closed.title");
  }

  if (!canReadAppointmentChat.value) {
    return t("bookingDetails.currentState.payment.title");
  }

  if (props.booking.expertResponseState === "overdue") {
    return t("bookingDetails.currentState.overdue.title");
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return t("bookingDetails.currentState.urgent.title");
  }

  if (isPendingExpert.value) {
    return t("bookingDetails.currentState.pendingExpert.title");
  }

  if (props.booking.showCountdown) {
    return t("bookingDetails.currentState.countdown.title");
  }

  return usesClientNeedsCopy.value
    ? t("bookingDetails.currentState.clientNeeds.title")
    : t("bookingDetails.currentState.preparation.title");
});

const actionRequiredMessage = computed<string>(() => {
  if (isAdmin.value) {
    return props.booking.activeWorkflow
      ? "Buka Support Queue untuk memproses support case, refund, atau reschedule yang aktif."
      : "Gunakan halaman ini untuk membaca konteks lengkap booking dan audit trail.";
  }

  if (isExpert.value && isPendingExpert.value && sessionHasStarted.value && canReadAppointmentChat.value) {
    return "Jadwal sesi sudah lewat. Gunakan chat untuk konfirmasi jadwal baru dengan user sebelum mengambil keputusan booking.";
  }

  if (isExpert.value && props.booking.canApproveBooking) {
    return "Baca brief, konteks, pertanyaan, batasan, dan dokumen klien sebelum menerima atau menolak booking.";
  }

  if (canDecideReschedule.value) {
    return "Ada proposal reschedule yang menunggu keputusan Anda. Buka Ruang Sesi untuk melihat detail jadwal dan memberi keputusan.";
  }

  if (props.booking.canJoinMeeting && props.booking.meetingLink) {
    return "Window join sedang aktif. Gunakan tombol Join meeting untuk masuk ke sesi.";
  }

  if (isExpert.value && props.booking.canCompleteSession) {
    return "Jika konsultasi sudah selesai, tandai sesi selesai agar outcome dan deliverables bisa dipublikasikan.";
  }

  if (props.booking.activeWorkflow) {
    if (props.booking.activeWorkflow.type === "reschedule") {
      return "Request reschedule sedang diproses. Jadwal akan diperbarui setelah disetujui pihak yang bertanggung jawab.";
    }

    return "Refund request sedang ditinjau. Tim support akan memperbarui status sebelum proses payment gateway.";
  }

  if (isCompleted.value) {
    return t("bookingDetails.currentState.completed.message");
  }

  if (isFinalUnsuccessful.value) {
    return t("bookingDetails.currentState.closed.message");
  }

  if (!canReadAppointmentChat.value) {
    return t("bookingDetails.currentState.payment.message");
  }

  if (props.booking.expertResponseState === "overdue") {
    return t("bookingDetails.currentState.overdue.message");
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return t("bookingDetails.currentState.urgent.message");
  }

  if (isPendingExpert.value) {
    return t("bookingDetails.currentState.pendingExpert.message");
  }

  if (props.booking.showCountdown) {
    return t("bookingDetails.currentState.countdown.message");
  }

  return usesClientNeedsCopy.value
    ? t("bookingDetails.currentState.clientNeeds.message")
    : t("bookingDetails.currentState.preparation.message");
});

const milestoneTone = computed<OverviewTone>(() => {
  if (props.booking.expertResponseState === "overdue" || props.booking.requiresSupportReview) {
    return "danger";
  }

  if (isFinalUnsuccessful.value) {
    return "danger";
  }

  if (!canReadAppointmentChat.value || props.booking.expertResponseState === "urgent_h1" || isPendingExpert.value || props.booking.showCountdown) {
    return "warning";
  }

  if (canDecideReschedule.value) {
    return "warning";
  }

  if (props.booking.canJoinMeeting || isConfirmedSession.value || isCompleted.value) {
    return "success";
  }

  return "neutral";
});

const overviewPrimaryAction = computed<OverviewAction>(() => {
  if (isAdmin.value) {
    if (props.booking.canAdminReviewWorkflow) {
      return {
        id: "admin-support-queue",
        label: "Open Support Queue",
        href: route("admin.support-queue.index"),
        variant: "primary",
      };
    }

    return {
      id: "activity",
      label: t("bookingDetails.actions.viewAll"),
      tab: "activity",
      variant: "primary",
    };
  }

  if (isExpert.value) {
    if (isPendingExpert.value && sessionHasStarted.value && canReadAppointmentChat.value) {
      return {
        id: "messages",
        label: "Chat user",
        tab: "session-room",
        variant: "primary",
      };
    }

    if (props.booking.canApproveBooking) {
      return {
        id: "preparation",
        label: openPreparationActionLabel.value,
        tab: "preparation",
        variant: "primary",
      };
    }

    if (canDecideReschedule.value) {
      return {
        id: "reschedule",
        label: "Review reschedule",
        tab: "session-room",
        variant: "primary",
      };
    }

    if (props.booking.canJoinMeeting && props.booking.meetingLink) {
      return {
        id: "join-meeting",
        label: t("bookingDetails.actions.joinMeeting"),
        href: props.booking.meetingLink,
        external: true,
        variant: "primary",
      };
    }

    if (props.booking.canCompleteSession) {
      return {
        id: "complete-session",
        label: "Tandai sesi selesai",
        event: "complete-session",
        variant: "primary",
      };
    }

    if (props.booking.canManageMeetingLink) {
      return {
        id: "meeting-link",
        label: props.booking.meetingLink ? "Kelola link meeting" : "Siapkan link meeting",
        tab: "session-room",
        variant: "primary",
      };
    }

    if (isCompleted.value) {
      return {
        id: "outcomes",
        label: t("bookingDetails.actions.viewOutcomes"),
        tab: "outcomes",
        variant: "primary",
      };
    }

    return {
      id: "session",
      label: t("bookingDetails.actions.viewSession"),
      tab: "session-room",
      variant: "primary",
    };
  }

  if (isCompleted.value || isFinalUnsuccessful.value) {
    return {
      id: "outcomes",
      label: t("bookingDetails.actions.viewOutcomes"),
      tab: "outcomes",
      variant: "primary",
    };
  }

  if (props.booking.canContinuePayment) {
    return {
      id: "continue-payment",
      label:
        props.booking.transaction?.paymentStatus === "failed"
          ? t("bookingDetails.actions.retryPayment")
          : t("bookingDetails.actions.continuePayment"),
      href: route("bookings.checkout", { appointment: props.booking.id }),
      variant: "primary",
    };
  }

  if (canDecideReschedule.value) {
    return {
      id: "reschedule",
      label: "Review reschedule",
      tab: "session-room",
      variant: "primary",
    };
  }

  if (props.booking.canJoinMeeting && props.booking.meetingLink) {
    return {
      id: "join-meeting",
      label: t("bookingDetails.actions.joinMeeting"),
      href: props.booking.meetingLink,
      external: true,
      variant: "primary",
    };
  }

  if (props.booking.expertResponseState === "overdue") {
    return {
      id: "contact-support",
      label: t("bookingDetails.actions.contactSupport"),
      event: "contact-support",
      variant: "danger",
    };
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return {
      id: "contact-support",
      label: t("bookingDetails.actions.contactSupport"),
      event: "contact-support",
      variant: "danger",
    };
  }

  if (isPendingExpert.value && canReadAppointmentChat.value) {
    return {
      id: "preparation",
      label: completePreparationActionLabel.value,
      tab: "preparation",
      variant: "primary",
    };
  }

  if (props.booking.showCountdown || isConfirmedSession.value) {
    return {
      id: "session",
      label: t("bookingDetails.actions.viewSession"),
      tab: "session-room",
      variant: "primary",
    };
  }

  return {
    id: "preparation",
    label: openPreparationActionLabel.value,
    tab: "preparation",
    variant: "primary",
  };
});

const overviewSupportAction = computed<OverviewAction | null>(() => {
  if (!isClient.value) {
    return null;
  }

  if (!canShowSupportShortcut.value || overviewPrimaryAction.value.id === "contact-support") {
    return null;
  }

  return {
    id: "contact-support",
    label: t("bookingDetails.actions.contactSupport"),
    event: "contact-support",
    variant: "secondary",
  };
});

const handleOverviewAction = async (event: OverviewActionEvent): Promise<void> => {
  if (event === "contact-support") {
    activeTab.value = "activity";
    return;
  }

  if (event === "approve-booking") {
    await approveBooking();
    return;
  }

  if (event === "complete-session") {
    await completeSession();
    return;
  }

  if (event === "reject-booking") {
    activeTab.value = "session-room";
  }
};

const overviewLifecycleSteps = computed<OverviewLifecycleStep[]>(() => {
  const status = props.booking.status;
  const paymentPaid = props.booking.transaction?.paymentStatus === "paid";
  const confirmed = ["confirmed", "in_progress", "completed"].includes(status ?? "");
  const inSession = status === "in_progress";
  const completed = status === "completed";
  const blocked = props.booking.requiresSupportReview || props.booking.expertResponseState === "overdue";
  const closed = isFinalUnsuccessful.value;

  return [
    {
      id: "requested",
      label: t("bookingDetails.lifecycle.requested"),
      state: "complete",
      tone: "success",
    },
    {
      id: "paid",
      label: t("bookingDetails.lifecycle.paid"),
      state: paymentPaid ? "complete" : "active",
      tone: paymentPaid ? "success" : "warning",
    },
    {
      id: "confirmed",
      label: t("bookingDetails.lifecycle.confirmed"),
      state: confirmed ? "complete" : (blocked || closed) ? "blocked" : paymentPaid ? "active" : "pending",
      tone: confirmed ? "success" : (blocked || closed) ? "danger" : paymentPaid ? "warning" : "neutral",
    },
    {
      id: "in-session",
      label: t("bookingDetails.lifecycle.inSession"),
      state: completed ? "complete" : closed ? "blocked" : inSession ? "active" : "pending",
      tone: completed || inSession ? "success" : closed ? "danger" : "neutral",
    },
    {
      id: "completed",
      label: closed ? t("bookingDetails.lifecycle.closed") : t("bookingDetails.lifecycle.completed"),
      state: completed ? "complete" : closed ? "blocked" : "pending",
      tone: completed ? "success" : closed ? "danger" : "neutral",
    },
  ];
});

const reloadBookingFromRealtime = (): void => {
  router.reload({
    only: ["booking"],
  });
};

const handlePreparationSubmitted = (message: string): void => {
  preparationNotice.value = message;
  activeTab.value = "overview";

  if (preparationNoticeTimer !== null) {
    window.clearTimeout(preparationNoticeTimer);
  }

  preparationNoticeTimer = window.setTimeout(() => {
    preparationNotice.value = null;
    preparationNoticeTimer = null;
  }, 6000);
};

const syncMidtransPayment = async (): Promise<void> => {
  if (!shouldSyncMidtransPayment.value) {
    return;
  }

  isSyncingPayment.value = true;

  try {
    await axios.post(route("bookings.midtrans.sync-status", { appointment: props.booking.id }));
    router.reload({ only: ["booking"] });
  } catch {
    // Keep the current state if Midtrans cannot be reached.
  } finally {
    isSyncingPayment.value = false;
  }
};

watch(
  () => activeTab.value,
  async (tab) => {
    replaceTabQuery(tab);

    if (tab === "session-room") {
      await fetchMessages();
    }
  },
  { immediate: true },
);

onMounted(async () => {
  window.Echo
    ?.private(`appointments.${props.booking.id}`)
    .listen(".appointment.updated", reloadBookingFromRealtime)
    .listen(".appointment.reminder.triggered", reloadBookingFromRealtime)
    .listen(".appointment.escalated", reloadBookingFromRealtime)
    .listen(".support-case.updated", reloadBookingFromRealtime)
    .listen(".refund-request.updated", reloadBookingFromRealtime)
    .listen(".reschedule-request.updated", reloadBookingFromRealtime)
    .listen(".appointment.message.sent", (payload: { message?: unknown }) => {
      if (payload.message) {
        appendIncomingMessage(payload.message as Parameters<typeof appendIncomingMessage>[0]);
      }
    });

  await syncMidtransPayment();
});

onUnmounted(() => {
  window.Echo?.leave(`appointments.${props.booking.id}`);

  if (preparationNoticeTimer !== null) {
    window.clearTimeout(preparationNoticeTimer);
  }
});
</script>

<template>
  <Head :title="t('bookingDetails.pageTitle')" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="brandHref"
    :nav-items="computedNavItems"
    :nav-groups="computedNavGroups"
    :primary-action="computedPrimaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <BookingDetailHeader
        :booking="props.booking" />

      <BookingWorkspaceTabs
        v-model:active-tab="activeTab"
        :tabs="workspaceTabs" />

      <div
        v-if="preparationNotice"
        class="mt-6 rounded-lg border border-success/25 bg-success-container px-4 py-3 text-sm font-medium text-on-success-container">
        {{ preparationNotice }}
      </div>

      <main class="mt-8">
        <BookingOverviewTab
          v-if="activeTab === 'overview'"
          :booking="props.booking"
          :action-required-title="actionRequiredTitle"
          :action-required-message="actionRequiredMessage"
          :milestone-tone="milestoneTone"
          :primary-action="overviewPrimaryAction"
          :support-action="overviewSupportAction"
          :lifecycle-steps="overviewLifecycleSteps"
          :is-submitting-workflow="isSubmittingWorkflow"
          :workflow-success="expertActionSuccess"
          :workflow-error="expertActionError"
          @action="handleOverviewAction"
          @open-tab="activeTab = $event" />

        <BookingPreparationTab
          v-else-if="activeTab === 'preparation'"
          :booking="props.booking"
          :note-text="noteText"
          :is-submitting-workflow="isSubmittingWorkflow"
          :expert-action-success="expertActionSuccess"
          :expert-action-error="expertActionError"
          @submitted="handlePreparationSubmitted"
          @approve-booking="approveBooking"
          @reject-booking="rejectBooking" />

        <BookingSessionRoomTab
          v-else-if="activeTab === 'session-room'"
          v-model:message-body="messageBody"
          :booking="props.booking"
          :messages="appointmentMessages"
          :countdown-label="countdownLabel"
          :join-available-label="joinAvailableLabel"
          :join-meeting-helper="joinMeetingHelper"
          :is-confirmed-session="isConfirmedSession"
          :can-read-appointment-chat="canReadAppointmentChat"
          :can-write-appointment-chat="canWriteAppointmentChat"
          :can-request-reschedule="canRequestReschedule"
          :can-propose-reschedule="canProposeReschedule"
          :can-decide-reschedule="canDecideReschedule"
          :can-manage-meeting-link="canManageMeetingLink"
          :can-complete-session="canCompleteSession"
          :reschedule-disabled-reason="rescheduleDisabledReason"
          :propose-reschedule-disabled-reason="proposeRescheduleDisabledReason"
          :is-realtime-connected="isRealtimeConnected"
          :is-loading-messages="isLoadingMessages"
          :is-sending-message="isSendingMessage"
          :is-submitting-workflow="isSubmittingWorkflow"
          :workflow-success="rescheduleSuccess"
          :workflow-error="rescheduleError"
          :expert-action-success="expertActionSuccess"
          :expert-action-error="expertActionError"
          :chat-error="chatError"
          :viewer-role="viewerRole"
          @complete-session="completeSession"
          @update-meeting-link="updateMeetingLink"
          @approve-reschedule="approveReschedule"
          @decline-reschedule="declineReschedule"
          @reschedule="requestReschedule"
          @propose-reschedule="proposeReschedule"
          @send="sendMessage" />

        <BookingOutcomesTab
          v-else-if="activeTab === 'outcomes'"
          :booking="props.booking" />

        <BookingActivityTab
          v-else
          :booking="props.booking"
          :can-contact-support="canContactSupport"
          :can-request-reschedule="canRequestReschedule"
          :can-request-refund="canRequestRefund"
          :contact-support-disabled-reason="contactSupportDisabledReason"
          :reschedule-disabled-reason="rescheduleDisabledReason"
          :refund-disabled-reason="refundDisabledReason"
          :is-submitting-workflow="isSubmittingWorkflow"
          :support-success="supportSuccess"
          :support-error="supportError"
          :refund-success="refundSuccess"
          :refund-error="refundError"
          @contact-support="createSupportCase"
          @open-session="activeTab = 'session-room'"
          @refund="requestRefund" />
      </main>
    </div>
  </DashboardShell>
</template>
