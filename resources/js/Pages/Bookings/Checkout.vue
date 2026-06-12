<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import axios from "axios";
import AppLayout from "@/Layouts/AppLayout.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import type {
  BookingShow,
  MidtransSnapCallbacks,
  MidtransSnapResponse,
} from "@/types";

declare global {
  interface Window {
    snap?: {
      pay: (token: string, callbacks?: MidtransSnapCallbacks) => void;
    };
  }
}

const props = defineProps<{
  booking: BookingShow;
  midtransClientKey: string | null;
  midtransSnapScriptUrl: string;
}>();

const isPaying = ref<boolean>(false);
const isCancelling = ref<boolean>(false);
const isCancelConfirmOpen = ref<boolean>(false);
const isLeaveCheckoutConfirmOpen = ref<boolean>(false);
const pendingCheckoutDestination = ref<"booking-detail" | "expert" | null>(null);
const paymentError = ref<string | null>(null);
const paymentNotice = ref<string | null>(null);
const serverMarkedExpired = ref<boolean>(false);
const now = ref<number>(Date.now());
let snapScriptPromise: Promise<void> | null = null;
let expiryTimer: number | null = null;

const expertName = computed<string>(() => props.booking.expert.name ?? "Expert Konekto");
const expertTitle = computed<string>(() => props.booking.expert.profession ?? "Konekto Expert");
const sessionType = computed<string>(() => `${props.booking.packageName} (Virtual Meet)`);
const noteText = computed<string>(() => props.booking.description?.trim() || "Tidak ada catatan tambahan.");
const sessionTime = computed<string>(() => props.booking.timeStr.replace(/(\d{2}:\d{2}):\d{2}/g, "$1"));
const paymentExpiresAtMs = computed<number | null>(() => {
  if (!props.booking.paymentExpiresAt) {
    return null;
  }

  const timestamp = Date.parse(props.booking.paymentExpiresAt);

  return Number.isNaN(timestamp) ? null : timestamp;
});
const isPaymentWindowExpired = computed<boolean>(() => {
  return serverMarkedExpired.value || paymentExpiresAtMs.value === null || paymentExpiresAtMs.value <= now.value;
});
const canPayNow = computed<boolean>(() => props.booking.canRetryPayment && !isPaymentWindowExpired.value);
const remainingPaymentMs = computed<number>(() => {
  if (paymentExpiresAtMs.value === null) {
    return 0;
  }

  return Math.max(paymentExpiresAtMs.value - now.value, 0);
});
const remainingPaymentLabel = computed<string>(() => {
  const totalSeconds = Math.ceil(remainingPaymentMs.value / 1000);
  const hours = Math.floor(totalSeconds / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = totalSeconds % 60;
  const segments = hours > 0 ? [hours, minutes, seconds] : [minutes, seconds];

  return segments
    .map(segment => segment.toString().padStart(2, "0"))
    .join(":");
});
const formattedPaymentExpiresAt = computed<string | null>(() => {
  if (paymentExpiresAtMs.value === null) {
    return null;
  }

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(paymentExpiresAtMs.value));
});
const payButtonLabel = computed<string>(() => {
  if (!canPayNow.value) {
    return "Batas Pembayaran Berakhir";
  }

  return isPaying.value ? "Membuka pembayaran..." : "Bayar Sekarang";
});
const paymentStateTitle = computed<string>(() => {
  return canPayNow.value ? "Jadwal ditahan sementara" : "Batas pembayaran sudah berakhir";
});
const paymentStateMessage = computed<string>(() => {
  if (canPayNow.value) {
    return "Selesaikan pembayaran sebelum waktu habis. Jika tidak dibayar, slot jadwal akan dilepas otomatis.";
  }

  return "Pesanan ini tidak bisa dibayar lagi. Slot jadwal sudah dilepas kembali, jadi Anda tidak perlu membatalkan pesanan ini.";
});
const leaveCheckoutConfirmLabel = computed<string>(() => {
  return pendingCheckoutDestination.value === "booking-detail"
    ? "Lihat Status Booking"
    : "Lanjut ke Expert";
});

const visitBookingDetail = (): void => {
  router.visit(route("bookings.show", { appointment: props.booking.id }));
};

const visitExpertSchedule = (): void => {
  if (props.booking.expert.slug) {
    router.visit(route("experts.show", { expert: props.booking.expert.slug }));
    return;
  }

  router.visit(route("dashboard"));
};

const requestLeaveCheckout = (
  destination: "booking-detail" | "expert",
): void => {
  if (!canPayNow.value) {
    if (destination === "booking-detail") {
      visitBookingDetail();
      return;
    }

    visitExpertSchedule();
    return;
  }

  pendingCheckoutDestination.value = destination;
  isLeaveCheckoutConfirmOpen.value = true;
};

const closeLeaveCheckoutConfirm = (): void => {
  isLeaveCheckoutConfirmOpen.value = false;
  pendingCheckoutDestination.value = null;
};

const confirmLeaveCheckout = (): void => {
  const destination = pendingCheckoutDestination.value;

  closeLeaveCheckoutConfirm();

  if (destination === "booking-detail") {
    visitBookingDetail();
    return;
  }

  visitExpertSchedule();
};

const syncPaymentStatus = async (): Promise<void> => {
  await axios.post(route("bookings.midtrans.sync-status", { appointment: props.booking.id }));
};

const syncPaymentStatusAndVisitBooking = async (): Promise<void> => {
  try {
    await syncPaymentStatus();
  } finally {
    router.visit(route("bookings.show", { appointment: props.booking.id }));
  }
};

const cancelBooking = (): void => {
  isCancelling.value = true;

  router.post(route("bookings.cancel", { appointment: props.booking.id }), {}, {
    preserveScroll: true,
    onSuccess: () => {
      isCancelConfirmOpen.value = false;
    },
    onFinish: () => {
      isCancelling.value = false;
    },
  });
};

const loadSnapScript = (): Promise<void> => {
  if (typeof window === "undefined") {
    return Promise.reject(new Error("Snap hanya bisa dijalankan di browser."));
  }

  if (window.snap) {
    return Promise.resolve();
  }

  if (snapScriptPromise) {
    return snapScriptPromise;
  }

  snapScriptPromise = new Promise((resolve, reject) => {
    const existingScript = document.querySelector<HTMLScriptElement>(`script[src="${props.midtransSnapScriptUrl}"]`);

    if (existingScript) {
      existingScript.addEventListener("load", () => resolve(), { once: true });
      existingScript.addEventListener("error", () => reject(new Error("Gagal memuat Midtrans Snap.")), { once: true });
      return;
    }

    const script = document.createElement("script");
    script.src = props.midtransSnapScriptUrl;
    script.type = "text/javascript";
    script.async = true;
    script.dataset.clientKey = props.midtransClientKey ?? "";
    script.onload = () => resolve();
    script.onerror = () => reject(new Error("Gagal memuat Midtrans Snap."));
    document.head.appendChild(script);
  });

  return snapScriptPromise;
};

const openSnapPopup = async (): Promise<void> => {
  if (!canPayNow.value) {
    serverMarkedExpired.value = true;
    paymentError.value = "Batas pembayaran sudah berakhir. Silakan pilih jadwal baru jika masih ingin melanjutkan konsultasi.";
    return;
  }

  if (!props.midtransClientKey) {
    paymentError.value = "Midtrans client key belum dikonfigurasi.";
    return;
  }

  isPaying.value = true;
  paymentError.value = null;
  paymentNotice.value = null;

  try {
    await loadSnapScript();

    const response = await axios.post<MidtransSnapResponse>(
      route("bookings.midtrans.snap-token", { appointment: props.booking.id }),
    );

    const token = response.data.snap.token;

    if (!token || !window.snap) {
      throw new Error("Snap token tidak tersedia.");
    }

    window.snap.pay(token, {
      onSuccess: () => {
        void syncPaymentStatusAndVisitBooking();
      },
      onPending: () => {
        void syncPaymentStatusAndVisitBooking();
      },
      onError: () => {
        paymentError.value = "Pembayaran gagal diproses. Silakan coba lagi.";
      },
      onClose: () => {
        paymentNotice.value = "Pembayaran belum selesai. Anda masih bisa klik Bayar Sekarang sebelum waktu habis.";
      },
    });
  } catch (error) {
    if (axios.isAxiosError(error) && error.response?.status === 422) {
      serverMarkedExpired.value = true;
      paymentError.value = "Batas pembayaran sudah berakhir. Pesanan ini tidak bisa dibayar lagi.";
      return;
    }

    paymentError.value = "Gagal membuka halaman pembayaran. Silakan coba lagi sebelum batas waktu berakhir.";
  } finally {
    isPaying.value = false;
  }
};

onMounted(() => {
  expiryTimer = window.setInterval(() => {
    now.value = Date.now();
  }, 1000);
});

onUnmounted(() => {
  if (expiryTimer !== null) {
    window.clearInterval(expiryTimer);
  }
});
</script>

<template>
  <Head title="Checkout Booking" />

  <main class="flex min-h-dvh items-center justify-center px-4 py-8 md:px-6 md:py-12">
    <div class="w-full max-w-5xl overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
      <div class="border-b border-outline-variant bg-surface-container-low p-6">
        <div class="flex flex-col items-center gap-2 text-center">
          <div class="mb-2 rounded-full bg-primary/10 p-2.5 text-primary">
            <Icon icon="solar:verified-check-bold-duotone" class="h-7 w-7" />
          </div>
          <h1 class="text-xl font-bold tracking-normal text-on-surface md:text-2xl">
            {{ canPayNow ? "Selesaikan Pembayaran" : "Pembayaran Kedaluwarsa" }}
          </h1>
          <p class="max-w-xl text-sm leading-6 text-on-surface-variant">
            {{ canPayNow ? "Jadwal Anda ditahan sementara sampai pembayaran selesai." : "Waktu pembayaran untuk pesanan ini sudah lewat." }}
          </p>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 md:p-6">
        <div class="flex flex-col gap-6">
          <section>
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Expert</h2>
            <div class="flex items-center gap-4 rounded-xl border border-outline-variant p-4 transition-colors hover:border-tertiary/30">
              <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-surface-container">
                <img
                  v-if="props.booking.expert.avatar"
                  :src="props.booking.expert.avatar"
                  :alt="expertName"
                  class="h-full w-full object-cover" />
                <div v-else class="flex h-full w-full items-center justify-center bg-primary/10 text-primary">
                  <Icon icon="solar:user-bold-duotone" class="h-8 w-8" />
                </div>
              </div>
              <div class="min-w-0">
                <p class="truncate text-lg font-bold leading-tight text-on-surface">{{ expertName }}</p>
                <p class="mt-1 text-sm text-on-surface-variant">{{ expertTitle }}</p>
              </div>
            </div>
          </section>

          <section>
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Detail Sesi</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="flex items-start gap-3 rounded-lg bg-surface-container-low p-4">
                <Icon icon="solar:calendar-bold-duotone" class="h-5 w-5 shrink-0 text-primary" />
                <div>
                  <p class="text-xs font-medium text-on-surface-variant">Tanggal</p>
                  <p class="mt-1 text-sm font-semibold text-on-surface">{{ props.booking.formattedDate ?? props.booking.appointmentDate }}</p>
                </div>
              </div>
              <div class="flex items-start gap-3 rounded-lg bg-surface-container-low p-4">
                <Icon icon="solar:clock-circle-bold-duotone" class="h-5 w-5 shrink-0 text-primary" />
                <div>
                  <p class="text-xs font-medium text-on-surface-variant">Waktu</p>
                  <p class="mt-1 text-sm font-semibold text-on-surface">{{ sessionTime }}</p>
                </div>
              </div>
            </div>

            <div class="mt-4 rounded-lg border border-dashed border-outline-variant p-4">
              <p class="text-xs font-medium text-on-surface-variant">Tipe Konsultasi</p>
              <p class="mt-1 text-sm font-semibold text-on-surface">{{ sessionType }}</p>
            </div>

            <div class="mt-4 rounded-lg border border-outline-variant/60 bg-surface-container-highest/30 p-4">
              <p class="mb-1 text-xs font-medium text-on-surface-variant">Catatan Tambahan</p>
              <p class="text-sm leading-relaxed text-on-surface-variant">{{ noteText }}</p>
            </div>
          </section>
        </div>

        <div class="flex flex-col gap-6 border-t border-outline-variant pt-6 md:border-l md:border-t-0 md:pl-6 md:pt-0">
          <section>
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Ringkasan Pembayaran</h2>
            <div class="flex flex-col gap-2">
              <div class="flex items-center justify-between gap-4">
                <span class="text-sm text-on-surface-variant">Subtotal Sesi</span>
                <span class="text-sm font-medium text-on-surface">{{ props.booking.formattedPrice }}</span>
              </div>
              <div class="flex items-center justify-between gap-4">
                <span class="text-sm text-on-surface-variant">Biaya Layanan</span>
                <span class="text-sm font-medium text-on-surface">{{ props.booking.formattedServiceFee }}</span>
              </div>
              <div class="mt-2 flex items-center justify-between gap-4 border-t border-outline-variant/60 pt-3">
                <span class="text-base font-semibold text-on-surface">Total</span>
                <span class="text-lg font-bold text-primary">{{ props.booking.formattedTotalPayment }}</span>
              </div>
            </div>
          </section>

          <div>
            <div
              class="mb-4 rounded-lg border px-4 py-3"
              :class="canPayNow ? 'border-primary/20 bg-primary/5' : 'border-error-container bg-error-container/40'">
              <div class="flex items-start gap-3">
                <Icon
                  :icon="canPayNow ? 'solar:hourglass-line-duotone' : 'solar:danger-triangle-bold-duotone'"
                  class="mt-0.5 h-5 w-5 shrink-0"
                  :class="canPayNow ? 'text-primary' : 'text-error'" />
                <div>
                  <p
                    class="text-sm font-semibold"
                    :class="canPayNow ? 'text-on-surface' : 'text-error'">
                    {{ paymentStateTitle }}
                  </p>
                  <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">{{ paymentStateMessage }}</p>
                  <div v-if="canPayNow" class="mt-3 rounded-lg bg-surface-container-lowest px-3 py-2">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-on-surface-variant">Sisa waktu pembayaran</p>
                    <p class="mt-1 font-mono text-xl font-bold text-primary">{{ remainingPaymentLabel }}</p>
                    <p v-if="formattedPaymentExpiresAt" class="mt-1 text-[11px] text-on-surface-variant">
                      Berlaku sampai {{ formattedPaymentExpiresAt }} WIB.
                    </p>
                  </div>
                  <p v-else-if="formattedPaymentExpiresAt" class="mt-2 text-xs font-medium text-on-surface-variant">
                    Batas pembayaran: {{ formattedPaymentExpiresAt }} WIB.
                  </p>
                </div>
              </div>
            </div>

            <p v-if="paymentError" class="mb-4 rounded-lg bg-error-container px-3 py-2 text-xs font-semibold text-on-error-container">
              {{ paymentError }}
            </p>
            <p v-if="paymentNotice" class="mb-4 rounded-lg bg-surface-container px-3 py-2 text-xs font-medium text-on-surface-variant">
              {{ paymentNotice }}
            </p>

            <div class="mb-4 flex items-center justify-center gap-2">
              <Icon icon="solar:lock-keyhole-bold-duotone" class="h-4 w-4 text-on-surface-variant" />
              <p class="text-xs text-on-surface-variant">Pembayaran diproses secara aman.</p>
            </div>

            <button
              type="button"
              :disabled="isPaying || isCancelling || !canPayNow"
              class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary hover:text-white active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
              @click="openSnapPopup">
              <span>{{ payButtonLabel }}</span>
              <Icon icon="solar:arrow-right-linear" class="h-5 w-5" />
            </button>

            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
              <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary"
                @click="requestLeaveCheckout('booking-detail')">
                <Icon icon="solar:document-text-bold-duotone" class="h-4 w-4" />
                <span>Lihat Status Booking</span>
              </button>
              <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary"
                @click="requestLeaveCheckout('expert')">
                <Icon icon="solar:calendar-add-bold-duotone" class="h-4 w-4" />
                <span>{{ canPayNow ? "Lihat Expert" : "Pilih Jadwal Baru" }}</span>
              </button>
            </div>

            <button
              v-if="canPayNow"
              type="button"
              :disabled="isPaying || isCancelling"
              class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-transparent px-6 py-3 text-sm font-semibold text-error transition-colors hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              @click="isCancelConfirmOpen = true">
              <Icon
                v-if="isCancelling"
                icon="solar:refresh-circle-bold-duotone"
                class="h-4 w-4 animate-spin" />
              <span>{{ isCancelling ? "Membatalkan..." : "Batalkan dan Lepas Jadwal" }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </main>

  <ConfirmDialog
    :open="isCancelConfirmOpen"
    title="Batalkan dan lepas jadwal?"
    message="Slot jadwal akan dilepas agar bisa dipilih kembali. Transaksi pending untuk pesanan ini juga akan dibatalkan."
    confirm-label="Batalkan Jadwal"
    cancel-label="Tetap di Checkout"
    variant="danger"
    :loading="isCancelling"
    @close="isCancelConfirmOpen = false"
    @confirm="cancelBooking" />

  <ConfirmDialog
    :open="isLeaveCheckoutConfirmOpen"
    title="Tinggalkan checkout?"
    :message="`Booking Anda tetap tersimpan dan slot jadwal masih ditahan selama ${remainingPaymentLabel}. Anda bisa melanjutkan pembayaran dari detail booking atau dashboard sebelum waktu habis.`"
    :confirm-label="leaveCheckoutConfirmLabel"
    cancel-label="Tetap di Checkout"
    variant="primary"
    @close="closeLeaveCheckoutConfirm"
    @confirm="confirmLeaveCheckout" />
</template>
