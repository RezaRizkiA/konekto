<script setup lang="ts">
import { computed, ref } from "vue";
import {
  Clock,
  CreditCard,
  FileText,
  Headphones,
  RefreshCw,
} from "lucide-vue-next";
import type { Component } from "vue";
import type { BookingShow } from "@/types";
import type { BookingRefundRequestPayload } from "@/composables/bookings/useBookingWorkflow";

const props = defineProps<{
  booking: BookingShow;
  canContactSupport: boolean;
  canRequestRefund: boolean;
  isSubmittingWorkflow: boolean;
  workflowSuccess: string | null;
  workflowError: string | null;
}>();

const emit = defineEmits<{
  "contact-support": [];
  refund: [payload: BookingRefundRequestPayload];
}>();

const refundReason = ref<string>("");

const latestRefund = computed(() => props.booking.refundRequests[0]);
const latestReschedule = computed(() => props.booking.rescheduleRequests[0]);

const submitRefund = (): void => {
  emit("refund", {
    reason: refundReason.value,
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
    description: `${props.booking.rescheduleRequests.length} request`,
    meta: latestReschedule.value?.createdAtLabel ?? null,
    icon: RefreshCw,
  },
  {
    key: "refund",
    title: "Refund",
    description: `${props.booking.refundRequests.length} request`,
    meta: latestRefund.value?.createdAtLabel ?? null,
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
        <button
          type="button"
          :disabled="props.isSubmittingWorkflow || !props.canContactSupport"
          class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
          @click="emit('contact-support')">
          <Headphones class="h-5 w-5" />
          Hubungi Support
        </button>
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
            {{ props.booking.supportCase ? `Status: ${props.booking.supportCase.status}` : "Buka case jika butuh bantuan resmi." }}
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
            {{ latestRefund?.status ?? "Belum ada request refund." }}
          </p>
        </article>
      </div>

      <form
        class="mt-5 rounded-lg border border-outline-variant bg-surface-container-lowest p-4"
        @submit.prevent="submitRefund">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="font-semibold text-on-surface">Request refund</h3>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Ajukan refund untuk ditinjau sebelum diproses payment gateway.
            </p>
          </div>
          <span
            v-if="!props.canRequestRefund"
            class="rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant">
            Tidak tersedia
          </span>
        </div>

        <label class="mt-4 block text-sm font-medium text-on-surface">
          Alasan
          <textarea
            v-model="refundReason"
            required
            minlength="10"
            rows="5"
            :disabled="!props.canRequestRefund || props.isSubmittingWorkflow"
            placeholder="Jelaskan alasan refund yang ingin diajukan."
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
        </label>

        <button
          type="submit"
          :disabled="!props.canRequestRefund || props.isSubmittingWorkflow"
          class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg bg-error-container px-5 py-2 text-sm font-semibold text-on-error-container disabled:cursor-not-allowed disabled:opacity-60">
          Kirim refund
        </button>
      </form>

      <p
        v-if="props.workflowSuccess"
        class="mt-4 rounded-lg bg-success-container px-3 py-2 text-xs font-medium text-on-success-container">
        {{ props.workflowSuccess }}
      </p>
      <p
        v-if="props.workflowError"
        class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
        {{ props.workflowError }}
      </p>
    </section>

    <section
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <h2 class="text-2xl font-semibold text-on-surface">Activity</h2>
      <p class="mt-2 text-sm leading-6 text-on-surface-variant">
        Ringkasan aktivitas booking. Timeline audit lengkap bisa ditambahkan
        dari backend nanti.
      </p>

      <div class="mt-6 space-y-3">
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
