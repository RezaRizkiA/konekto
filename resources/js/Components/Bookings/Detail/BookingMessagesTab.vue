<script setup lang="ts">
import { computed, ref } from "vue";
import { CalendarClock, CheckCircle2, MessageCircle, Send, XCircle } from "lucide-vue-next";
import type { AppointmentMessage } from "@/composables/bookings/useBookingMessages";
import type { BookingShow } from "@/types";

const props = defineProps<{
  messages: AppointmentMessage[];
  messageBody: string;
  canReadAppointmentChat: boolean;
  canWriteAppointmentChat: boolean;
  isRealtimeConnected: boolean;
  isLoadingMessages: boolean;
  isSendingMessage: boolean;
  isSubmittingWorkflow: boolean;
  chatError: string | null;
  booking: BookingShow;
  viewerRole: BookingShow["viewerRole"];
}>();

const emit = defineEmits<{
  "update:messageBody": [value: string];
  "approve-reschedule": [rescheduleRequestId: number];
  "decline-reschedule": [rescheduleRequestId: number, note?: string | null];
  send: [];
}>();

const decliningRequestId = ref<number | null>(null);
const declineNote = ref<string>("");

const updateMessageBody = (event: Event): void => {
  emit("update:messageBody", (event.target as HTMLTextAreaElement).value);
};

const chatTitle = computed<string>(() => {
  if (props.viewerRole === "expert") {
    return "Chat User";
  }

  if (props.viewerRole === "admin") {
    return "Chat Appointment";
  }

  return "Chat Expert";
});

const emptyMessage = computed<string>(() => {
  if (props.viewerRole === "expert") {
    return "Belum ada pesan. Mulai dengan konfirmasi singkat ke user.";
  }

  if (props.viewerRole === "admin") {
    return "Belum ada pesan di appointment ini.";
  }

  return "Belum ada pesan. Mulai dengan konfirmasi singkat ke expert.";
});

const lockedMessage = computed<string>(() => {
  if (props.viewerRole === "admin") {
    return "Admin dapat membaca chat sebagai audit context, tetapi tidak mengirim pesan dari halaman ini.";
  }

  return "Riwayat chat masih bisa dibaca, tetapi pesan baru hanya bisa dikirim saat booking masih aktif.";
});

const unavailableMessage = computed<string>(() => (
  props.viewerRole === "admin"
    ? "Chat akan tersedia setelah booking paid."
    : "Chat appointment akan tersedia setelah pembayaran berhasil."
));

const messagePlaceholder = computed<string>(() => (
  props.viewerRole === "expert"
    ? "Tulis pesan untuk user..."
    : "Tulis pesan untuk expert..."
));

const currentReschedule = (message: AppointmentMessage) => {
  const requestId = message.rescheduleRequest?.id;

  if (!requestId) {
    return null;
  }

  return props.booking.rescheduleRequests.find((request) => request.id === requestId) ?? message.rescheduleRequest ?? null;
};

const canDecideReschedule = (message: AppointmentMessage): boolean => {
  const request = currentReschedule(message);

  return Boolean(
    request &&
      props.booking.canDecideReschedule &&
      request.waitingOn === props.viewerRole &&
      ["pending_expert", "pending_user"].includes(request.status),
  );
};

const formattedSchedule = (message: AppointmentMessage): string => {
  const request = currentReschedule(message);

  if (!request?.requestedAppointmentDate || !request.requestedStartTime || !request.requestedEndTime) {
    return "Jadwal baru belum lengkap";
  }

  return `${request.requestedAppointmentDate} | ${request.requestedStartTime} - ${request.requestedEndTime} WIB`;
};

const countdownLabel = (message: AppointmentMessage): string | null => {
  const request = currentReschedule(message);

  if (!request?.expiresAt || !["pending_expert", "pending_user"].includes(request.status)) {
    return null;
  }

  const remainingMs = new Date(request.expiresAt).getTime() - new Date(props.booking.serverNow).getTime();

  if (remainingMs <= 0) {
    return "Menunggu auto-decline";
  }

  const totalMinutes = Math.floor(remainingMs / 60000);
  const hours = Math.floor(totalMinutes / 60).toString().padStart(2, "0");
  const minutes = (totalMinutes % 60).toString().padStart(2, "0");

  return `${hours}:${minutes}`;
};

const statusToneClass = (status: string): string => {
  if (status === "approved") {
    return "border-success/25 bg-success-container text-on-success-container";
  }

  if (status === "declined" || status === "expired") {
    return "border-error/25 bg-error-container text-on-error-container";
  }

  return "border-warning/25 bg-warning/10 text-on-surface";
};

const messageClasses = (message: AppointmentMessage): Array<string> | string => {
  if (message.type === "system") {
    const request = currentReschedule(message);

    return [
      "mx-auto w-full max-w-2xl rounded-lg border px-4 py-4 text-sm shadow-modern-sm",
      request ? statusToneClass(request.status) : "border-outline-variant bg-surface-container-lowest text-on-surface",
    ];
  }

  return [
    "max-w-[86%] rounded-lg px-4 py-3 text-sm shadow-modern-sm",
    message.isMine ? "ml-auto bg-primary text-on-primary" : "mr-auto bg-surface-container-lowest text-on-surface",
  ];
};

const submitDecline = (message: AppointmentMessage): void => {
  const request = currentReschedule(message);

  if (!request) {
    return;
  }

  emit("decline-reschedule", request.id, declineNote.value.trim() || null);
  decliningRequestId.value = null;
  declineNote.value = "";
};
</script>

<template>
  <section
    id="appointment-chat"
    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
      <div>
        <h2 class="text-2xl font-semibold text-on-surface">{{ chatTitle }}</h2>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Chat appointment-scoped untuk konfirmasi, konteks sesi, dan koordinasi awal.
        </p>
      </div>
      <span class="inline-flex w-fit items-center gap-2 rounded-lg bg-surface-container-low px-4 py-2 text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
        <MessageCircle class="h-4 w-4" />
        {{ props.canReadAppointmentChat ? (props.isRealtimeConnected ? "Realtime aktif" : "Reconnecting") : "Aktif setelah paid" }}
      </span>
    </div>

    <div
      v-if="props.canReadAppointmentChat"
      class="mt-5 flex max-h-96 flex-col gap-3 overflow-y-auto rounded-lg border border-outline-variant bg-surface-container-low p-4">
      <p
        v-if="props.isLoadingMessages && props.messages.length === 0"
        class="py-8 text-center text-sm font-medium text-on-surface-variant">
        Memuat chat...
      </p>

      <p
        v-else-if="props.messages.length === 0"
        class="py-8 text-center text-sm font-medium text-on-surface-variant">
        {{ emptyMessage }}
      </p>

      <article
        v-for="message in props.messages"
        :key="message.id"
        :class="messageClasses(message)">
        <template v-if="message.type === 'system' && currentReschedule(message)">
          <div class="flex flex-col gap-4">
            <div class="flex items-start gap-3">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest/80">
                <CalendarClock class="h-5 w-5" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-75">Sistem</p>
                <h3 class="mt-1 text-base font-semibold">{{ message.body }}</h3>
                <p class="mt-2 leading-6">
                  Jadwal baru: <span class="font-semibold">{{ formattedSchedule(message) }}</span>
                </p>
                <p class="mt-1 leading-6">
                  Alasan: {{ currentReschedule(message)?.reason }}
                </p>
                <p
                  v-if="countdownLabel(message)"
                  class="mt-2 text-xs font-semibold uppercase tracking-widest opacity-75">
                  Sisa waktu konfirmasi: {{ countdownLabel(message) }}
                </p>
              </div>
            </div>

            <div
              v-if="canDecideReschedule(message)"
              class="flex flex-wrap gap-2">
              <button
                type="button"
                :disabled="props.isSubmittingWorkflow"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-success px-4 py-2 text-sm font-semibold text-on-success disabled:cursor-not-allowed disabled:opacity-60"
                @click="emit('approve-reschedule', currentReschedule(message)!.id)">
                <CheckCircle2 class="h-4 w-4" />
                Terima Jadwal
              </button>
              <button
                type="button"
                :disabled="props.isSubmittingWorkflow"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-error-container px-4 py-2 text-sm font-semibold text-on-error-container disabled:cursor-not-allowed disabled:opacity-60"
                @click="decliningRequestId = currentReschedule(message)!.id">
                <XCircle class="h-4 w-4" />
                Tolak Jadwal
              </button>
            </div>

            <div
              v-if="decliningRequestId === currentReschedule(message)?.id"
              class="rounded-lg border border-outline-variant bg-surface-container-lowest/80 p-3 text-on-surface">
              <label class="block text-sm font-medium">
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
                  @click="submitDecline(message)">
                  Kirim penolakan
                </button>
                <button
                  type="button"
                  class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold"
                  @click="decliningRequestId = null">
                  Batal
                </button>
              </div>
            </div>

            <p
              v-if="!canDecideReschedule(message)"
              class="text-xs font-medium opacity-75">
              {{ currentReschedule(message)?.statusLabel }}
              <span v-if="currentReschedule(message)?.systemReason">- {{ currentReschedule(message)?.systemReason }}</span>
            </p>
          </div>
        </template>
        <template v-else>
        <div class="mb-1 flex items-center gap-2 text-xs font-semibold uppercase tracking-widest opacity-75">
          <span>{{ message.authorName }}</span>
          <span>{{ message.authorRole === "expert" ? "Expert" : message.authorRole === "system" ? "Sistem" : "User" }}</span>
        </div>
        <p class="whitespace-pre-line leading-6">{{ message.body }}</p>
        <p class="mt-2 text-xs opacity-70">{{ message.createdAtLabel }}</p>
        </template>
      </article>
    </div>

    <p
      v-else
      class="mt-5 rounded-lg border border-outline-variant bg-surface-container-low p-4 text-sm font-medium text-on-surface-variant">
      {{ unavailableMessage }}
    </p>

    <form
      v-if="props.canWriteAppointmentChat"
      class="mt-4 flex flex-col gap-3 md:flex-row"
      @submit.prevent="emit('send')">
      <textarea
        :value="props.messageBody"
        rows="2"
        maxlength="1000"
        :placeholder="messagePlaceholder"
        class="min-h-12 flex-1 resize-none rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface shadow-modern-sm focus:border-primary focus:ring-primary"
        @input="updateMessageBody" />
      <button
        type="submit"
        :disabled="props.isSendingMessage || !props.messageBody.trim()"
        class="inline-flex min-h-12 items-center justify-center gap-3 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45">
        <Send class="h-5 w-5" />
        {{ props.isSendingMessage ? "Mengirim" : "Kirim" }}
      </button>
    </form>

    <p
      v-else-if="props.canReadAppointmentChat"
      class="mt-4 rounded-lg bg-surface-container-low px-4 py-3 text-sm font-medium text-on-surface-variant">
      {{ lockedMessage }}
    </p>

    <p
      v-if="props.chatError"
      class="mt-3 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
      {{ props.chatError }}
    </p>
  </section>
</template>
