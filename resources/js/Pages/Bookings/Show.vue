<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import axios from "axios";
import { Calendar, Grid2X2, Plus, Settings, UserCircle } from "lucide-vue-next";
import BookingActivityTab from "@/Components/Bookings/Detail/BookingActivityTab.vue";
import BookingDetailHeader from "@/Components/Bookings/Detail/BookingDetailHeader.vue";
import BookingMessagesTab from "@/Components/Bookings/Detail/BookingMessagesTab.vue";
import BookingOutcomesTab from "@/Components/Bookings/Detail/BookingOutcomesTab.vue";
import BookingOverviewTab from "@/Components/Bookings/Detail/BookingOverviewTab.vue";
import BookingPreparationTab from "@/Components/Bookings/Detail/BookingPreparationTab.vue";
import BookingSessionTab from "@/Components/Bookings/Detail/BookingSessionTab.vue";
import BookingWorkspaceTabs, {
  type BookingWorkspaceTab,
} from "@/Components/Bookings/Detail/BookingWorkspaceTabs.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useBookingCountdown } from "@/composables/bookings/useBookingCountdown";
import {
  useBookingMessages,
  type AppointmentMessage,
} from "@/composables/bookings/useBookingMessages";
import { useBookingWorkflow } from "@/composables/bookings/useBookingWorkflow";
import type { BookingShow, PageProps, User } from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  booking: BookingShow;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const userId = computed<number | null>(() => user.value?.id ?? null);
const activeTab = ref<string>("overview");
const isSyncingPayment = ref<boolean>(false);

const workspaceTabs: BookingWorkspaceTab[] = [
  { key: "overview", label: "Overview" },
  { key: "preparation", label: "Preparation" },
  { key: "session", label: "Session" },
  { key: "messages", label: "Messages" },
  { key: "outcomes", label: "Outcomes" },
  { key: "activity", label: "Activity" },
];

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("user.dashboard"),
    icon: Grid2X2,
    active: route().current("user.dashboard"),
  },
  {
    label: "My Bookings",
    href: route("bookings.index"),
    icon: Calendar,
    active: route().current("bookings.*"),
  },
  {
    label: "Profile",
    href: route("profile.edit"),
    icon: UserCircle,
  },
  {
    label: "Settings",
    href: route("profile.edit"),
    icon: Settings,
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "New Consultation",
  href: route("experts.index"),
  icon: Plus,
}));

const shouldSyncMidtransPayment = computed<boolean>(() => (
  props.booking.canContinuePayment && props.booking.transaction?.paymentGateway === "midtrans"
));

const isPendingExpert = computed<boolean>(() => props.booking.status === "pending_expert");
const isConfirmedSession = computed<boolean>(() => (
  props.booking.status === "confirmed" || props.booking.status === "in_progress"
));
const canUseAppointmentChat = computed<boolean>(() => (
  props.booking.transaction?.paymentStatus === "paid"
));
const appointmentChatHref = "#appointment-chat";
const supportHref = "#support-workflow";
const noteText = computed<string>(() => (
  props.booking.description?.trim() || "Belum ada brief kebutuhan konsultasi."
));

const {
  countdownLabel,
  joinAvailableLabel,
} = useBookingCountdown(props.booking);

const {
  workflowError,
  workflowSuccess,
  isSubmittingWorkflow,
  canContactSupport,
  canRequestReschedule,
  canRequestRefund,
  createSupportCase,
  requestReschedule,
  requestRefund,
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
} = useBookingMessages(props.booking.id, userId, canUseAppointmentChat);

const joinMeetingHelper = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return "Meeting sudah tersedia untuk sesi ini.";
  }

  if (props.booking.meetingLink) {
    return `Meeting akan aktif ${joinAvailableLabel.value}.`;
  }

  return "Meeting link akan tampil setelah expert mengonfirmasi sesi.";
});

const actionRequiredTitle = computed<string>(() => {
  if (!canUseAppointmentChat.value) {
    return "Selesaikan pembayaran";
  }

  if (props.booking.expertResponseState === "overdue") {
    return "Butuh eskalasi support";
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return "Konfirmasi expert belum masuk";
  }

  if (isPendingExpert.value) {
    return "Menunggu konfirmasi expert";
  }

  if (props.booking.showCountdown) {
    return "Sesi segera dimulai";
  }

  return "Persiapan sesi";
});

const actionRequiredMessage = computed<string>(() => {
  if (!canUseAppointmentChat.value) {
    return "Booking belum masuk alur sesi sampai pembayaran berhasil. Setelah paid, expert akan menerima notifikasi dan chat akan aktif.";
  }

  if (props.booking.expertResponseState === "overdue") {
    return "Waktu sesi sudah tiba tanpa konfirmasi expert. Hubungi support untuk penanganan jadwal, refund, atau reschedule.";
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return "Pembayaran berhasil, tapi expert belum mengonfirmasi sampai H-1 jam. Gunakan chat atau eskalasi ke support.";
  }

  if (isPendingExpert.value) {
    return "Pembayaran Anda berhasil. Expert sedang diminta mengonfirmasi booking ini sebelum link meeting bisa digunakan.";
  }

  if (props.booking.showCountdown) {
    return "Pastikan brief dan dokumen pendukung sudah siap. Tombol Join Meeting aktif pada window H-5 menit.";
  }

  return "Booking sudah terkonfirmasi. Simpan jadwal dan cek kembali meeting sebelum sesi dimulai.";
});

const reloadBookingFromRealtime = (): void => {
  router.reload({
    only: ["booking"],
  });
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

const logout = (): void => {
  router.post(route("logout"));
};

onMounted(async () => {
  await fetchMessages();

  window.Echo
    ?.private(`appointments.${props.booking.id}`)
    .listen(".appointment.updated", reloadBookingFromRealtime)
    .listen(".appointment.reminder.triggered", reloadBookingFromRealtime)
    .listen(".appointment.escalated", reloadBookingFromRealtime)
    .listen(".support-case.updated", reloadBookingFromRealtime)
    .listen(".refund-request.updated", reloadBookingFromRealtime)
    .listen(".reschedule-request.updated", reloadBookingFromRealtime)
    .listen(".appointment.message.sent", (payload: { message?: AppointmentMessage }) => {
      if (payload.message) {
        appendIncomingMessage(payload.message);
      }
    });

  await syncMidtransPayment();
});

onUnmounted(() => {
  window.Echo?.leave(`appointments.${props.booking.id}`);
});
</script>

<template>
  <Head title="Booking Details" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Client Portal"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <BookingDetailHeader
        :booking="props.booking"
        :is-syncing-payment="isSyncingPayment" />

      <BookingWorkspaceTabs
        v-model:active-tab="activeTab"
        :tabs="workspaceTabs" />

      <main class="mt-8">
        <BookingOverviewTab
          v-if="activeTab === 'overview'"
          :booking="props.booking"
          :action-required-title="actionRequiredTitle"
          :action-required-message="actionRequiredMessage"
          :can-use-appointment-chat="canUseAppointmentChat"
          :can-contact-support="canContactSupport"
          :is-submitting-workflow="isSubmittingWorkflow"
          :appointment-chat-href="appointmentChatHref"
          :support-href="supportHref"
          @contact-support="createSupportCase($event)" />

        <BookingPreparationTab
          v-else-if="activeTab === 'preparation'"
          :booking="props.booking"
          :note-text="noteText" />

        <BookingSessionTab
          v-else-if="activeTab === 'session'"
          :booking="props.booking"
          :countdown-label="countdownLabel"
          :join-available-label="joinAvailableLabel"
          :join-meeting-helper="joinMeetingHelper"
          :is-confirmed-session="isConfirmedSession"
          :can-request-reschedule="canRequestReschedule"
          :can-request-refund="canRequestRefund"
          :is-submitting-workflow="isSubmittingWorkflow"
          @reschedule="requestReschedule"
          @refund="requestRefund" />

        <BookingMessagesTab
          v-else-if="activeTab === 'messages'"
          v-model:message-body="messageBody"
          :messages="appointmentMessages"
          :can-use-appointment-chat="canUseAppointmentChat"
          :is-realtime-connected="isRealtimeConnected"
          :is-loading-messages="isLoadingMessages"
          :is-sending-message="isSendingMessage"
          :chat-error="chatError"
          @send="sendMessage" />

        <BookingOutcomesTab
          v-else-if="activeTab === 'outcomes'"
          :booking="props.booking"
          :can-contact-support="canContactSupport"
          :can-request-reschedule="canRequestReschedule"
          :can-request-refund="canRequestRefund"
          :is-submitting-workflow="isSubmittingWorkflow"
          :workflow-success="workflowSuccess"
          :workflow-error="workflowError"
          @contact-support="createSupportCase()"
          @reschedule="requestReschedule"
          @refund="requestRefund" />

        <BookingActivityTab
          v-else
          :booking="props.booking" />
      </main>
    </div>
  </DashboardShell>
</template>
