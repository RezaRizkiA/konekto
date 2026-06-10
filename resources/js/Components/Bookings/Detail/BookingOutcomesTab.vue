<script setup lang="ts">
import { Headphones } from "lucide-vue-next";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  canContactSupport: boolean;
  canRequestReschedule: boolean;
  canRequestRefund: boolean;
  isSubmittingWorkflow: boolean;
  workflowSuccess: string | null;
  workflowError: string | null;
}>();

const emit = defineEmits<{
  "contact-support": [];
  reschedule: [];
  refund: [];
}>();
</script>

<template>
  <section
    id="support-workflow"
    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
      <div>
        <h2 class="text-2xl font-semibold text-on-surface">Support Workflow</h2>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Refund dan reschedule diproses sebagai request resmi agar status, keputusan, dan audit tetap jelas.
        </p>
      </div>
      <button
        type="button"
        :disabled="props.isSubmittingWorkflow || !props.canContactSupport"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
        @click="emit('contact-support')">
        <Headphones class="h-5 w-5" />
        {{ props.booking.supportCase ? "Update Support" : "Buka Support" }}
      </button>
    </div>

    <div class="mt-5 grid gap-4 lg:grid-cols-3">
      <article class="rounded-lg bg-surface-container-low p-4">
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Support Case</p>
        <h3 class="mt-2 font-semibold text-on-surface">
          {{ props.booking.supportCase?.subject ?? "Belum ada case aktif" }}
        </h3>
        <p class="mt-2 text-sm text-on-surface-variant">
          {{ props.booking.supportCase ? `Status: ${props.booking.supportCase.status}` : "Buka case jika butuh bantuan resmi." }}
        </p>
      </article>

      <article class="rounded-lg bg-surface-container-low p-4">
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Reschedule</p>
        <h3 class="mt-2 font-semibold text-on-surface">
          {{ props.booking.rescheduleRequests.length }} request
        </h3>
        <p class="mt-2 text-sm text-on-surface-variant">
          {{ props.booking.rescheduleRequests[0]?.status ?? "Belum ada request reschedule." }}
        </p>
        <button
          type="button"
          :disabled="!props.canRequestReschedule || props.isSubmittingWorkflow"
          class="mt-3 text-sm font-semibold text-primary disabled:text-on-surface-variant"
          @click="emit('reschedule')">
          Request reschedule
        </button>
      </article>

      <article class="rounded-lg bg-surface-container-low p-4">
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">Refund</p>
        <h3 class="mt-2 font-semibold text-on-surface">
          {{ props.booking.refundRequests.length }} request
        </h3>
        <p class="mt-2 text-sm text-on-surface-variant">
          {{ props.booking.refundRequests[0]?.status ?? "Belum ada request refund." }}
        </p>
        <button
          type="button"
          :disabled="!props.canRequestRefund || props.isSubmittingWorkflow"
          class="mt-3 text-sm font-semibold text-error disabled:text-on-surface-variant"
          @click="emit('refund')">
          Request refund
        </button>
      </article>
    </div>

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
</template>
