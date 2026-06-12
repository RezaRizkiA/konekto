<script setup lang="ts">
import { MessageCircle, Send } from "lucide-vue-next";
import type { AppointmentMessage } from "@/composables/bookings/useBookingMessages";

const props = defineProps<{
  messages: AppointmentMessage[];
  messageBody: string;
  canReadAppointmentChat: boolean;
  canWriteAppointmentChat: boolean;
  isRealtimeConnected: boolean;
  isLoadingMessages: boolean;
  isSendingMessage: boolean;
  chatError: string | null;
}>();

const emit = defineEmits<{
  "update:messageBody": [value: string];
  send: [];
}>();

const updateMessageBody = (event: Event): void => {
  emit("update:messageBody", (event.target as HTMLTextAreaElement).value);
};
</script>

<template>
  <section
    id="appointment-chat"
    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
      <div>
        <h2 class="text-2xl font-semibold text-on-surface">Chat Expert</h2>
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
        Belum ada pesan. Mulai dengan konfirmasi singkat ke expert.
      </p>

      <article
        v-for="message in props.messages"
        :key="message.id"
        :class="[
          'max-w-[86%] rounded-lg px-4 py-3 text-sm shadow-modern-sm',
          message.isMine ? 'ml-auto bg-primary text-on-primary' : 'mr-auto bg-surface-container-lowest text-on-surface',
        ]">
        <div class="mb-1 flex items-center gap-2 text-xs font-semibold uppercase tracking-widest opacity-75">
          <span>{{ message.authorName }}</span>
          <span>{{ message.authorRole === "expert" ? "Expert" : "User" }}</span>
        </div>
        <p class="whitespace-pre-line leading-6">{{ message.body }}</p>
        <p class="mt-2 text-xs opacity-70">{{ message.createdAtLabel }}</p>
      </article>
    </div>

    <p
      v-else
      class="mt-5 rounded-lg border border-outline-variant bg-surface-container-low p-4 text-sm font-medium text-on-surface-variant">
      Chat expert akan tersedia setelah pembayaran berhasil.
    </p>

    <form
      v-if="props.canWriteAppointmentChat"
      class="mt-4 flex flex-col gap-3 md:flex-row"
      @submit.prevent="emit('send')">
      <textarea
        :value="props.messageBody"
        rows="2"
        maxlength="1000"
        placeholder="Tulis pesan untuk expert..."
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
      Riwayat chat masih bisa dibaca, tetapi pesan baru hanya bisa dikirim saat booking masih aktif.
    </p>

    <p
      v-if="props.chatError"
      class="mt-3 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
      {{ props.chatError }}
    </p>
  </section>
</template>
