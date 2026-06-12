import { computed, ref, type Ref } from "vue";
import axios from "axios";

export interface AppointmentMessage {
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

export const useBookingMessages = (
  bookingId: number,
  userId: Ref<number | null>,
  canReadAppointmentChat: Ref<boolean>,
  canWriteAppointmentChat: Ref<boolean>,
) => {
  const appointmentMessages = ref<AppointmentMessage[]>([]);
  const messageBody = ref<string>("");
  const isLoadingMessages = ref<boolean>(false);
  const isSendingMessage = ref<boolean>(false);
  const chatError = ref<string | null>(null);
  const isRealtimeConnected = ref<boolean>(Boolean(window.Echo));

  const normalizeIncomingMessage = (message: AppointmentMessage): AppointmentMessage => ({
    ...message,
    isMine: message.authorId === userId.value,
  });

  const fetchMessages = async (): Promise<void> => {
    if (!canReadAppointmentChat.value) {
      return;
    }

    isLoadingMessages.value = true;

    try {
      const response = await axios.get<{ messages: AppointmentMessage[] }>(
        route("bookings.messages.index", { appointment: bookingId }),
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

    if (!body || isSendingMessage.value || !canWriteAppointmentChat.value) {
      return;
    }

    isSendingMessage.value = true;

    try {
      const response = await axios.post<{ message: AppointmentMessage }>(
        route("bookings.messages.store", { appointment: bookingId }),
        { body },
      );
      appointmentMessages.value = [...appointmentMessages.value, response.data.message];
      messageBody.value = "";
      chatError.value = null;
    } catch {
      chatError.value = "Pesan gagal dikirim. Pastikan booking sudah paid dan masih aktif, lalu coba lagi.";
    } finally {
      isSendingMessage.value = false;
    }
  };

  const appendIncomingMessage = (message: AppointmentMessage): void => {
    if (appointmentMessages.value.some((existingMessage) => existingMessage.id === message.id)) {
      return;
    }

    appointmentMessages.value = [...appointmentMessages.value, normalizeIncomingMessage(message)];
  };

  const hasMessages = computed<boolean>(() => appointmentMessages.value.length > 0);

  return {
    appointmentMessages,
    messageBody,
    isLoadingMessages,
    isSendingMessage,
    chatError,
    isRealtimeConnected,
    hasMessages,
    appendIncomingMessage,
    fetchMessages,
    sendMessage,
  };
};
