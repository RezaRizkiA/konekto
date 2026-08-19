<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import axios from "axios";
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
const paymentError = ref<string | null>(null);
const paymentNotice = ref<string | null>(null);
const serverMarkedExpired = ref<boolean>(false);
const now = ref<number>(Date.now());
let snapScriptPromise: Promise<void> | null = null;
let expiryTimer: number | null = null;

const expertName = computed<string>(
    () => props.booking.expert.name ?? "Expert Konekto",
);
const expertTitle = computed<string>(
    () => props.booking.expert.profession ?? "Konekto Expert",
);
const expertAvatarSrc = computed<string>(() => {
    if (props.booking.expert.avatar) {
        return props.booking.expert.avatar;
    }
    return `https://ui-avatars.com/api/?name=${encodeURIComponent(expertName.value)}&background=0D9488&color=fff&size=256`;
});
const sessionType = computed<string>(
    () => `${props.booking.packageName} (Virtual Meet)`,
);
const noteText = computed<string>(
    () => props.booking.description?.trim() || "No additional notes.",
);
const sessionTime = computed<string>(() =>
    props.booking.timeStr.replace(/(\d{2}:\d{2}):\d{2}/g, "$1"),
);
const paymentExpiresAtMs = computed<number | null>(() => {
    if (!props.booking.paymentExpiresAt) {
        return null;
    }

    const timestamp = Date.parse(props.booking.paymentExpiresAt);

    return Number.isNaN(timestamp) ? null : timestamp;
});
const isPaymentWindowExpired = computed<boolean>(() => {
    return (
        serverMarkedExpired.value ||
        paymentExpiresAtMs.value === null ||
        paymentExpiresAtMs.value <= now.value
    );
});
const canPayNow = computed<boolean>(
    () => props.booking.canRetryPayment && !isPaymentWindowExpired.value,
);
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
        .map((segment) => segment.toString().padStart(2, "0"))
        .join(":");
});
const formattedPaymentExpiresAt = computed<string | null>(() => {
    if (paymentExpiresAtMs.value === null) {
        return null;
    }

    return new Intl.DateTimeFormat("en-US", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(paymentExpiresAtMs.value));
});
const isRetryingFailedPayment = computed<boolean>(
    () => props.booking.transaction?.paymentStatus === "failed",
);
const payButtonLabel = computed<string>(() => {
    if (!canPayNow.value) {
        return "Payment Window Expired";
    }

    if (isPaying.value) {
        return "Opening payment gateway...";
    }

    return isRetryingFailedPayment.value ? "Retry Payment" : "Pay Now";
});
const paymentStateTitle = computed<string>(() => {
    if (isRetryingFailedPayment.value && canPayNow.value) {
        return "Previous payment failed";
    }

    return canPayNow.value
        ? "Slot held temporarily"
        : "Payment window expired";
});
const paymentStateMessage = computed<string>(() => {
    if (isRetryingFailedPayment.value && canPayNow.value) {
        return "Your slot is held until the payment deadline. Please try again with the same or a different payment method.";
    }

    if (canPayNow.value) {
        return "Complete payment before time runs out. Unpaid bookings will automatically release the slot.";
    }

    return "This booking can no longer be paid. The slot has been released back.";
});

const visitExpertSchedule = (): void => {
    if (props.booking.expert.slug) {
        router.visit(
            route("experts.show", { expert: props.booking.expert.slug }),
        );
        return;
    }

    router.visit(route("dashboard"));
};

const requestPayLater = (): void => {
    if (!canPayNow.value) {
        visitExpertSchedule();
        return;
    }

    isLeaveCheckoutConfirmOpen.value = true;
};

const closeLeaveCheckoutConfirm = (): void => {
    isLeaveCheckoutConfirmOpen.value = false;
};

const confirmLeaveCheckout = (): void => {
    closeLeaveCheckoutConfirm();
    visitExpertSchedule();
};

const syncPaymentStatus = async (): Promise<void> => {
    await axios.post(
        route("bookings.midtrans.sync-status", {
            appointment: props.booking.id,
        }),
    );
};

const syncPaymentStatusAndRefreshCheckout = async (): Promise<void> => {
    try {
        await syncPaymentStatus();
    } finally {
        router.reload({
            only: ["booking"],
        });
    }
};

const syncPaymentStatusAndVisitBooking = async (): Promise<void> => {
    try {
        await syncPaymentStatus();
    } finally {
        router.visit(route("user.appointment.show", { appointment: props.booking.id }));
    }
};

const cancelBooking = (): void => {
    isCancelling.value = true;

    router.post(
        route("bookings.cancel", { appointment: props.booking.id }),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                isCancelConfirmOpen.value = false;
            },
            onFinish: () => {
                isCancelling.value = false;
            },
        },
    );
};

const loadSnapScript = (): Promise<void> => {
    if (typeof window === "undefined") {
        return Promise.reject(
            new Error("Snap can only run in the browser."),
        );
    }

    if (window.snap) {
        return Promise.resolve();
    }

    if (snapScriptPromise) {
        return snapScriptPromise;
    }

    snapScriptPromise = new Promise((resolve, reject) => {
        const existingScript = document.querySelector<HTMLScriptElement>(
            `script[src="${props.midtransSnapScriptUrl}"]`,
        );

        if (existingScript) {
            existingScript.addEventListener("load", () => resolve(), {
                once: true,
            });
            existingScript.addEventListener(
                "error",
                () => reject(new Error("Failed to load Midtrans Snap.")),
                { once: true },
            );
            return;
        }

        const script = document.createElement("script");
        script.src = props.midtransSnapScriptUrl;
        script.type = "text/javascript";
        script.async = true;
        script.dataset.clientKey = props.midtransClientKey ?? "";
        script.onload = () => resolve();
        script.onerror = () => reject(new Error("Failed to load Midtrans Snap."));
        document.head.appendChild(script);
    });

    return snapScriptPromise;
};

const openSnapPopup = async (): Promise<void> => {
    if (!canPayNow.value) {
        serverMarkedExpired.value = true;
        paymentError.value =
            "Payment window has expired. Please select a new schedule to proceed.";
        return;
    }

    if (!props.midtransClientKey) {
        paymentError.value = "Midtrans client key is not configured.";
        return;
    }

    isPaying.value = true;
    paymentError.value = null;
    paymentNotice.value = null;

    try {
        await loadSnapScript();

        const response = await axios.post<MidtransSnapResponse>(
            route("bookings.midtrans.snap-token", {
                appointment: props.booking.id,
            }),
        );

        const token = response.data.snap.token;

        if (!token || !window.snap) {
            throw new Error("Snap token is not available.");
        }

        window.snap.pay(token, {
            onSuccess: () => {
                void syncPaymentStatusAndVisitBooking();
            },
            onPending: () => {
                void syncPaymentStatusAndVisitBooking();
            },
            onError: () => {
                void syncPaymentStatusAndRefreshCheckout().finally(() => {
                    paymentError.value =
                        "Payment failed to process. You may try again before the deadline.";
                });
            },
            onClose: () => {
                paymentNotice.value =
                    "Payment not completed. You can still click Pay Now before time expires.";
                void syncPaymentStatusAndRefreshCheckout();
            },
        });
    } catch (error) {
        if (axios.isAxiosError(error) && error.response?.status === 422) {
            serverMarkedExpired.value = true;
            paymentError.value =
                "Payment window has expired. This booking can no longer be paid.";
            return;
        }

        paymentError.value =
            "Failed to open payment gateway. Please try again before time expires.";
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
    <Head title="Booking Checkout" />

    <main
        class="flex min-h-dvh items-center justify-center px-4 py-8 md:px-6 md:py-12"
    >
        <div
            class="w-full max-w-5xl overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm"
        >
            <div
                class="border-b border-outline-variant bg-surface-container-low p-6"
            >
                <div class="flex flex-col items-center gap-2 text-center">
                    <div
                        class="mb-2 rounded-full bg-primary/10 p-2.5 text-primary"
                    >
                        <Icon
                            icon="solar:verified-check-bold-duotone"
                            class="h-7 w-7"
                        />
                    </div>
                    <h1
                        class="text-xl font-bold tracking-normal text-on-surface md:text-2xl"
                    >
                        {{
                            canPayNow
                                ? "Complete Payment"
                                : "Payment Expired"
                        }}
                    </h1>
                    <p
                        class="max-w-xl text-sm leading-6 text-on-surface-variant"
                    >
                        {{
                            canPayNow
                                ? "Your schedule is held temporarily until payment is completed."
                                : "The payment window for this booking has expired."
                        }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 md:p-6">
                <div class="flex flex-col gap-4">
                    <section class="space-y-4">
                        <h2
                            class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                        >
                            Personal Details & Pre-Consultation
                        </h2>
                        <div
                            class="flex items-center gap-4 rounded-xl border border-outline-variant p-4 transition-colors hover:border-primary/30 bg-surface-container-lowest"
                        >
                            <div
                                class="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-surface-container border border-outline-variant/60"
                            >
                                <img
                                    :src="expertAvatarSrc"
                                    :alt="expertName"
                                    class="h-full w-full object-cover"
                                    @error="
                                        (e) => {
                                            (e.target as HTMLImageElement).src =
                                                `https://ui-avatars.com/api/?name=${encodeURIComponent(expertName)}&background=0D9488&color=fff&size=256`;
                                        }
                                    "
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p
                                        class="truncate text-base font-bold leading-tight text-on-surface"
                                    >
                                        {{ expertName }}
                                    </p>
                                    <span
                                        v-if="props.booking.expert.isTrusted"
                                        class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-bold text-primary"
                                    >
                                        <Icon
                                            icon="solar:verified-check-bold"
                                            class="h-3.5 w-3.5"
                                        />
                                        Verified
                                    </span>
                                </div>
                                <p
                                    class="mt-0.5 text-xs text-on-surface-variant font-medium"
                                >
                                    {{ expertTitle }}
                                </p>
                                <div
                                    class="mt-2 flex items-center gap-3 text-xs text-secondary"
                                >
                                    <span
                                        v-if="props.booking.expert.rating"
                                        class="flex items-center gap-1 font-semibold text-amber-500"
                                    >
                                        <Icon
                                            icon="solar:star-bold"
                                            class="h-3.5 w-3.5"
                                        />
                                        {{
                                            props.booking.expert.rating.toFixed(
                                                1,
                                            )
                                        }}
                                        ({{
                                            props.booking.expert.totalReviews
                                        }})
                                    </span>
                                    <span
                                        v-if="
                                            props.booking.expert
                                                .yearsOfExperience
                                        "
                                    >
                                        {{
                                            props.booking.expert
                                                .yearsOfExperience
                                        }}+ years experience
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Pre-Consultation Answers -->
                        <div
                            v-if="
                                props.booking.preConsultationAnswers &&
                                Object.keys(
                                    props.booking.preConsultationAnswers,
                                ).length > 0
                            "
                            class="space-y-2"
                        >
                            <div class="text-label-md">
                                Answers to Pre-Consultation Questions
                            </div>
                            <div
                                v-for="(answer, question) in props.booking
                                    .preConsultationAnswers"
                                :key="question"
                                class="text-xs space-y-0.5"
                            >
                                <p class="font-semibold text-on-surface">
                                    {{ question }}
                                </p>
                                <p
                                    class="text-on-surface-variant italic bg-surface-container-lowest/80 p-2 rounded-lg border border-outline-variant/40"
                                >
                                    {{ answer || "-" }}
                                </p>
                            </div>
                        </div>

                        <!-- Catatan Klien -->
                        <div class="space-y-2">
                            <div class="text-label-md">Booking Note</div>
                            <p
                                class="mt-1.5 text-xs leading-relaxed text-on-surface whitespace-pre-line rounded-lg border border-outline-variant/40 bg-surface-container-lowest/80 p-2 italic"
                            >
                                {{ noteText }}
                            </p>
                        </div>
                    </section>
                </div>

                <div
                    class="flex flex-col gap-6 border-t border-outline-variant pt-6 md:border-l md:border-t-0 md:pl-6 md:pt-0"
                >
                    <section>
                        <h2
                            class="mb-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                        >
                            Booking & Payment
                        </h2>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div
                                class="rounded-xl border border-outline-variant/60 bg-surface-container-low p-3.5"
                            >
                                <div class="flex items-center gap-2">
                                    <Icon
                                        icon="solar:calendar-bold-duotone"
                                        class="h-4 w-4 shrink-0 text-primary"
                                    />
                                    <span
                                        class="text-xs font-semibold text-on-surface-variant"
                                        >Date</span
                                    >
                                </div>
                                <p
                                    class="mt-1 text-sm font-bold text-on-surface"
                                >
                                    {{
                                        props.booking.formattedDate ??
                                        props.booking.appointmentDate
                                    }}
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-outline-variant/60 bg-surface-container-low p-3.5"
                            >
                                <div class="flex items-center gap-2">
                                    <Icon
                                        icon="solar:clock-circle-bold-duotone"
                                        class="h-4 w-4 shrink-0 text-primary"
                                    />
                                    <span
                                        class="text-xs font-semibold text-on-surface-variant"
                                        >Time & Duration</span
                                    >
                                </div>
                                <p
                                    class="mt-1 text-sm font-bold text-on-surface"
                                >
                                    {{ sessionTime }} ({{
                                        props.booking.durationLabel
                                    }})
                                </p>
                            </div>
                        </div>

                        <!-- Topik Konsultasi (Skill) -->
                        <div
                            v-if="props.booking.skill"
                            class="mt-3 rounded-xl border border-outline-variant/60 bg-surface-container-low p-3.5"
                        >
                            <div class="flex items-center gap-2">
                                <Icon
                                    icon="solar:bookmark-square-bold-duotone"
                                    class="h-4 w-4 text-primary"
                                />
                                <span
                                    class="text-xs font-semibold text-on-surface-variant"
                                    >Consultation Topic</span
                                >
                            </div>
                            <p
                                class="mt-1 text-sm font-bold text-on-surface"
                            >
                                {{ props.booking.skill.name }}
                            </p>
                        </div>

                        <!-- Paket Konsultasi -->
                        <div
                            class="mt-3 rounded-xl border border-outline-variant/60 bg-surface-container-low p-3.5"
                        >
                            <div class="flex items-center gap-2">
                                <Icon
                                    icon="solar:box-bold-duotone"
                                    class="h-4 w-4 text-primary"
                                />
                                <span
                                    class="text-xs font-semibold text-on-surface-variant"
                                    >Consultation Package</span
                                >
                            </div>
                            <p
                                class="mt-1 text-sm font-bold text-on-surface"
                            >
                                {{ sessionType }}
                            </p>
                        </div>

                        <hr class="my-4 border-outline-variant/60" />

                        <div class="flex flex-col gap-2.5">
                            <div
                                class="flex items-center justify-between gap-4 text-xs"
                            >
                                <span class="text-on-surface-variant"
                                    >Package Price</span
                                >
                                <span class="font-semibold text-on-surface">{{
                                    props.booking.formattedPrice
                                }}</span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 text-xs"
                            >
                                <span class="text-on-surface-variant"
                                    >Platform Fee</span
                                >
                                <span class="font-semibold text-on-surface">{{
                                    props.booking.formattedPlatformFee
                                }}</span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 text-xs"
                            >
                                <span class="text-on-surface-variant"
                                    >Transaction Fee</span
                                >
                                <span class="font-semibold text-on-surface">{{
                                    props.booking.formattedPaymentGatewayFee
                                }}</span>
                            </div>
                            <div
                                class="mt-1 flex items-center justify-between gap-4 border-t border-outline-variant/60 pt-3"
                            >
                                <span class="text-sm font-normal text-on-surface"
                                    >Total Payment</span
                                >
                                <span
                                    class="text-lg font-extrabold text-primary"
                                    >{{
                                        props.booking.formattedTotalPayment
                                    }}</span
                                >
                            </div>
                        </div>
                    </section>

                    <div>
                        <p
                            v-if="paymentError"
                            class="mb-4 rounded-lg bg-error-container px-3 py-2 text-xs font-semibold text-on-error-container"
                        >
                            {{ paymentError }}
                        </p>
                        <p
                            v-if="paymentNotice"
                            class="mb-4 rounded-lg bg-surface-container px-3 py-2 text-xs font-medium text-on-surface-variant"
                        >
                            {{ paymentNotice }}
                        </p>

                        <!-- Sisa Waktu Pembayaran -->
                        <div
                            v-if="canPayNow"
                            class="mb-4 flex items-center justify-between gap-4 rounded-xl border border-info-outline bg-info-container p-3.5"
                        >
                            <div>
                                <p class="text-xs font-normal text-on-info-container">
                                    Payment Time Remaining
                                </p>
                                <p
                                    v-if="formattedPaymentExpiresAt"
                                    class="mt-0.5 text-[11px] font-bold text-on-info-container/75"
                                >
                                    Valid until
                                    <span class="font-bold"
                                        >{{ formattedPaymentExpiresAt }} WIB</span
                                    >
                                </p>
                            </div>
                            <span class="font-mono text-base font-bold text-on-info-container">
                                {{ remainingPaymentLabel }}
                            </span>
                        </div>

                        <button
                            type="button"
                            :disabled="isPaying || isCancelling || !canPayNow"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary hover:text-white active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer"
                            @click="openSnapPopup"
                        >
                            <span>{{ payButtonLabel }}</span>
                            <Icon
                                icon="solar:arrow-right-linear"
                                class="h-5 w-5"
                            />
                        </button>

                        <!-- Secure Payment Message (Below Pay Button) -->
                        <div
                            class="mt-2.5 flex items-center justify-center gap-1.5"
                        >
                            <Icon
                                icon="solar:lock-keyhole-bold-duotone"
                                class="h-3.5 w-3.5 text-on-surface-variant"
                            />
                            <p class="text-xs text-on-surface-variant">
                                Payments are processed securely.
                            </p>
                        </div>

                        <!-- Pay Later Link (Dashed Underline) -->
                        <div class="mt-4 flex justify-center">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs text-on-surface-variant transition-colors hover:text-primary underline decoration-dashed underline-offset-4 cursor-pointer"
                                @click="requestPayLater"
                            >
                                <Icon
                                    icon="solar:calendar-add-bold-duotone"
                                    class="h-3.5 w-3.5"
                                />
                                <span>{{
                                    canPayNow
                                        ? "Pay Later"
                                        : "Select New Schedule"
                                }}</span>
                            </button>
                        </div>

                        <!-- Cancel Booking Button & Info Text -->
                        <div
                            v-if="canPayNow"
                            class="mt-5 flex flex-col items-center gap-1 border-t border-outline-variant/40 pt-4"
                        >
                            <button
                                type="button"
                                :disabled="isPaying || isCancelling"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-error transition-colors hover:text-error/80 disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer"
                                @click="isCancelConfirmOpen = true"
                            >
                                <Icon
                                    v-if="isCancelling"
                                    icon="solar:refresh-circle-bold-duotone"
                                    class="h-3.5 w-3.5 animate-spin"
                                />
                                <span>{{
                                    isCancelling
                                        ? "Cancelling..."
                                        : "Cancel Booking"
                                }}</span>
                            </button>
                            <p class="text-center text-[11px] text-on-surface-variant/80">
                                Slot will be released and made available for others.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <ConfirmDialog
        :open="isCancelConfirmOpen"
        title="Cancel and release slot?"
        message="The slot will be released for others to book. Any pending transaction for this booking will also be cancelled."
        confirm-label="Cancel Booking"
        cancel-label="Stay on Checkout"
        variant="danger"
        :loading="isCancelling"
        @close="isCancelConfirmOpen = false"
        @confirm="cancelBooking"
    />

    <ConfirmDialog
        :open="isLeaveCheckoutConfirmOpen"
        title="Pay later?"
        :message="`Your booking is saved and the slot is held for ${remainingPaymentLabel}. You will return to the expert page and can resume payment from your dashboard before time expires.`"
        confirm-label="Back to Expert"
        cancel-label="Stay on Checkout"
        variant="primary"
        @close="closeLeaveCheckoutConfirm"
        @confirm="confirmLeaveCheckout"
    />
</template>
