<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { Inbox, MessageCircle } from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import type {
  ExpertDashboardMoney,
  ExpertDashboardPendingAppointment,
} from "@/types/expert-dashboard";

const props = defineProps<{
  appointments: ExpertDashboardPendingAppointment[];
  pendingCount: number;
}>();

interface RejectForm {
  reason: string;
}

type EmptyForm = Record<string, never>;

const processingId = ref<number | null>(null);
const rejectingId = ref<number | null>(null);
const approveForm = useForm<EmptyForm>({});
const rejectForm = useForm<RejectForm>({
  reason: "",
});

const formatCurrency = (value: ExpertDashboardMoney | undefined): string => {
  const numericValue =
    typeof value === "string" ? Number.parseFloat(value) : value;

  if (!numericValue) {
    return "Rp 0";
  }

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(numericValue);
};

const slaLabel = (state: string | undefined): string => {
  const labels: Record<string, string> = {
    normal: "Normal",
    waiting: "Menunggu",
    warning_h24: "H-24",
    urgent_h1: "H-1 urgent",
    overdue: "Overdue",
  };

  return labels[state ?? ""] ?? "Menunggu";
};

const slaTone = (
  state: string | undefined,
): "success" | "warning" | "danger" => {
  if (state === "overdue" || state === "urgent_h1") {
    return "danger";
  }

  if (state === "warning_h24") {
    return "warning";
  }

  return "success";
};

const canSubmitRejection = computed<boolean>(
  () => rejectForm.reason.trim().length >= 10,
);

const openReject = (appointmentId: number): void => {
  rejectingId.value = appointmentId;
  rejectForm.reset();
  rejectForm.clearErrors();
};

const closeReject = (): void => {
  rejectingId.value = null;
  rejectForm.reset();
  rejectForm.clearErrors();
};

const approve = (appointmentId: number): void => {
  processingId.value = appointmentId;
  approveForm.post(route("expert.appointments.approve", { appointment: appointmentId }), {
    preserveScroll: true,
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const reject = (appointmentId: number): void => {
  if (!canSubmitRejection.value) {
    return;
  }

  processingId.value = appointmentId;
  rejectForm.transform(data => ({
    reason: data.reason.trim(),
  })).post(route("expert.appointments.reject", { appointment: appointmentId }), {
    preserveScroll: true,
    onSuccess: closeReject,
    onFinish: () => {
      processingId.value = null;
    },
  });
};
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <div class="flex items-center justify-between gap-4 border-b border-outline-variant px-5 py-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          Booking Requests
        </p>
        <h2 class="mt-1 text-lg font-semibold text-on-surface">
          Request booking baru
        </h2>
      </div>
      <span
        v-if="appointments.length > 0"
        class="rounded-full border border-warning/45 bg-warning/10 px-3 py-1 text-xs font-semibold text-warning">
        {{ pendingCount }} pending
      </span>
    </div>

    <div v-if="appointments.length > 0" class="divide-y divide-outline-variant">
      <article
        v-for="appointment in appointments"
        :key="appointment.id"
        class="px-5 py-4 transition-colors hover:bg-surface-container-low">
        <div class="flex items-start gap-3">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-sm font-semibold text-primary">
            <img
              v-if="appointment.user_avatar"
              :src="appointment.user_avatar"
              :alt="appointment.user_name"
              class="h-full w-full object-cover" />
            <span v-else>{{ appointment.user_name.charAt(0).toUpperCase() }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
              <div class="min-w-0">
                <p class="truncate font-semibold text-on-surface">
                  {{ appointment.user_name }}
                </p>
                <p class="mt-0.5 truncate text-sm text-on-surface-variant">
                  {{ appointment.skill }} - {{ appointment.title }}
                </p>
              </div>
              <DashboardStatusBadge
                :label="slaLabel(appointment.expert_response_state)"
                :tone="slaTone(appointment.expert_response_state)" />
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-on-surface-variant">
              <span>{{ appointment.appointment_date }}</span>
              <span>•</span>
              <span>{{ appointment.start_time }} - {{ appointment.end_time }}</span>
              <span>•</span>
              <span class="font-semibold text-primary">
                {{ formatCurrency(appointment.price) }}
              </span>
              <span v-if="appointment.created_at">• Masuk {{ appointment.created_at }}</span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                :disabled="processingId === appointment.id"
                class="inline-flex min-h-9 items-center justify-center rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60"
                @click="approve(appointment.id)">
                {{ processingId === appointment.id ? "Memproses" : "Terima" }}
              </button>
              <button
                type="button"
                :disabled="processingId === appointment.id"
                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface disabled:cursor-not-allowed disabled:opacity-60"
                @click="openReject(appointment.id)">
                Tolak
              </button>
              <Link
                v-if="appointment.detail_url"
                :href="appointment.detail_url"
                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary">
                Detail
              </Link>
              <Link
                v-if="appointment.chat_url"
                :href="appointment.chat_url"
                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary">
                <MessageCircle class="h-3.5 w-3.5" />
                Chat
              </Link>
            </div>

            <div
              v-if="rejectingId === appointment.id"
              class="mt-3 rounded-lg border border-outline-variant bg-surface-container-low p-3">
              <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Alasan penolakan
              </label>
              <textarea
                v-model="rejectForm.reason"
                rows="3"
                minlength="10"
                placeholder="Jelaskan alasan minimal 10 karakter."
                class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant"></textarea>
              <p
                v-if="rejectForm.errors.reason"
                class="mt-1 text-xs font-medium text-error">
                {{ rejectForm.errors.reason }}
              </p>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  :disabled="processingId === appointment.id || !canSubmitRejection"
                  class="rounded-lg bg-error-container px-3 py-1.5 text-xs font-semibold text-on-error-container transition-colors hover:bg-error-container/80 disabled:cursor-not-allowed disabled:opacity-60"
                  @click="reject(appointment.id)">
                  {{ processingId === appointment.id ? "Mengirim" : "Kirim penolakan" }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low"
                  @click="closeReject">
                  Batal
                </button>
                <span class="text-xs text-on-surface-variant">
                  Minimal 10 karakter.
                </span>
              </div>
            </div>
          </div>
        </div>
      </article>
    </div>

    <div
      v-else
      class="m-5 rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest px-6 py-12 text-center">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
        <Inbox class="h-6 w-6" />
      </div>
      <h3 class="mt-4 font-semibold text-on-surface">Belum ada request booking</h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">
        Request akan muncul saat user melakukan booking berbayar.
      </p>
    </div>
  </section>
</template>
