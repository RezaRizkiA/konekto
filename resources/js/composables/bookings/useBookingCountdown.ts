import { computed, onMounted, onUnmounted, ref } from "vue";
import type { BookingShow } from "@/types";

export const useBookingCountdown = (booking: BookingShow) => {
  const now = ref<number>(Date.now());
  let countdownTimer: ReturnType<typeof window.setInterval> | null = null;

  const joinAvailableLabel = computed<string>(() => {
    const timestamp = Date.parse(booking.joinAvailableAt);

    if (Number.isNaN(timestamp)) {
      return "pada H-15 menit";
    }

    return `mulai ${new Intl.DateTimeFormat("id-ID", {
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
      timeZone: "Asia/Jakarta",
    }).format(new Date(timestamp))} WIB`;
  });

  const countdownMs = computed<number>(() => {
    if (!booking.showCountdown || !booking.countdownTarget) {
      return 0;
    }

    const target = Date.parse(booking.countdownTarget);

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

  onMounted(() => {
    countdownTimer = window.setInterval(() => {
      now.value = Date.now();
    }, 1000);
  });

  onUnmounted(() => {
    if (countdownTimer) {
      window.clearInterval(countdownTimer);
    }
  });

  return {
    countdownLabel,
    joinAvailableLabel,
  };
};
