<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { RefreshCw, CalendarRange, Landmark, HelpCircle, MessageSquare, Clipboard, ShieldAlert, ArrowUpRight, CheckCircle2, XCircle } from "lucide-vue-next";
import type { PageProps } from "@/types";

interface Filters {
  type: string;
  waiting_on: string;
  sla: string;
}

interface SupportCaseItem {
  id: number;
  appointmentId: number;
  type?: string;
  subject: string | null;
  categoryLabel: string;
  statusLabel: string;
  userName: string | null;
  expertName: string | null;
  createdAt: string | null;
  slaState: string;
  latestInternalNote: string | null;
  bookingUrl: string;
}

interface RescheduleItem {
  id: number;
  appointmentId: number;
  statusLabel: string;
  waitingOnLabel: string | null;
  userName: string | null;
  expertName: string | null;
  currentSchedule: string;
  requestedSchedule: string;
  reason: string;
  slaState: string;
  bookingUrl: string;
}

interface RefundItem {
  id: number;
  appointmentId: number;
  statusLabel: string;
  waitingOnLabel: string | null;
  userName: string | null;
  expertName: string | null;
  amountLabel: string;
  reason: string;
  gatewayStatus: string | null;
  gatewayError: string | null;
  canRetryGateway: boolean;
  canApprove?: boolean;
  canDecline?: boolean;
  slaState: string;
  bookingUrl: string;
}

const props = defineProps<{
  filters: Filters;
  supportCases: SupportCaseItem[];
  rescheduleRequests: RescheduleItem[];
  refundRequests: RefundItem[];
}>();

const processingKey = ref<string | null>(null);
const page = usePage<PageProps>();
const isSuperAdmin = computed(() => page.props.auth.user?.roles.includes("admin") ?? false);
const hasPermission = (permission: string): boolean => (
  isSuperAdmin.value || (page.props.auth.user?.permissions.includes(permission) ?? false)
);
const canUpdateAppointments = computed(() => hasPermission("appointments.update"));
const canRefundTransactions = computed(() => hasPermission("transactions.refund"));

const postDecision = (url: string, key: string): void => {
  const note = window.prompt("Catatan keputusan:");

  if (note === null) {
    return;
  }

  processingKey.value = key;
  router.post(url, { note: note.trim() || null }, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const approveReschedule = (request: RescheduleItem): void => postDecision(
  route("admin.reschedule-requests.approve", { rescheduleRequest: request.id }),
  `reschedule-${request.id}`,
);

const declineReschedule = (request: RescheduleItem): void => postDecision(
  route("admin.reschedule-requests.decline", { rescheduleRequest: request.id }),
  `reschedule-${request.id}`,
);

const approveRefund = (request: RefundItem): void => postDecision(
  route("admin.refund-requests.approve", { refundRequest: request.id }),
  `refund-${request.id}`,
);

const declineRefund = (request: RefundItem): void => postDecision(
  route("admin.refund-requests.decline", { refundRequest: request.id }),
  `refund-${request.id}`,
);

const applyFilters = (event: Event): void => {
  const form = event.currentTarget;

  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  router.get(route("admin.support-queue.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};

const resetFilters = (): void => {
  router.get(route("admin.support-queue.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};

const retryRefund = (request: RefundItem): void => {
  processingKey.value = `refund-${request.id}`;
  router.post(route("admin.refund-requests.retry-gateway", { refundRequest: request.id }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const addSupportNote = (supportCase: SupportCaseItem): void => {
  const body = window.prompt("Catatan internal support:");

  if (body === null || body.trim().length < 3) {
    return;
  }

  processingKey.value = `support-${supportCase.id}`;
  router.post(route("admin.support-cases.notes.store", { supportCase: supportCase.id }), { body: body.trim() }, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const selectedSupportCase = ref<SupportCaseItem | null>(null);
const showResolveModal = ref<boolean>(false);
const resolveForm = ref<{
  reason: string;
  resolution_action: "force_cancel_refund" | "resolve_only";
}>({
  reason: "",
  resolution_action: "force_cancel_refund",
});

const openResolveModal = (supportCase: SupportCaseItem): void => {
  selectedSupportCase.value = supportCase;
  resolveForm.value = {
    reason: "",
    resolution_action: supportCase.type === "expert_no_response" ? "force_cancel_refund" : "resolve_only",
  };
  showResolveModal.value = true;
};

const handleResolveSubmit = (): void => {
  if (!selectedSupportCase.value || resolveForm.value.reason.trim().length < 3) {
    return;
  }

  const caseId = selectedSupportCase.value.id;
  processingKey.value = `support-${caseId}`;
  router.post(
    route("admin.support-cases.resolve", { supportCase: caseId }),
    {
      reason: resolveForm.value.reason.trim(),
      resolution_action: resolveForm.value.resolution_action,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        showResolveModal.value = false;
        selectedSupportCase.value = null;
      },
      onFinish: () => {
        processingKey.value = null;
      },
    }
  );
};

const slaBadgeClasses = (sla?: string): string => {
  if (!sla) {
    return "bg-success/10 text-success border border-success/20";
  }
  const s = sla.toLowerCase();
  if (s === "overdue" || s === "urgent") {
    return "bg-error/10 text-error border border-error/20";
  }
  if (s === "warning") {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  return "bg-success/10 text-success border border-success/20";
};
</script>

<template>
  <Head title="Support Queue" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-on-surface">Support & Queue Monitoring</h1>
            <p class="mt-1 text-xs text-on-surface-variant">
              Pusat pemantauan dan tindakan antrean support case, refund, dan pengajuan reschedule.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-3.5 py-1.5 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
            @click="resetFilters"
          >
            <RefreshCw class="h-3.5 w-3.5" />
            Reset Filter
          </button>
        </div>

        <!-- Dashboard KPI Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-3">
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Support Case Aktif</p>
              <h3 class="mt-1 text-2xl font-extrabold text-on-surface">{{ props.supportCases.length }}</h3>
            </div>
            <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
              <HelpCircle class="h-5 w-5" />
            </div>
          </div>

          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Reschedule Request</p>
              <h3 class="mt-1 text-2xl font-extrabold text-on-surface">{{ props.rescheduleRequests.length }}</h3>
            </div>
            <div class="rounded-lg bg-warning/10 p-2.5 text-warning">
              <CalendarRange class="h-5 w-5" />
            </div>
          </div>

          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Refund Request</p>
              <h3 class="mt-1 text-2xl font-extrabold text-on-surface">{{ props.refundRequests.length }}</h3>
            </div>
            <div class="rounded-lg bg-error/10 p-2.5 text-error">
              <Landmark class="h-5 w-5" />
            </div>
          </div>
        </div>

        <!-- Filter Form -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <form class="grid gap-3 md:grid-cols-3" @change="applyFilters" @submit.prevent>
            <div class="flex flex-col gap-1">
              <label class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Tipe Antrean</label>
              <select
                name="type"
                :value="props.filters.type"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-1.5 text-xs text-on-surface focus:border-primary focus:outline-none"
              >
                <option value="all">Semua Tipe Antrean</option>
                <option value="reschedule">Reschedule Requests</option>
                <option value="refund">Refund Requests</option>
                <option value="support">Support Cases</option>
              </select>
            </div>

            <div class="flex flex-col gap-1">
              <label class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Menunggu Respon</label>
              <select
                name="waiting_on"
                :value="props.filters.waiting_on"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-1.5 text-xs text-on-surface focus:border-primary focus:outline-none"
              >
                <option value="all">Semua Pihak</option>
                <option value="user">User / Klien</option>
                <option value="expert">Expert / Konsultan</option>
                <option value="admin">Admin / Support</option>
              </select>
            </div>

            <div class="flex flex-col gap-1">
              <label class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Status SLA</label>
              <select
                name="sla"
                :value="props.filters.sla"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-1.5 text-xs text-on-surface focus:border-primary focus:outline-none"
              >
                <option value="all">Semua SLA</option>
                <option value="normal">Normal</option>
                <option value="urgent">Urgent</option>
                <option value="overdue">Overdue</option>
              </select>
            </div>
          </form>
        </div>

        <!-- Monitoring Tables Section -->
        <div class="space-y-6">
          <!-- 1. Reschedule Requests Section -->
          <section v-if="props.rescheduleRequests.length > 0 || props.filters.type === 'reschedule' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-5 py-3 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-sm inline-flex items-center gap-2">
                <CalendarRange class="h-4 w-4 text-warning" />
                Reschedule Requests
              </h2>
              <span class="rounded-full bg-warning/10 border border-warning/20 px-2.5 py-0.5 text-[11px] font-bold text-warning">
                {{ props.rescheduleRequests.length }} Aktif
              </span>
            </div>
            
            <div class="overflow-x-auto">
              <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-surface-container-low/60 text-[11px] font-bold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant">
                  <tr>
                    <th class="px-4 py-3">Pihak (Client & Expert)</th>
                    <th class="px-4 py-3">Perubahan Jadwal</th>
                    <th class="px-4 py-3">Status & SLA</th>
                    <th class="px-4 py-3">Alasan Reschedule</th>
                    <th class="px-4 py-3 text-right">Aksi Superadmin</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60">
                  <tr
                    v-for="request in props.rescheduleRequests"
                    :key="request.id"
                    class="transition-colors hover:bg-surface-container-low/40"
                  >
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="font-bold text-on-surface text-xs">
                        {{ request.userName ?? '-' }}
                      </div>
                      <div class="text-[11px] text-on-surface-variant">
                        → {{ request.expertName ?? '-' }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="text-[11px] text-on-surface-variant">
                        Saat Ini: <span class="font-medium text-on-surface">{{ request.currentSchedule }}</span>
                      </div>
                      <div class="text-[11px] font-semibold text-warning">
                        Diminta: {{ request.requestedSchedule }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="flex items-center gap-1.5">
                        <span class="font-bold text-on-surface">{{ request.statusLabel }}</span>
                        <span :class="['rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider', slaBadgeClasses(request.slaState)]">
                          {{ request.slaState }}
                        </span>
                      </div>
                      <div v-if="request.waitingOnLabel" class="text-[10px] text-on-surface-variant mt-0.5">
                        Menunggu: <span class="font-semibold">{{ request.waitingOnLabel }}</span>
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top max-w-xs">
                      <p class="text-xs text-on-surface line-clamp-2" :title="request.reason">{{ request.reason }}</p>
                    </td>
                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                      <div class="inline-flex items-center justify-end gap-1.5">
                        <Link
                          :href="request.bookingUrl"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-2.5 py-1.5 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                          title="Lihat Detail Booking"
                        >
                          <span>Booking</span>
                          <ArrowUpRight class="h-3 w-3" />
                        </Link>
                        <button
                          v-if="canUpdateAppointments"
                          type="button"
                          :disabled="processingKey === `reschedule-${request.id}`"
                          class="inline-flex items-center gap-1 rounded-lg bg-success px-2.5 py-1.5 text-xs font-bold text-on-success transition-colors hover:bg-success/90 disabled:opacity-60"
                          @click="approveReschedule(request)"
                        >
                          <CheckCircle2 class="h-3 w-3" />
                          Approve
                        </button>
                        <button
                          v-if="canUpdateAppointments"
                          type="button"
                          :disabled="processingKey === `reschedule-${request.id}`"
                          class="inline-flex items-center gap-1 rounded-lg border border-error/30 text-error bg-error/5 px-2.5 py-1.5 text-xs font-bold transition-colors hover:bg-error/10 disabled:opacity-60"
                          @click="declineReschedule(request)"
                        >
                          <XCircle class="h-3 w-3" />
                          Decline
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="props.rescheduleRequests.length === 0">
                    <td colspan="5" class="px-4 py-6 text-center text-xs text-on-surface-variant font-medium">
                      Tidak ada permintaan reschedule aktif.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 2. Refund Requests Section -->
          <section v-if="props.refundRequests.length > 0 || props.filters.type === 'refund' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-5 py-3 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-sm inline-flex items-center gap-2">
                <Landmark class="h-4 w-4 text-error" />
                Refund Requests
              </h2>
              <span class="rounded-full bg-error/10 border border-error/20 px-2.5 py-0.5 text-[11px] font-bold text-error">
                {{ props.refundRequests.length }} Aktif
              </span>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-surface-container-low/60 text-[11px] font-bold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant">
                  <tr>
                    <th class="px-4 py-3">Pemohon / Klien</th>
                    <th class="px-4 py-3">Jumlah Refund</th>
                    <th class="px-4 py-3">Status & Gateway</th>
                    <th class="px-4 py-3">Alasan Refund</th>
                    <th class="px-4 py-3 text-right">Aksi Superadmin</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60">
                  <tr
                    v-for="request in props.refundRequests"
                    :key="request.id"
                    class="transition-colors hover:bg-surface-container-low/40"
                  >
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="font-bold text-on-surface text-xs">
                        {{ request.userName ?? '-' }}
                      </div>
                      <div class="text-[11px] text-on-surface-variant">
                        Expert: {{ request.expertName ?? '-' }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="font-extrabold text-error text-xs">
                        {{ request.amountLabel }}
                      </div>
                      <div class="text-[10px] text-on-surface-variant">
                        #ID-{{ request.id }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="flex items-center gap-1.5">
                        <span class="font-bold text-on-surface">{{ request.statusLabel }}</span>
                        <span :class="['rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider', slaBadgeClasses(request.slaState)]">
                          {{ request.slaState }}
                        </span>
                      </div>
                      <div v-if="request.gatewayStatus || request.gatewayError" class="mt-1 inline-flex items-center gap-1 font-mono text-[11px]">
                        <ShieldAlert class="h-3 w-3 text-warning shrink-0" />
                        <span class="text-on-surface-variant">Gateway: {{ request.gatewayStatus ?? '-' }}</span>
                        <span v-if="request.gatewayError" class="text-error font-medium" :title="request.gatewayError">· Error</span>
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top max-w-xs">
                      <p class="text-xs text-on-surface line-clamp-2" :title="request.reason">{{ request.reason }}</p>
                    </td>
                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                      <div class="inline-flex items-center justify-end gap-1.5">
                        <Link
                          :href="request.bookingUrl"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-2.5 py-1.5 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                          title="Lihat Detail Booking"
                        >
                          <span>Booking</span>
                          <ArrowUpRight class="h-3 w-3" />
                        </Link>
                        <button
                          v-if="request.canRetryGateway && canRefundTransactions"
                          type="button"
                          :disabled="processingKey === `refund-${request.id}`"
                          class="inline-flex items-center gap-1 rounded-lg bg-warning px-2.5 py-1.5 text-xs font-bold text-on-warning transition-colors hover:bg-warning/90 disabled:opacity-60"
                          @click="retryRefund(request)"
                        >
                          <RefreshCw class="h-3 w-3" />
                          Retry Gateway
                        </button>
                        <button
                          v-if="canRefundTransactions && (request.canApprove ?? true)"
                          type="button"
                          :disabled="processingKey === `refund-${request.id}`"
                          class="inline-flex items-center gap-1 rounded-lg bg-success px-2.5 py-1.5 text-xs font-bold text-on-success transition-colors hover:bg-success/90 disabled:opacity-60"
                          @click="approveRefund(request)"
                        >
                          <CheckCircle2 class="h-3 w-3" />
                          Approve
                        </button>
                        <button
                          v-if="canRefundTransactions && (request.canDecline ?? true)"
                          type="button"
                          :disabled="processingKey === `refund-${request.id}`"
                          class="inline-flex items-center gap-1 rounded-lg border border-error/30 text-error bg-error/5 px-2.5 py-1.5 text-xs font-bold transition-colors hover:bg-error/10 disabled:opacity-60"
                          @click="declineRefund(request)"
                        >
                          <XCircle class="h-3 w-3" />
                          Decline
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="props.refundRequests.length === 0">
                    <td colspan="5" class="px-4 py-6 text-center text-xs text-on-surface-variant font-medium">
                      Tidak ada permintaan refund aktif.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 3. Support Cases Section -->
          <section v-if="props.supportCases.length > 0 || props.filters.type === 'support' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-5 py-3 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-sm inline-flex items-center gap-2">
                <HelpCircle class="h-4 w-4 text-primary" />
                Support Cases
              </h2>
              <span class="rounded-full bg-primary/10 border border-primary/20 px-2.5 py-0.5 text-[11px] font-bold text-primary">
                {{ props.supportCases.length }} Aktif
              </span>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-surface-container-low/60 text-[11px] font-bold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant">
                  <tr>
                    <th class="px-4 py-3">Case ID & Subjek</th>
                    <th class="px-4 py-3">Pihak (User & Expert)</th>
                    <th class="px-4 py-3">Kategori & SLA</th>
                    <th class="px-4 py-3">Catatan Internal Terakhir</th>
                    <th class="px-4 py-3 text-right">Aksi Superadmin</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60">
                  <tr
                    v-for="supportCase in props.supportCases"
                    :key="supportCase.id"
                    class="transition-colors hover:bg-surface-container-low/40"
                  >
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="font-bold text-on-surface text-xs">
                        #CASE-{{ supportCase.id }}
                      </div>
                      <div class="text-[11px] text-on-surface-variant font-medium max-w-xs truncate" :title="supportCase.subject ?? supportCase.categoryLabel">
                        {{ supportCase.subject ?? supportCase.categoryLabel }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="font-medium text-on-surface text-xs">
                        {{ supportCase.userName ?? '-' }}
                      </div>
                      <div class="text-[11px] text-on-surface-variant">
                        → {{ supportCase.expertName ?? '-' }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top whitespace-nowrap">
                      <div class="flex items-center gap-1.5">
                        <span class="font-bold text-on-surface">{{ supportCase.categoryLabel }}</span>
                        <span :class="['rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider', slaBadgeClasses(supportCase.slaState)]">
                          {{ supportCase.slaState }}
                        </span>
                      </div>
                      <div class="text-[10px] text-on-surface-variant mt-0.5">
                        Diajukan: {{ supportCase.createdAt }}
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top max-w-xs">
                      <p v-if="supportCase.latestInternalNote" class="text-xs text-on-surface line-clamp-2" :title="supportCase.latestInternalNote">
                        {{ supportCase.latestInternalNote }}
                      </p>
                      <span v-else class="text-xs text-on-surface-variant/60 italic">- Belum ada catatan -</span>
                    </td>
                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                      <div class="inline-flex items-center justify-end gap-1.5">
                        <Link
                          :href="supportCase.bookingUrl"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-2.5 py-1.5 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                          title="Lihat Detail Booking"
                        >
                          <span>Booking</span>
                          <ArrowUpRight class="h-3 w-3" />
                        </Link>
                        <button
                          v-if="canUpdateAppointments"
                          type="button"
                          :disabled="processingKey === `support-${supportCase.id}`"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-2.5 py-1.5 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low disabled:opacity-60"
                          @click="addSupportNote(supportCase)"
                        >
                          <Clipboard class="h-3 w-3 text-on-surface-variant" />
                          Note
                        </button>
                        <button
                          v-if="canUpdateAppointments"
                          type="button"
                          :disabled="processingKey === `support-${supportCase.id}`"
                          class="inline-flex items-center gap-1 rounded-lg bg-primary px-2.5 py-1.5 text-xs font-bold text-on-primary transition-colors hover:bg-primary-hover disabled:opacity-60"
                          @click="openResolveModal(supportCase)"
                        >
                          <CheckCircle2 class="h-3 w-3" />
                          Resolve
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="props.supportCases.length === 0">
                    <td colspan="5" class="px-4 py-6 text-center text-xs text-on-surface-variant font-medium">
                      Tidak ada support case aktif.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </div>
    </div>

    <!-- Modal Box for Resolving Support Case -->
    <div
      v-if="showResolveModal && selectedSupportCase"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/40 backdrop-blur-sm"
    >
      <div class="w-full max-w-lg rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-lg space-y-4">
        <div class="flex items-start gap-3">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
            <CheckCircle2 class="h-5 w-5" />
          </span>
          <div>
            <h3 class="text-lg font-bold text-on-surface">Selesaikan Support Case #{{ selectedSupportCase.id }}</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">
              Subjek: {{ selectedSupportCase.subject ?? selectedSupportCase.categoryLabel }}
            </p>
          </div>
        </div>

        <form @submit.prevent="handleResolveSubmit" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-on-surface-variant mb-2">Tindakan Eksekusi Resolusi</label>
            <div class="space-y-2">
              <label class="flex items-start gap-3 rounded-lg border border-outline-variant p-3 cursor-pointer transition-colors hover:bg-surface-container-low">
                <input
                  v-model="resolveForm.resolution_action"
                  type="radio"
                  value="force_cancel_refund"
                  class="mt-1 text-primary focus:ring-primary"
                />
                <div>
                  <p class="text-sm font-bold text-on-surface">Batalkan Sesi & Refund 100% (Force Cancel & Refund)</p>
                  <p class="text-xs text-on-surface-variant mt-0.5">
                    Otomatis membatalkan janji temu ini dan membuat pengajuan refund 100% untuk dikembalikan ke klien via payment gateway. (Rekomendasi untuk Expert No Response).
                  </p>
                </div>
              </label>

              <label class="flex items-start gap-3 rounded-lg border border-outline-variant p-3 cursor-pointer transition-colors hover:bg-surface-container-low">
                <input
                  v-model="resolveForm.resolution_action"
                  type="radio"
                  value="resolve_only"
                  class="mt-1 text-primary focus:ring-primary"
                />
                <div>
                  <p class="text-sm font-bold text-on-surface">Hanya Selesaikan Tiket Support (Resolve Only)</p>
                  <p class="text-xs text-on-surface-variant mt-0.5">
                    Hanya menutup tiket support ini tanpa mengubah status janji temu (Gunakan jika masalah diselesaikan secara manual/luar aplikasi).
                  </p>
                </div>
              </label>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-on-surface-variant mb-1">Catatan Resolusi (Min. 3 Karakter)</label>
            <textarea
              v-model="resolveForm.reason"
              placeholder="Jelaskan alasan atau tindakan yang telah diambil untuk menyelesaikan tiket ini..."
              rows="3"
              class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none"
              required
            ></textarea>
          </div>

          <div class="flex items-center justify-end gap-3 pt-2">
            <button
              type="button"
              class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
              @click="showResolveModal = false"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="resolveForm.reason.trim().length < 3 || processingKey === `support-${selectedSupportCase.id}`"
              class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover disabled:opacity-60"
            >
              <CheckCircle2 class="h-4 w-4" />
              Konfirmasi Selesai
            </button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
