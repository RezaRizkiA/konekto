<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import axios from "axios";
import {
  Calendar,
  CheckCircle2,
  ClipboardList,
  FileUp,
  Grid2X2,
  Headphones,
  Link2,
  MessageCircle,
  Plus,
  Send,
  ShieldQuestion,
  Settings,
  UploadCloud,
  UserCircle,
  Video,
} from "lucide-vue-next";
import BookingHelpCard from "@/Components/Bookings/BookingHelpCard.vue";
import BookingPaymentSummary from "@/Components/Bookings/BookingPaymentSummary.vue";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import type { BookingAvailableAction, BookingShow, PageProps, User } from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  booking: BookingShow;
}>();

interface AppointmentMessage {
  id: number;
  body: string;
  authorId: number;
  authorName: string;
  authorAvatar: string | null;
  authorRole: "user" | "expert";
  isMine: boolean;
  createdAt: string | null;
  createdAtLabel: string | null;
}

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const isSyncingPayment = ref<boolean>(false);
const now = ref<number>(Date.now());
const appointmentMessages = ref<AppointmentMessage[]>([]);
const messageBody = ref<string>("");
const isLoadingMessages = ref<boolean>(false);
const isSendingMessage = ref<boolean>(false);
const chatError = ref<string | null>(null);
const workflowError = ref<string | null>(null);
const workflowSuccess = ref<string | null>(null);
const isSubmittingWorkflow = ref<boolean>(false);
let countdownTimer: ReturnType<typeof window.setInterval> | null = null;
const isRealtimeConnected = ref<boolean>(Boolean(window.Echo));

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

const shouldSyncMidtransPayment = computed<boolean>(() => {
  return props.booking.canContinuePayment && props.booking.transaction?.paymentGateway === "midtrans";
});

const joinMeetingHelper = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return "Meeting sudah tersedia untuk sesi ini.";
  }

  if (props.booking.meetingLink) {
    return `Meeting akan aktif ${joinAvailableLabel.value}.`;
  }

  return "Meeting link akan tampil setelah expert mengonfirmasi sesi.";
});

const noteText = computed<string>(() => props.booking.description?.trim() || "Belum ada brief kebutuhan konsultasi.");
const isPendingExpert = computed<boolean>(() => props.booking.status === "pending_expert");
const isConfirmedSession = computed<boolean>(() => props.booking.status === "confirmed" || props.booking.status === "in_progress");
const canUseAppointmentChat = computed<boolean>(() => props.booking.transaction?.paymentStatus === "paid");
const appointmentChatHref = computed<string>(() => "#appointment-chat");
const supportHref = computed<string>(() => "#support-workflow");
const hasAvailableAction = (action: BookingAvailableAction): boolean => props.booking.availableActions.includes(action);
const canContactSupport = computed<boolean>(() => hasAvailableAction("contact_support"));
const canRequestReschedule = computed<boolean>(() => hasAvailableAction("request_reschedule"));
const canRequestRefund = computed<boolean>(() => hasAvailableAction("request_refund"));

const joinAvailableLabel = computed<string>(() => {
  const timestamp = Date.parse(props.booking.joinAvailableAt);

  if (Number.isNaN(timestamp)) {
    return "pada H-5 menit";
  }

  return `mulai ${new Intl.DateTimeFormat("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
    timeZone: "Asia/Jakarta",
  }).format(new Date(timestamp))} WIB`;
});

const countdownMs = computed<number>(() => {
  if (!props.booking.showCountdown || !props.booking.countdownTarget) {
    return 0;
  }

  const target = Date.parse(props.booking.countdownTarget);

  if (Number.isNaN(target)) {
    return 0;
  }

  return Math.max(target - now.value, 0);
});

const countdownLabel = computed<string>(() => {
  const totalSeconds = Math.ceil(countdownMs.value / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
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

const logout = (): void => {
  router.post(route("logout"));
};

const fetchMessages = async (): Promise<void> => {
  if (!canUseAppointmentChat.value) {
    return;
  }

  isLoadingMessages.value = true;

  try {
    const response = await axios.get<{ messages: AppointmentMessage[] }>(
      route("bookings.messages.index", { appointment: props.booking.id }),
    );
    appointmentMessages.value = response.data.messages;
    chatError.value = null;
  } catch {
    chatError.value = "Gagal memuat chat. Silakan coba lagi.";
  } finally {
    isLoadingMessages.value = false;
  }
};

const sendMessage = async (): Promise<void> => {
  const body = messageBody.value.trim();

  if (!body || isSendingMessage.value || !canUseAppointmentChat.value) {
    return;
  }

  isSendingMessage.value = true;

  try {
    const response = await axios.post<{ message: AppointmentMessage }>(
      route("bookings.messages.store", { appointment: props.booking.id }),
      { body },
    );
    appointmentMessages.value = [...appointmentMessages.value, response.data.message];
    messageBody.value = "";
    chatError.value = null;
  } catch {
    chatError.value = "Pesan gagal dikirim. Pastikan booking sudah paid dan coba lagi.";
  } finally {
    isSendingMessage.value = false;
  }
};

const createSupportCase = async (type = "manual_support", description = "User meminta bantuan dari detail booking."): Promise<void> => {
  if (isSubmittingWorkflow.value || !canContactSupport.value) {
    return;
  }

  isSubmittingWorkflow.value = true;

  try {
    await axios.post(route("bookings.support-cases.store", { appointment: props.booking.id }), {
      type,
      description,
    });
    workflowSuccess.value = "Support case sudah dibuka.";
    workflowError.value = null;
    router.reload({ only: ["booking"] });
  } catch {
    workflowError.value = "Gagal membuka support case. Silakan coba lagi.";
  } finally {
    isSubmittingWorkflow.value = false;
  }
};

const requestReschedule = async (): Promise<void> => {
  if (!canRequestReschedule.value || isSubmittingWorkflow.value) {
    return;
  }

  const reason = window.prompt("Alasan dan usulan jadwal reschedule:");

  if (!reason || reason.trim().length < 10 || isSubmittingWorkflow.value) {
    return;
  }

  isSubmittingWorkflow.value = true;

  try {
    await axios.post(route("bookings.reschedule-requests.store", { appointment: props.booking.id }), {
      reason: reason.trim(),
    });
    workflowSuccess.value = "Request reschedule sudah dikirim ke support.";
    workflowError.value = null;
    router.reload({ only: ["booking"] });
  } catch {
    workflowError.value = "Gagal mengirim request reschedule.";
  } finally {
    isSubmittingWorkflow.value = false;
  }
};

const requestRefund = async (): Promise<void> => {
  if (!canRequestRefund.value || isSubmittingWorkflow.value) {
    return;
  }

  const reason = window.prompt("Alasan refund request:");

  if (!reason || reason.trim().length < 10 || isSubmittingWorkflow.value) {
    return;
  }

  isSubmittingWorkflow.value = true;

  try {
    await axios.post(route("bookings.refund-requests.store", { appointment: props.booking.id }), {
      reason: reason.trim(),
    });
    workflowSuccess.value = "Refund request sudah dikirim ke support.";
    workflowError.value = null;
    router.reload({ only: ["booking"] });
  } catch {
    workflowError.value = "Gagal mengirim refund request.";
  } finally {
    isSubmittingWorkflow.value = false;
  }
};

const normalizeIncomingMessage = (message: AppointmentMessage): AppointmentMessage => {
  return {
    ...message,
    isMine: message.authorId === user.value?.id,
  };
};

const appendIncomingMessage = (message: AppointmentMessage): void => {
  if (appointmentMessages.value.some((existingMessage) => existingMessage.id === message.id)) {
    return;
  }

  appointmentMessages.value = [...appointmentMessages.value, normalizeIncomingMessage(message)];
};

const reloadBookingFromRealtime = (): void => {
  router.reload({
    only: ["booking"],
  });
};

onMounted(async () => {
  countdownTimer = window.setInterval(() => {
    now.value = Date.now();
  }, 1000);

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
});

onUnmounted(() => {
  if (countdownTimer) {
    window.clearInterval(countdownTimer);
  }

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
    <header class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
      <div>
        <nav class="mb-4 flex items-center gap-2 text-sm font-semibold text-on-surface-variant">
          <Link :href="route('bookings.index')" class="transition-colors hover:text-primary">My Bookings</Link>
          <span>/</span>
          <span class="text-primary">Details</span>
        </nav>
        <h1 class="text-3xl font-black tracking-normal text-primary md:text-4xl">Booking Details</h1>
        <p class="mt-2 text-base font-semibold text-on-surface-variant">ID: {{ props.booking.code }}</p>
      </div>

      <div class="flex flex-wrap gap-2">
        <BookingStatusPill :status="props.booking.status" :label="props.booking.statusLabel" />
        <BookingStatusPill
          v-if="props.booking.transaction?.paymentStatusLabel"
          :status="props.booking.transaction.paymentStatus"
          :label="isSyncingPayment ? 'Mengecek pembayaran...' : props.booking.transaction.paymentStatusLabel"
          kind="payment" />
      </div>
    </header>

    <section class="mt-8 rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Action Required</p>
          <h2 class="mt-2 text-2xl font-black text-primary">{{ actionRequiredTitle }}</h2>
          <p class="mt-2 max-w-3xl text-sm font-semibold leading-6 text-on-surface-variant">
            {{ actionRequiredMessage }}
          </p>
        </div>

        <div
          v-if="props.booking.showCountdown"
          class="rounded-lg bg-primary px-5 py-4 text-on-primary">
          <p class="text-xs font-black uppercase tracking-widest text-on-primary/75">Countdown</p>
          <p class="mt-1 text-3xl font-black tabular-nums">{{ countdownLabel }}</p>
        </div>
      </div>

      <div class="mt-5 grid gap-3 md:grid-cols-3">
        <div class="rounded-lg bg-surface-container-low p-4">
          <div class="flex items-center gap-2 text-sm font-black text-primary">
            <CheckCircle2 :class="['h-5 w-5', canUseAppointmentChat ? 'text-success' : 'text-on-surface-variant']" />
            {{ canUseAppointmentChat ? "Pembayaran Berhasil" : "Menunggu Pembayaran" }}
          </div>
          <p class="mt-2 text-xs font-semibold leading-5 text-on-surface-variant">
            {{ canUseAppointmentChat ? "Booking ini sudah masuk alur sesi karena transaksi paid." : "Chat dan konfirmasi expert aktif setelah transaksi paid." }}
          </p>
        </div>

        <div class="rounded-lg bg-surface-container-low p-4">
          <div class="flex items-center gap-2 text-sm font-black text-primary">
            <MessageCircle class="h-5 w-5" />
            Chat Expert
          </div>
          <p class="mt-2 text-xs font-semibold leading-5 text-on-surface-variant">
            Gunakan chat untuk konfirmasi, konteks sesi, atau koordinasi awal.
          </p>
          <a
            v-if="canUseAppointmentChat"
            :href="appointmentChatHref"
            class="mt-3 inline-flex text-xs font-black text-primary">
            Buka chat
          </a>
          <p
            v-else
            class="mt-3 text-xs font-black text-on-surface-variant">
            Aktif setelah paid
          </p>
        </div>

        <div
          :class="[
            'rounded-lg p-4',
            ['urgent_h1', 'overdue'].includes(props.booking.expertResponseState) ? 'bg-error-container text-on-error-container' : 'bg-surface-container-low',
          ]">
          <div class="flex items-center gap-2 text-sm font-black">
            <Headphones class="h-5 w-5" />
            Support Escalation
          </div>
          <p class="mt-2 text-xs font-semibold leading-5">
            Eskalasi tersedia saat expert belum merespons menjelang jadwal.
          </p>
          <a
            :href="supportHref"
            @click.prevent="createSupportCase(props.booking.expertResponseState === 'overdue' ? 'expert_no_response' : 'manual_support')"
            :class="[
              'mt-3 inline-flex text-xs font-black',
              canContactSupport ? 'text-primary' : 'pointer-events-none text-on-surface-variant',
            ]">
            {{ isSubmittingWorkflow ? "Memproses" : canContactSupport ? "Hubungi support" : "Tidak tersedia" }}
          </a>
        </div>
      </div>
    </section>

    <div class="mt-10 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(280px,0.44fr)_minmax(0,1fr)]">
      <aside class="space-y-6">
        <BookingSessionSummary :booking="props.booking" />

        <div class="space-y-3">
          <a
            v-if="props.booking.canJoinMeeting"
            :href="props.booking.meetingLink ?? '#'"
            target="_blank"
            class="flex min-h-14 items-center justify-center gap-3 rounded-lg bg-primary px-5 py-4 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
            <Video class="h-5 w-5" />
            Join Meeting
          </a>
          <button
            v-else
            type="button"
            disabled
            class="flex min-h-14 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg bg-primary/45 px-5 py-4 text-sm font-black text-on-primary shadow-modern-sm">
            <Video class="h-5 w-5" />
            {{ isConfirmedSession ? joinAvailableLabel : "Join Meeting" }}
          </button>
          <p class="text-center text-sm font-semibold text-on-surface-variant">{{ joinMeetingHelper }}</p>

          <button
            type="button"
            :disabled="!canRequestReschedule || isSubmittingWorkflow"
            @click="requestReschedule"
            class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-black text-primary transition-colors hover:bg-surface-container-low disabled:cursor-not-allowed disabled:text-on-surface-variant">
            <Calendar class="h-5 w-5" />
            Reschedule Session
          </button>

          <button
            v-if="canRequestRefund"
            type="button"
            :disabled="isSubmittingWorkflow"
            @click="requestRefund"
            class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-black text-error transition-colors hover:bg-error-container disabled:cursor-not-allowed disabled:text-on-surface-variant">
            <ShieldQuestion class="h-5 w-5" />
            Request Refund
          </button>

          <Link
            v-if="props.booking.canContinuePayment"
            :href="route('bookings.checkout', { appointment: props.booking.id })"
            class="flex min-h-12 items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
            Lanjutkan Pembayaran
          </Link>
        </div>

        <BookingPaymentSummary :booking="props.booking" />
      </aside>

      <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-4 border-b border-outline-variant pb-5 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="text-2xl font-black text-primary">Persiapan Sesi</h2>
            <p class="mt-1 text-sm font-semibold text-on-surface-variant">
              Lengkapi informasi penting sebelum konsultasi dimulai.
            </p>
          </div>
          <span class="w-fit rounded-lg bg-tertiary-container px-4 py-2 text-sm font-black text-on-tertiary-container">
            {{ props.booking.preparationProgress.completed }}/{{ props.booking.preparationProgress.total }} selesai
          </span>
        </div>

        <div class="mt-6 space-y-5">
          <article class="rounded-lg border border-outline-variant p-5">
            <div class="flex items-start gap-4">
              <ClipboardList class="mt-1 h-5 w-5 shrink-0 text-primary" />
              <div class="min-w-0">
                <h3 class="text-lg font-black text-primary">Brief kebutuhan konsultasi</h3>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant">{{ noteText }}</p>
                <button
                  type="button"
                  disabled
                  class="mt-4 text-sm font-black text-on-surface-variant">
                  Edit brief segera hadir
                </button>
              </div>
            </div>
          </article>

          <article class="rounded-lg border border-outline-variant p-5">
            <div class="flex items-start gap-4">
              <FileUp class="mt-1 h-5 w-5 shrink-0 text-primary" />
              <div class="min-w-0 flex-1">
                <h3 class="text-lg font-black text-primary">Upload dokumen pendukung</h3>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">PDF, PPT, atau Excel. Fitur upload akan tersedia pada versi berikutnya.</p>
                <div class="mt-4 flex min-h-36 cursor-not-allowed flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-low text-center">
                  <UploadCloud class="h-9 w-9 text-on-surface-variant" />
                  <p class="mt-3 text-sm font-semibold text-on-surface-variant">Drop files here or click to upload</p>
                  <p class="mt-2 text-xs font-black uppercase tracking-widest text-error">Segera hadir</p>
                </div>
              </div>
            </div>
          </article>

          <article class="grid gap-4 rounded-lg bg-surface-container-low p-5 sm:grid-cols-[1fr_auto] sm:items-center">
            <div class="flex items-start gap-4">
              <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
              <div>
                <h3 class="font-black text-primary">Cek jadwal</h3>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">Jadwal konsultasi tersimpan di detail booking Anda.</p>
              </div>
            </div>
            <button
              type="button"
              disabled
              class="rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-black text-on-surface-variant">
              Add to Calendar
            </button>
          </article>

          <article class="rounded-lg bg-surface-container-low p-5">
            <div class="flex items-start gap-4">
              <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
              <div class="min-w-0 flex-1">
                <h3 class="font-black text-primary">Cek link meeting</h3>
                <div class="mt-3 flex min-w-0 items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3">
                  <Link2 class="h-5 w-5 shrink-0 text-primary" />
                  <p class="truncate text-sm font-bold text-primary">
                    {{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}
                  </p>
                </div>
              </div>
            </div>
          </article>
        </div>
      </section>
    </div>

    <section
      id="appointment-chat"
      class="mt-8 rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
          <h2 class="text-2xl font-black text-primary">Chat Expert</h2>
          <p class="mt-2 text-sm font-semibold leading-6 text-on-surface-variant">
            Chat appointment-scoped untuk konfirmasi, konteks sesi, dan koordinasi awal.
          </p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-lg bg-surface-container-low px-4 py-2 text-xs font-black uppercase tracking-widest text-on-surface-variant">
          <MessageCircle class="h-4 w-4" />
          {{ canUseAppointmentChat ? (isRealtimeConnected ? "Realtime aktif" : "Reconnecting") : "Aktif setelah paid" }}
        </span>
      </div>

      <div
        v-if="canUseAppointmentChat"
        class="mt-5 flex max-h-96 flex-col gap-3 overflow-y-auto rounded-lg border border-outline-variant bg-surface-container-low p-4">
        <p
          v-if="isLoadingMessages && appointmentMessages.length === 0"
          class="py-8 text-center text-sm font-semibold text-on-surface-variant">
          Memuat chat...
        </p>

        <p
          v-else-if="appointmentMessages.length === 0"
          class="py-8 text-center text-sm font-semibold text-on-surface-variant">
          Belum ada pesan. Mulai dengan konfirmasi singkat ke expert.
        </p>

        <article
          v-for="message in appointmentMessages"
          :key="message.id"
          :class="[
            'max-w-[86%] rounded-lg px-4 py-3 text-sm shadow-modern-sm',
            message.isMine ? 'ml-auto bg-primary text-on-primary' : 'mr-auto bg-surface-container-lowest text-on-surface',
          ]">
          <div class="mb-1 flex items-center gap-2 text-xs font-black uppercase tracking-widest opacity-75">
            <span>{{ message.authorName }}</span>
            <span>{{ message.authorRole === "expert" ? "Expert" : "User" }}</span>
          </div>
          <p class="whitespace-pre-line leading-6">{{ message.body }}</p>
          <p class="mt-2 text-xs font-semibold opacity-70">{{ message.createdAtLabel }}</p>
        </article>
      </div>

      <form
        v-if="canUseAppointmentChat"
        class="mt-4 flex flex-col gap-3 md:flex-row"
        @submit.prevent="sendMessage">
        <textarea
          v-model="messageBody"
          rows="2"
          maxlength="1000"
          placeholder="Tulis pesan untuk expert..."
          class="min-h-12 flex-1 resize-none rounded-lg border-outline-variant bg-surface-container-lowest text-sm font-semibold text-on-surface shadow-modern-sm focus:border-primary focus:ring-primary" />
        <button
          type="submit"
          :disabled="isSendingMessage || !messageBody.trim()"
          class="inline-flex min-h-12 items-center justify-center gap-3 rounded-lg bg-primary px-6 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45">
          <Send class="h-5 w-5" />
          {{ isSendingMessage ? "Mengirim" : "Kirim" }}
        </button>
      </form>

      <p
        v-if="chatError"
        class="mt-3 rounded-lg bg-error-container px-3 py-2 text-xs font-semibold text-on-error-container">
        {{ chatError }}
      </p>
    </section>

    <section
      id="support-workflow"
      class="mt-8 rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
          <h2 class="text-2xl font-black text-primary">Support Workflow</h2>
          <p class="mt-2 text-sm font-semibold leading-6 text-on-surface-variant">
            Refund dan reschedule diproses sebagai request resmi agar status, keputusan, dan audit tetap jelas.
          </p>
        </div>
        <button
          type="button"
          :disabled="isSubmittingWorkflow || !canContactSupport"
          @click="createSupportCase()"
          class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-black text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45">
          <Headphones class="h-5 w-5" />
          {{ props.booking.supportCase ? "Update Support" : "Buka Support" }}
        </button>
      </div>

      <div class="mt-5 grid gap-4 lg:grid-cols-3">
        <article class="rounded-lg bg-surface-container-low p-4">
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Support Case</p>
          <h3 class="mt-2 font-black text-primary">
            {{ props.booking.supportCase?.subject ?? "Belum ada case aktif" }}
          </h3>
          <p class="mt-2 text-sm font-semibold text-on-surface-variant">
            {{ props.booking.supportCase ? `Status: ${props.booking.supportCase.status}` : "Buka case jika butuh bantuan resmi." }}
          </p>
        </article>

        <article class="rounded-lg bg-surface-container-low p-4">
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Reschedule</p>
          <h3 class="mt-2 font-black text-primary">
            {{ props.booking.rescheduleRequests.length }} request
          </h3>
          <p class="mt-2 text-sm font-semibold text-on-surface-variant">
            {{ props.booking.rescheduleRequests[0]?.status ?? "Belum ada request reschedule." }}
          </p>
          <button
            type="button"
            :disabled="!canRequestReschedule || isSubmittingWorkflow"
            @click="requestReschedule"
            class="mt-3 text-sm font-black text-primary disabled:text-on-surface-variant">
            Request reschedule
          </button>
        </article>

        <article class="rounded-lg bg-surface-container-low p-4">
          <p class="text-xs font-black uppercase tracking-widest text-on-surface-variant">Refund</p>
          <h3 class="mt-2 font-black text-primary">
            {{ props.booking.refundRequests.length }} request
          </h3>
          <p class="mt-2 text-sm font-semibold text-on-surface-variant">
            {{ props.booking.refundRequests[0]?.status ?? "Belum ada request refund." }}
          </p>
          <button
            type="button"
            :disabled="!canRequestRefund || isSubmittingWorkflow"
            @click="requestRefund"
            class="mt-3 text-sm font-black text-error disabled:text-on-surface-variant">
            Request refund
          </button>
        </article>
      </div>

      <p
        v-if="workflowSuccess"
        class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-semibold text-on-success-container">
        {{ workflowSuccess }}
      </p>
      <p
        v-if="workflowError"
        class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-semibold text-on-error-container">
        {{ workflowError }}
      </p>
    </section>

    <div id="help-center" class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
      <BookingHelpCard
        title="Butuh bantuan?"
        message="Hubungi tim support jika Anda mengalami kendala pada booking atau pembayaran."
        action-label="Hubungi CS"
        href="#help-center"
        :icon="Headphones" />
      <BookingHelpCard
        title="Kebijakan pembatalan"
        message="Pembatalan dan reschedule mengikuti status booking serta waktu sesi."
        action-label="Baca Detail"
        href="#cancellation-policy"
        :icon="ShieldQuestion" />
    </div>
  </DashboardShell>
</template>
