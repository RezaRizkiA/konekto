<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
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
  surface?: "card" | "embedded";
  fillHeight?: boolean;
}>();

const emit = defineEmits<{
  "update:messageBody": [value: string];
  "approve-reschedule": [rescheduleRequestId: number];
  "decline-reschedule": [rescheduleRequestId: number, note?: string | null];
  send: [];
}>();

const decliningRequestId = ref<number | null>(null);
const declineNote = ref<string>("");
const messageScrollContainer = ref<HTMLElement | null>(null);
const userIsNearBottom = ref<boolean>(true);
const forceScrollAfterNextMessage = ref<boolean>(false);
const messageCountBeforeSubmit = ref<number | null>(null);
const hasScrolledInitialMessages = ref<boolean>(false);
const showNewMessageButton = ref<boolean>(false);

const nearBottomThreshold = 100;
const isEmbeddedSurface = computed<boolean>(() => props.surface === "embedded");
const shouldFillHeight = computed<boolean>(() => isEmbeddedSurface.value && props.fillHeight === true);

const isNearBottom = (): boolean => {
  const container = messageScrollContainer.value;

  if (!container) {
    return true;
  }

  return container.scrollHeight - container.scrollTop - container.clientHeight <= nearBottomThreshold;
};

const scrollToBottom = async (): Promise<void> => {
  await nextTick();

  const container = messageScrollContainer.value;

  if (!container) {
    return;
  }

  container.scrollTop = container.scrollHeight;
  userIsNearBottom.value = true;
  showNewMessageButton.value = false;
};

const updateNearBottomState = (): void => {
  userIsNearBottom.value = isNearBottom();

  if (userIsNearBottom.value) {
    showNewMessageButton.value = false;
  }
};

const jumpToLatestMessage = (): void => {
  void scrollToBottom();
};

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

const formattedOldSchedule = (message: AppointmentMessage): string => {
  const request = currentReschedule(message);

  if (!request?.oldAppointmentDate || !request.oldStartTime || !request.oldEndTime) {
    return `${props.booking.formattedDate ?? props.booking.appointmentDate ?? "Tanggal sesi"} | ${props.booking.timeStr}`;
  }

  return `${request.oldAppointmentDate} | ${request.oldStartTime} - ${request.oldEndTime} WIB`;
};

const requestedByLabel = (message: AppointmentMessage): string => {
  const requestedBy = currentReschedule(message)?.requestedByRole;

  if (requestedBy === "expert") {
    return "Diajukan expert";
  }

  if (requestedBy === "user") {
    return "Diajukan user";
  }

  return "Diajukan";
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
      "mx-auto w-full max-w-2xl rounded-[1.35rem] border px-4 py-4 text-sm shadow-modern-sm",
      request ? statusToneClass(request.status) : "border-outline-variant bg-surface-container-lowest text-on-surface",
    ];
  }

  return [
    "flex w-full flex-col gap-1.5",
    message.isMine ? "items-end" : "items-start",
  ];
};

const messageBubbleClasses = (message: AppointmentMessage): Array<string> => [
  "max-w-[85%] rounded-[1.35rem] px-4 py-3 text-sm leading-6 shadow-modern-sm md:max-w-[70%]",
  message.isMine
    ? "rounded-br-md bg-primary-container text-on-primary-container"
    : "rounded-bl-md border border-outline-variant/70 bg-surface-container-lowest text-on-surface",
];

const messageMetaClasses = (message: AppointmentMessage): Array<string> => [
  "flex max-w-[85%] flex-wrap items-center gap-2 px-1 text-[11px] font-medium text-on-surface-variant md:max-w-[70%]",
  message.isMine ? "justify-end text-right" : "justify-start",
];

const authorRoleLabel = (message: AppointmentMessage): string => {
  if (message.authorRole === "expert") {
    return "Expert";
  }

  if (message.authorRole === "system") {
    return "Sistem";
  }

  return "User";
};

const realtimeLabel = computed<string>(() => {
  if (!props.canReadAppointmentChat) {
    return "Aktif setelah paid";
  }

  return props.isRealtimeConnected ? "Realtime aktif" : "Reconnecting";
});

const realtimeBadgeClasses = computed<string[]>(() => [
  "inline-flex w-fit shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold",
  props.canReadAppointmentChat && props.isRealtimeConnected
    ? "border-primary/20 bg-primary-container text-on-primary-container"
    : "border-outline-variant bg-surface-container-low text-on-surface-variant",
]);

const canSendMessage = computed<boolean>(() => (
  props.canWriteAppointmentChat && !props.isSendingMessage && Boolean(props.messageBody.trim())
));

const sendButtonClasses = computed<string[]>(() => [
  "inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors",
  canSendMessage.value
    ? "bg-primary text-on-primary shadow-modern-sm hover:bg-tertiary"
    : "cursor-not-allowed bg-surface-container-high text-on-surface-variant",
]);

const composerLabel = computed<string>(() => {
  if (props.isSendingMessage) {
    return "Mengirim";
  }

  return "Kirim";
});

const submitMessage = (): void => {
  if (!canSendMessage.value) {
    return;
  }

  messageCountBeforeSubmit.value = props.messages.length;
  forceScrollAfterNextMessage.value = true;
  showNewMessageButton.value = false;
  emit("send");
};

const submitOnEnter = (event: KeyboardEvent): void => {
  if (event.isComposing || event.key !== "Enter" || event.shiftKey) {
    return;
  }

  if (!canSendMessage.value) {
    return;
  }

  event.preventDefault();
  submitMessage();
};

watch(
  () => ({
    canRead: props.canReadAppointmentChat,
    isLoading: props.isLoadingMessages,
    messageCount: props.messages.length,
  }),
  async (state, previousState) => {
    if (!state.canRead) {
      showNewMessageButton.value = false;
      hasScrolledInitialMessages.value = false;
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;

      return;
    }

    if (state.isLoading) {
      return;
    }

    if (state.messageCount === 0) {
      showNewMessageButton.value = false;
      hasScrolledInitialMessages.value = false;
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;

      return;
    }

    if (!hasScrolledInitialMessages.value) {
      hasScrolledInitialMessages.value = true;
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;
      await scrollToBottom();

      return;
    }

    const previousMessageCount = previousState?.messageCount ?? 0;

    if (state.messageCount <= previousMessageCount) {
      return;
    }

    if (forceScrollAfterNextMessage.value || userIsNearBottom.value) {
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;
      await scrollToBottom();

      return;
    }

    showNewMessageButton.value = true;
  },
  { flush: "post", immediate: true },
);

watch(
  () => props.chatError,
  (chatError) => {
    if (chatError) {
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;
    }
  },
);

watch(
  () => props.isSendingMessage,
  (isSendingMessage, wasSendingMessage) => {
    if (isSendingMessage || !wasSendingMessage || !forceScrollAfterNextMessage.value) {
      return;
    }

    if (messageCountBeforeSubmit.value !== null && props.messages.length <= messageCountBeforeSubmit.value) {
      forceScrollAfterNextMessage.value = false;
      messageCountBeforeSubmit.value = null;
    }
  },
);

const emptyStateTitle = computed<string>(() => {
  if (props.viewerRole === "admin") {
    return "Belum ada percakapan";
  }

  return "Mulai koordinasi sesi";
});

const emptyStateHelper = computed<string>(() => {
  if (props.viewerRole === "admin") {
    return "Riwayat chat akan tampil di sini setelah user dan expert mulai berkoordinasi.";
  }

  return [
    emptyMessage.value,
    "Pesan tersimpan di konteks booking ini.",
  ].join(" ");
});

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
    :class="[
      'overflow-hidden border border-outline-variant/70 bg-surface-container-lowest shadow-modern-sm',
      isEmbeddedSurface ? 'rounded-xl' : 'rounded-[1.75rem]',
      shouldFillHeight ? 'lg:flex lg:h-full lg:min-h-0 lg:flex-col' : '',
    ]">
    <div
      :class="[
        isEmbeddedSurface ? 'px-4 pb-2 pt-4 sm:px-6 sm:pt-5' : 'px-4 pb-3 pt-4 sm:px-6 sm:pt-5',
        shouldFillHeight ? 'lg:shrink-0' : '',
      ]">
      <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
        <div class="min-w-0">
          <h2 class="text-lg font-semibold text-on-surface sm:text-xl">{{ chatTitle }}</h2>
          <p
            v-if="!isEmbeddedSurface"
            class="mt-1 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Chat appointment-scoped untuk konfirmasi, konteks sesi, dan koordinasi awal.
          </p>
        </div>
        <span :class="realtimeBadgeClasses">
          <MessageCircle class="h-4 w-4" />
          {{ realtimeLabel }}
        </span>
      </div>
    </div>

    <div
      :class="[
        isEmbeddedSurface ? 'px-2 pb-2 sm:px-5 sm:pb-3' : 'px-3 pb-3 sm:px-5',
        shouldFillHeight ? 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : '',
      ]">
      <div
        v-if="props.canReadAppointmentChat"
        :class="[
          'relative',
          shouldFillHeight ? 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : '',
        ]">
        <div
          ref="messageScrollContainer"
          :class="[
            'flex min-h-48 flex-col gap-4 overflow-y-auto border border-outline-variant/50 bg-surface-container-low',
            shouldFillHeight ? 'max-h-120 lg:min-h-0 lg:flex-1' : 'max-h-120',
            isEmbeddedSurface ? 'rounded-xl px-3 py-3 sm:px-5 sm:py-5' : 'rounded-3xl px-3 py-4 sm:px-5 sm:py-5',
          ]"
          @scroll="updateNearBottomState">
          <div
            v-if="props.isLoadingMessages && props.messages.length === 0"
            class="flex min-h-40 flex-col items-center justify-center rounded-[1.25rem] border border-outline-variant/60 bg-surface-container-lowest/80 px-4 py-6 text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
              <MessageCircle class="h-6 w-6" />
            </div>
            <p class="mt-3 text-sm font-semibold text-on-surface">Memuat chat...</p>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">Riwayat pesan sedang disiapkan.</p>
          </div>

          <div
            v-else-if="props.messages.length === 0"
            class="flex min-h-40 flex-col items-center justify-center rounded-[1.25rem] border border-dashed border-primary/30 bg-surface-container-lowest/80 px-5 py-7 text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-container text-on-primary-container shadow-modern-sm">
              <MessageCircle class="h-7 w-7" />
            </div>
            <p class="mt-4 text-base font-semibold text-on-surface">{{ emptyStateTitle }}</p>
            <p class="mt-2 max-w-sm text-sm leading-6 text-on-surface-variant">{{ emptyStateHelper }}</p>
          </div>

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
                    <p class="text-xs font-semibold text-on-surface-variant">Sistem</p>
                    <h3 class="mt-1 text-base font-semibold">{{ message.body }}</h3>
                    <div class="mt-3 grid gap-3 rounded-lg bg-surface-container-lowest/70 p-3 sm:grid-cols-2">
                      <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Jadwal saat ini</p>
                        <p class="mt-1 font-semibold leading-6">{{ formattedOldSchedule(message) }}</p>
                      </div>
                      <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Jadwal diajukan</p>
                        <p class="mt-1 font-semibold leading-6">{{ formattedSchedule(message) }}</p>
                      </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                      <span class="rounded-full bg-surface-container-lowest/80 px-3 py-1">{{ requestedByLabel(message) }}</span>
                      <span class="rounded-full bg-surface-container-lowest/80 px-3 py-1">{{ currentReschedule(message)?.statusLabel }}</span>
                      <span
                        v-if="currentReschedule(message)?.waitingOnLabel"
                        class="rounded-full bg-surface-container-lowest/80 px-3 py-1">
                        {{ currentReschedule(message)?.waitingOnLabel }}
                      </span>
                    </div>
                    <p class="mt-3 leading-6">
                      Alasan: {{ currentReschedule(message)?.reason }}
                    </p>
                    <p
                      v-if="currentReschedule(message)?.decisionNote"
                      class="mt-2 leading-6">
                      Catatan keputusan: {{ currentReschedule(message)?.decisionNote }}
                    </p>
                    <p
                      v-if="countdownLabel(message)"
                      class="mt-2 text-xs font-semibold text-on-surface-variant">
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
                      class="mt-2 w-full resize-none rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-primary"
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
              <div :class="messageMetaClasses(message)">
                <span>{{ message.authorName }}</span>
                <span>{{ authorRoleLabel(message) }}</span>
                <span v-if="message.createdAtLabel">{{ message.createdAtLabel }}</span>
              </div>
              <div :class="messageBubbleClasses(message)">
                <p class="whitespace-pre-line">{{ message.body }}</p>
              </div>
            </template>
          </article>
        </div>

        <button
          v-if="showNewMessageButton"
          type="button"
          class="absolute bottom-4 left-1/2 z-10 inline-flex min-h-10 -translate-x-1/2 items-center justify-center rounded-full border border-primary/20 bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          @click="jumpToLatestMessage">
          Pesan baru
        </button>
      </div>

      <p
        v-else
        class="rounded-[1.25rem] border border-outline-variant/70 bg-surface-container-low px-4 py-4 text-sm font-medium leading-6 text-on-surface-variant">
        {{ unavailableMessage }}
      </p>
    </div>

    <div
      :class="[
        isEmbeddedSurface ? 'px-2 pb-3 sm:px-5 sm:pb-5' : 'px-3 pb-4 sm:px-5 sm:pb-5',
        shouldFillHeight ? 'lg:shrink-0' : '',
      ]">
      <form
        v-if="props.canWriteAppointmentChat"
        :class="[
          'flex items-end gap-2 border border-outline-variant/70 bg-surface-container-lowest p-2 shadow-modern-sm focus-within:border-primary/70 focus-within:ring-2 focus-within:ring-primary/20',
          isEmbeddedSurface ? 'rounded-xl' : 'rounded-3xl',
        ]"
        @submit.prevent="submitMessage">
        <textarea
          :value="props.messageBody"
          rows="2"
          maxlength="1000"
          :placeholder="messagePlaceholder"
          class="min-h-11 flex-1 resize-none border-0 bg-transparent px-3 py-2 text-sm leading-6 text-on-surface placeholder:text-on-surface-variant focus:border-transparent focus:ring-0 disabled:cursor-not-allowed disabled:opacity-60"
          @input="updateMessageBody"
          @keydown="submitOnEnter" />
        <button
          type="submit"
          :disabled="props.isSendingMessage || !props.messageBody.trim()"
          :class="sendButtonClasses">
          <Send class="h-5 w-5" />
          <span>{{ composerLabel }}</span>
        </button>
      </form>

      <p
        v-else-if="props.canReadAppointmentChat"
        class="rounded-[1.25rem] border border-outline-variant/70 bg-surface-container-low px-4 py-3 text-sm font-medium leading-6 text-on-surface-variant">
        {{ lockedMessage }}
      </p>

      <p
        v-if="props.chatError"
        class="mt-3 rounded-[1.25rem] border border-error/20 bg-error-container px-4 py-3 text-sm font-medium leading-6 text-on-error-container">
        {{ props.chatError }}
      </p>
    </div>
  </section>
</template>
