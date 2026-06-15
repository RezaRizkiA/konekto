<script setup lang="ts">
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import {
  CalendarPlus,
  Clipboard,
  Clock,
  CreditCard,
  FileText,
  Headphones,
  Receipt,
  RefreshCw,
  Star,
  UserCheck,
  Video,
  XCircle,
} from "lucide-vue-next";
import type { Component } from "vue";
import type { BookingShow } from "@/types";
import type {
  BookingRefundRequestPayload,
  BookingSupportCasePayload,
} from "@/composables/bookings/useBookingWorkflow";

type SupportAssistantIntent =
  | "expert_response"
  | "meeting_access"
  | "payment"
  | "technical_issue"
  | "refund"
  | "reschedule"
  | "other";

interface SupportAssistantOption {
  key: SupportAssistantIntent;
  label: string;
  description: string;
}

const props = defineProps<{
  booking: BookingShow;
  canContactSupport: boolean;
  canRequestReschedule: boolean;
  canRequestRefund: boolean;
  contactSupportDisabledReason: string | null;
  rescheduleDisabledReason: string | null;
  refundDisabledReason: string | null;
  isSubmittingWorkflow: boolean;
  supportSuccess: string | null;
  supportError: string | null;
  refundSuccess: string | null;
  refundError: string | null;
}>();

const emit = defineEmits<{
  "contact-support": [payload: BookingSupportCasePayload];
  "open-session": [];
  refund: [payload: BookingRefundRequestPayload];
}>();

const selectedIntent = ref<SupportAssistantIntent | null>(null);
const assistantDescription = ref<string>("");
const isReviewingAssistantRequest = ref<boolean>(false);

const latestRefund = computed(() => props.booking.refundRequests[0]);
const latestReschedule = computed(() => props.booking.rescheduleRequests[0]);
const showSupportAssistant = computed<boolean>(() => props.booking.viewerRole === "user");

const supportAssistantOptions: SupportAssistantOption[] = [
  {
    key: "expert_response",
    label: "Expert belum merespons",
    description: "Konfirmasi expert terlambat atau sesi butuh eskalasi.",
  },
  {
    key: "meeting_access",
    label: "Akses meeting",
    description: "Meeting link, platform, atau join session bermasalah.",
  },
  {
    key: "payment",
    label: "Pembayaran",
    description: "Pembayaran, invoice, atau status transaksi perlu dicek.",
  },
  {
    key: "technical_issue",
    label: "Kendala teknis",
    description: "Audio, video, file, browser, atau koneksi bermasalah.",
  },
  {
    key: "refund",
    label: "Refund",
    description: "Ajukan refund atau minta bantuan terkait refund.",
  },
  {
    key: "reschedule",
    label: "Reschedule",
    description: "Ubah jadwal atau minta bantuan perubahan jadwal.",
  },
  {
    key: "other",
    label: "Lainnya",
    description: "Kendala lain terkait booking ini.",
  },
];

const selectedIntentOption = computed<SupportAssistantOption | null>(() =>
  supportAssistantOptions.find((option) => option.key === selectedIntent.value) ?? null,
);

const assistantPrimaryActionLabel = computed<string>(() => {
  if (selectedIntent.value === "reschedule" && props.canRequestReschedule) {
    return "Buka form reschedule";
  }

  if (selectedIntent.value === "refund" && props.canRequestRefund) {
    return "Review request refund";
  }

  return "Review support request";
});

const assistantRequiresDescription = computed<boolean>(() => (
  selectedIntent.value !== "reschedule" || !props.canRequestReschedule
));

const assistantDisabledReason = computed<string | null>(() => {
  if (selectedIntent.value === "refund" && !props.canRequestRefund) {
    return props.refundDisabledReason;
  }

  if (selectedIntent.value === "reschedule" && !props.canRequestReschedule) {
    return props.rescheduleDisabledReason;
  }

  if (selectedIntent.value !== null && !props.canContactSupport) {
    return props.contactSupportDisabledReason;
  }

  return null;
});

const canReviewAssistantRequest = computed<boolean>(() => {
  if (!selectedIntent.value) {
    return false;
  }

  if (assistantDisabledReason.value !== null) {
    return false;
  }

  if (!assistantRequiresDescription.value) {
    return true;
  }

  return assistantDescription.value.trim().length >= 10;
});

const selectAssistantIntent = (intent: SupportAssistantIntent): void => {
  selectedIntent.value = intent;
  isReviewingAssistantRequest.value = false;
};

const resetAssistant = (): void => {
  selectedIntent.value = null;
  assistantDescription.value = "";
  isReviewingAssistantRequest.value = false;
};

const reviewAssistantRequest = (): void => {
  if (!selectedIntent.value || !canReviewAssistantRequest.value) {
    return;
  }

  if (!assistantRequiresDescription.value) {
    emit("open-session");
    return;
  }

  isReviewingAssistantRequest.value = true;
};

const submitAssistantRequest = (): void => {
  const option = selectedIntentOption.value;
  const description = assistantDescription.value.trim();

  if (!option || description.length < 10) {
    return;
  }

  if (option.key === "refund" && props.canRequestRefund) {
    emit("refund", {
      reason: description,
    });
    return;
  }

  emit("contact-support", {
    type: "manual_support",
    category: option.key,
    description,
  });
};

const activityItems = (): Array<{
  key: string;
  title: string;
  description: string;
  meta: string | null;
  icon: Component;
}> => [
  {
    key: "created",
    title: "Booking dibuat",
    description: props.booking.packageName,
    meta: props.booking.formattedDate,
    icon: Clock,
  },
  {
    key: "payment",
    title: "Status pembayaran",
    description: props.booking.transaction?.paymentStatusLabel ?? "Belum ada transaksi",
    meta: props.booking.transaction?.paymentMethodLabel ?? null,
    icon: CreditCard,
  },
  {
    key: "support",
    title: "Support case",
    description: props.booking.supportCase?.subject ?? "Belum ada case aktif",
    meta: props.booking.supportCase?.createdAtLabel ?? null,
    icon: Headphones,
  },
  {
    key: "reschedule",
    title: "Reschedule",
    description: latestReschedule.value?.statusLabel ?? `${props.booking.rescheduleRequests.length} request`,
    meta: latestReschedule.value?.waitingOnLabel ?? latestReschedule.value?.createdAtLabel ?? null,
    icon: RefreshCw,
  },
  {
    key: "refund",
    title: "Refund",
    description: latestRefund.value?.statusLabel ?? `${props.booking.refundRequests.length} request`,
    meta: latestRefund.value?.waitingOnLabel ?? latestRefund.value?.createdAtLabel ?? null,
    icon: FileText,
  },
];
</script>

<template>
  <div class="space-y-6">
    <section
      id="support-workflow"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Support & Refund
          </p>
          <h2 class="mt-2 text-2xl font-semibold text-on-surface">
            Bantuan administratif
          </h2>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Gunakan area ini untuk support case dan refund. Reschedule ada di
            tab Session karena berkaitan langsung dengan jadwal sesi.
          </p>
        </div>
        <Link
          v-if="props.booking.viewerRole === 'admin'"
          :href="route('admin.support-queue.index')"
          class="inline-flex min-h-10 items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
          Open Support Queue
        </Link>
      </div>

      <div class="mt-5 grid gap-4 md:grid-cols-2">
        <article class="rounded-lg bg-surface-container-low p-4">
          <p
            class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Support Case
          </p>
          <h3 class="mt-2 font-semibold text-on-surface">
            {{ props.booking.supportCase?.subject ?? "Belum ada case aktif" }}
          </h3>
          <p class="mt-2 text-sm text-on-surface-variant">
            {{ props.booking.supportCase ? `Status: ${props.booking.supportCase.statusLabel}` : "Buka case jika butuh bantuan resmi." }}
          </p>
          <p
            v-if="props.booking.supportCase?.categoryLabel"
            class="mt-2 text-xs font-medium text-on-surface-variant">
            Kategori: {{ props.booking.supportCase.categoryLabel }}
          </p>
        </article>

        <article class="rounded-lg bg-surface-container-low p-4">
          <p
            class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Refund
          </p>
          <h3 class="mt-2 font-semibold text-on-surface">
            {{ props.booking.refundRequests.length }} request
          </h3>
          <p class="mt-2 text-sm text-on-surface-variant">
            {{ latestRefund?.statusLabel ?? "Belum ada request refund." }}
          </p>
        </article>
      </div>

      <div class="mt-5 rounded-lg border border-outline-variant bg-surface-container-lowest p-4">
        <div
          v-if="!showSupportAssistant"
          class="rounded-lg bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface-variant">
          {{ props.booking.viewerRole === "admin"
            ? "Admin memproses support, refund, dan reschedule melalui Support Queue."
            : "Expert dapat memantau workflow booking di sini. Support assistant hanya tersedia untuk user." }}
        </div>

        <div
          v-else
          class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div>
            <h3 class="font-semibold text-on-surface">Support assistant</h3>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Pilih jenis bantuan agar request masuk ke workflow yang tepat.
            </p>
          </div>
          <button
            v-if="selectedIntent"
            type="button"
            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold text-on-surface-variant"
            @click="resetAssistant">
            Reset
          </button>
        </div>

        <div
          v-if="showSupportAssistant"
          class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          <button
            v-for="option in supportAssistantOptions"
            :key="option.key"
            type="button"
            class="rounded-lg border p-4 text-left transition"
            :class="selectedIntent === option.key
              ? 'border-primary bg-primary-container text-on-primary-container'
              : 'border-outline-variant bg-surface-container-low text-on-surface hover:border-primary'"
            @click="selectAssistantIntent(option.key)">
            <span class="block text-sm font-semibold">{{ option.label }}</span>
            <span class="mt-1 block text-xs leading-5 text-on-surface-variant">
              {{ option.description }}
            </span>
          </button>
        </div>

        <div
          v-if="showSupportAssistant && selectedIntentOption"
          class="mt-5 rounded-lg bg-surface-container-low p-4">
          <div class="flex gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
              <Headphones class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold text-on-surface">
                {{ selectedIntentOption.label }}
              </p>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                {{ selectedIntentOption.description }}
              </p>

              <p
                v-if="assistantDisabledReason"
                class="mt-4 rounded-lg bg-surface-container-lowest px-3 py-2 text-xs font-medium text-on-surface-variant">
                {{ assistantDisabledReason }}
              </p>

              <p
                v-if="selectedIntent === 'reschedule' && props.canRequestReschedule"
                class="mt-4 rounded-lg bg-surface-container-lowest px-3 py-2 text-xs font-medium text-on-surface-variant">
                Reschedule dikelola di tab Session supaya jadwal baru, jam, dan alasan tercatat bersama.
              </p>

              <label
                v-if="assistantRequiresDescription"
                class="mt-4 block text-sm font-medium text-on-surface">
                Detail request
                <textarea
                  v-model="assistantDescription"
                  minlength="10"
                  rows="5"
                  :disabled="assistantDisabledReason !== null || props.isSubmittingWorkflow"
                  :placeholder="selectedIntent === 'refund'
                    ? 'Jelaskan alasan refund yang ingin diajukan.'
                    : 'Jelaskan kendala, waktu kejadian, dan bantuan yang Anda butuhkan.'"
                  class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
              </label>

              <div
                v-if="isReviewingAssistantRequest && selectedIntentOption"
                class="mt-4 rounded-lg border border-outline-variant bg-surface-container-lowest p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  Review request
                </p>
                <h4 class="mt-2 font-semibold text-on-surface">
                  {{ selectedIntentOption.label }}
                </h4>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface-variant">
                  {{ assistantDescription.trim() }}
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                  <button
                    type="button"
                    :disabled="props.isSubmittingWorkflow"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
                    @click="submitAssistantRequest">
                    Kirim request
                  </button>
                  <button
                    type="button"
                    :disabled="props.isSubmittingWorkflow"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant px-5 py-2 text-sm font-semibold text-on-surface-variant disabled:cursor-not-allowed disabled:opacity-60"
                    @click="isReviewingAssistantRequest = false">
                    Edit
                  </button>
                </div>
              </div>

              <button
                v-if="!isReviewingAssistantRequest"
                type="button"
                :disabled="!canReviewAssistantRequest || props.isSubmittingWorkflow"
                class="mt-4 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
                @click="reviewAssistantRequest">
                <Headphones class="h-5 w-5" />
                {{ assistantPrimaryActionLabel }}
              </button>
            </div>
          </div>
        </div>

        <p
          v-if="props.supportSuccess"
          class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-medium text-on-success-container">
          {{ props.supportSuccess }}
        </p>
        <p
          v-if="props.supportError"
          class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
          {{ props.supportError }}
        </p>
        <p
          v-if="props.refundSuccess"
          class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-medium text-on-success-container">
          {{ props.refundSuccess }}
        </p>
        <p
          v-if="props.refundError"
          class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
          {{ props.refundError }}
        </p>
      </div>
    </section>

    <section
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <h2 class="text-2xl font-semibold text-on-surface">Activity Timeline</h2>
      <p class="mt-2 text-sm leading-6 text-on-surface-variant">
        Audit trail lengkap dari seluruh aktivitas booking ini.
      </p>

      <!-- Real audit timeline -->
      <div
        v-if="props.booking.activityTimeline.length > 0"
        class="mt-6 space-y-1">
        <article
          v-for="(event, index) in props.booking.activityTimeline"
          :key="event.id"
          class="relative flex gap-4 py-3">
          <!-- Timeline connector line -->
          <div class="flex flex-col items-center">
            <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-primary"
              :class="index === props.booking.activityTimeline.length - 1
                ? 'bg-primary/10'
                : 'bg-surface-container-low'">
              <Clock
                v-if="event.icon === 'clock'"
                class="h-5 w-5" />
              <CreditCard
                v-else-if="event.icon === 'credit-card'"
                class="h-5 w-5" />
              <Headphones
                v-else-if="event.icon === 'headphones'"
                class="h-5 w-5" />
              <RefreshCw
                v-else-if="event.icon === 'refresh-cw'"
                class="h-5 w-5" />
              <FileText
                v-else-if="event.icon === 'file-text' || event.icon === 'file'"
                class="h-5 w-5" />
              <UserCheck
                v-else-if="event.icon === 'user-check'"
                class="h-5 w-5" />
              <XCircle
                v-else-if="event.icon === 'x-circle'"
                class="h-5 w-5" />
              <Clipboard
                v-else-if="event.icon === 'clipboard'"
                class="h-5 w-5" />
              <Receipt
                v-else-if="event.icon === 'receipt'"
                class="h-5 w-5" />
              <Video
                v-else-if="event.icon === 'video'"
                class="h-5 w-5" />
              <CalendarPlus
                v-else-if="event.icon === 'calendar-plus'"
                class="h-5 w-5" />
              <Star
                v-else-if="event.icon === 'star'"
                class="h-5 w-5" />
              <Clock
                v-else
                class="h-5 w-5" />
            </div>
            <div
              v-if="index < props.booking.activityTimeline.length - 1"
              class="mt-1 w-px flex-1 bg-outline-variant" />
          </div>

          <!-- Event content -->
          <div class="min-w-0 flex-1 pb-2">
            <h3 class="font-semibold text-on-surface">{{ event.label }}</h3>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-on-surface-variant">
              <span v-if="event.actorName">{{ event.actorName }}</span>
              <span
                v-if="event.actorRole"
                class="rounded-full bg-surface-container px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide">
                {{ event.actorRole }}
              </span>
              <span v-if="event.occurredAtLabel">·&nbsp;{{ event.occurredAtLabel }}</span>
            </div>

            <!-- Metadata display -->
            <div
              v-if="event.metadata && Object.keys(event.metadata).length > 0"
              class="mt-2 rounded-lg bg-surface-container-low px-3 py-2 text-xs text-on-surface-variant">
              <template
                v-for="(value, key) in event.metadata"
                :key="key">
                <span class="mr-3">
                  <span class="font-medium">{{ key }}:</span>
                  {{ value }}
                </span>
              </template>
            </div>
          </div>
        </article>
      </div>

      <!-- Fallback: static snapshot when no audit events exist yet -->
      <div
        v-else
        class="mt-6 space-y-3">
        <article
          v-for="item in activityItems()"
          :key="item.key"
          class="flex gap-4 rounded-lg bg-surface-container-low p-4">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
            <component
              :is="item.icon"
              class="h-5 w-5" />
          </div>
          <div class="min-w-0">
            <h3 class="font-semibold text-on-surface">{{ item.title }}</h3>
            <p class="mt-1 text-sm text-on-surface-variant">{{ item.description }}</p>
            <p
              v-if="item.meta"
              class="mt-1 text-xs font-medium text-on-surface-variant">
              {{ item.meta }}
            </p>
          </div>
        </article>
      </div>
    </section>
  </div>
</template>
