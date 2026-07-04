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

const resolveSupport = (supportCase: SupportCaseItem): void => {
  const reason = window.prompt("Alasan resolve support case:");

  if (reason === null || reason.trim().length < 3) {
    return;
  }

  processingKey.value = `support-${supportCase.id}`;
  router.post(route("admin.support-cases.resolve", { supportCase: supportCase.id }), { reason: reason.trim() }, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const slaBadgeClasses = (sla: string): string => {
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
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Support Queue</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Tindak lanjuti support case, refund, dan reschedule yang masih aktif.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
            @click="resetFilters"
          >
            <RefreshCw class="h-4 w-4" />
            Reset Filter
          </button>
        </div>

        <!-- Dashboard Cards -->
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
          <!-- Support Cases Active -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Support Aktif</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.supportCases.length }}</h3>
            </div>
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <HelpCircle class="h-6 w-6" />
            </div>
          </div>

          <!-- Reschedule requests Active -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Reschedule Aktif</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.rescheduleRequests.length }}</h3>
            </div>
            <div class="rounded-xl bg-warning/10 p-3 text-warning">
              <CalendarRange class="h-6 w-6" />
            </div>
          </div>

          <!-- Refund active -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Refund Aktif</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ props.refundRequests.length }}</h3>
            </div>
            <div class="rounded-xl bg-error/10 p-3 text-error">
              <Landmark class="h-6 w-6" />
            </div>
          </div>
        </div>

        <!-- Filter Form -->
        <div class="mb-6 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <form class="grid gap-4 md:grid-cols-3" @change="applyFilters" @submit.prevent>
            <div class="flex flex-col gap-1.5">
              <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Tipe Antrean</label>
              <select
                name="type"
                :value="props.filters.type"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              >
                <option value="all">Semua Antrean</option>
                <option value="support">Support Cases</option>
                <option value="refund">Refund Requests</option>
                <option value="reschedule">Reschedule Requests</option>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Menunggu Respons</label>
              <select
                name="waiting_on"
                :value="props.filters.waiting_on"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              >
                <option value="all">Semua Pihak</option>
                <option value="user">User / Klien</option>
                <option value="expert">Expert / Konsultan</option>
                <option value="admin">Admin / Support</option>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Status SLA</label>
              <select
                name="sla"
                :value="props.filters.sla"
                class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              >
                <option value="all">Semua SLA</option>
                <option value="normal">Normal</option>
                <option value="urgent">Urgent</option>
                <option value="overdue">Overdue</option>
              </select>
            </div>
          </form>
        </div>

        <!-- Lists of Items -->
        <div class="space-y-8">
          <!-- 1. Reschedule Requests Section -->
          <section v-if="props.rescheduleRequests.length > 0 || props.filters.type === 'reschedule' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-6 py-4 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-lg inline-flex items-center gap-2">
                <CalendarRange class="h-5 w-5 text-warning" />
                Reschedule Requests
              </h2>
              <span class="rounded-full bg-warning/10 border border-warning/20 px-2.5 py-0.5 text-xs font-semibold text-warning">
                {{ props.rescheduleRequests.length }} Aktif
              </span>
            </div>
            <div class="divide-y divide-outline-variant/60">
              <article
                v-for="request in props.rescheduleRequests"
                :key="request.id"
                class="p-6 transition-colors hover:bg-surface-container-lowest"
              >
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                  <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                      <p class="font-bold text-on-surface text-base">
                        {{ request.userName }} → {{ request.expertName }}
                      </p>
                      <span :class="['rounded px-2 py-0.5 text-xs font-semibold uppercase tracking-wider', slaBadgeClasses(request.slaState)]">
                        SLA: {{ request.slaState }}
                      </span>
                    </div>
                    <p class="mt-1.5 text-sm text-on-surface-variant flex items-center gap-1.5">
                      <span class="font-semibold text-on-surface">{{ request.statusLabel }}</span>
                      <span v-if="request.waitingOnLabel" class="text-xs bg-surface-container px-2 py-0.5 rounded text-on-surface-variant">Menunggu: {{ request.waitingOnLabel }}</span>
                    </p>

                    <dl class="mt-4 grid gap-3 text-sm md:grid-cols-2 max-w-2xl">
                      <div class="rounded-xl border border-outline-variant bg-surface-container-low p-3.5">
                        <dt class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Jadwal Lama</dt>
                        <dd class="mt-1 text-on-surface font-medium">{{ request.currentSchedule }}</dd>
                      </div>
                      <div class="rounded-xl border border-primary/20 bg-primary/5 p-3.5">
                        <dt class="text-xs font-bold uppercase tracking-wider text-primary">Jadwal Baru Diminta</dt>
                        <dd class="mt-1 text-on-surface font-semibold">{{ request.requestedSchedule }}</dd>
                      </div>
                    </dl>

                    <div class="mt-4 rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface-variant relative">
                      <span class="absolute -top-2.5 left-3 bg-surface-container-lowest px-2 text-xs font-semibold text-on-surface-variant">Alasan Reschedule</span>
                      <p class="leading-relaxed font-normal mt-1">{{ request.reason }}</p>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-row lg:flex-col gap-2 shrink-0 self-end lg:self-start">
                    <Link
                      :href="request.bookingUrl"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-surface-container-lowest px-3.5 py-2 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                    >
                      <span>Detail Booking</span>
                      <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                    <button
                      v-if="canUpdateAppointments"
                      type="button"
                      :disabled="processingKey === `reschedule-${request.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-success px-3.5 py-2 text-xs font-bold text-on-success transition-colors hover:bg-success/90 disabled:opacity-60"
                      @click="approveReschedule(request)"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" />
                      Approve
                    </button>
                    <button
                      v-if="canUpdateAppointments"
                      type="button"
                      :disabled="processingKey === `reschedule-${request.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-error/30 text-error bg-error/5 px-3.5 py-2 text-xs font-bold transition-colors hover:bg-error/10 disabled:opacity-60"
                      @click="declineReschedule(request)"
                    >
                      <XCircle class="h-3.5 w-3.5" />
                      Decline
                    </button>
                  </div>
                </div>
              </article>
              <p
                v-if="props.rescheduleRequests.length === 0"
                class="p-8 text-center text-sm text-on-surface-variant font-medium bg-surface-container-lowest"
              >
                Tidak ada permintaan reschedule aktif.
              </p>
            </div>
          </section>

          <!-- 2. Refund Requests Section -->
          <section v-if="props.refundRequests.length > 0 || props.filters.type === 'refund' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-6 py-4 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-lg inline-flex items-center gap-2">
                <Landmark class="h-5 w-5 text-error" />
                Refund Requests
              </h2>
              <span class="rounded-full bg-error/10 border border-error/20 px-2.5 py-0.5 text-xs font-semibold text-error">
                {{ props.refundRequests.length }} Aktif
              </span>
            </div>
            <div class="divide-y divide-outline-variant/60">
              <article
                v-for="request in props.refundRequests"
                :key="request.id"
                class="p-6 transition-colors hover:bg-surface-container-lowest"
              >
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                  <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                      <p class="font-bold text-on-surface text-base">
                        {{ request.userName }} · <span class="text-error font-extrabold">{{ request.amountLabel }}</span>
                      </p>
                      <span :class="['rounded px-2 py-0.5 text-xs font-semibold uppercase tracking-wider', slaBadgeClasses(request.slaState)]">
                        SLA: {{ request.slaState }}
                      </span>
                    </div>
                    <p class="mt-1.5 text-sm text-on-surface-variant flex items-center gap-1.5">
                      <span class="font-semibold text-on-surface">{{ request.statusLabel }}</span>
                      <span v-if="request.waitingOnLabel" class="text-xs bg-surface-container px-2 py-0.5 rounded text-on-surface-variant">Menunggu: {{ request.waitingOnLabel }}</span>
                    </p>

                    <div v-if="request.gatewayStatus || request.gatewayError" class="mt-3 inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-1.5 text-xs font-mono text-on-surface-variant">
                      <ShieldAlert class="h-3.5 w-3.5 text-warning" />
                      <span>Gateway: {{ request.gatewayStatus ?? '-' }}</span>
                      <span v-if="request.gatewayError" class="text-error">· {{ request.gatewayError }}</span>
                    </div>

                    <div class="mt-4 rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface-variant relative">
                      <span class="absolute -top-2.5 left-3 bg-surface-container-lowest px-2 text-xs font-semibold text-on-surface-variant">Alasan Refund</span>
                      <p class="leading-relaxed font-normal mt-1">{{ request.reason }}</p>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-row lg:flex-col gap-2 shrink-0 self-end lg:self-start">
                    <Link
                      :href="request.bookingUrl"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-surface-container-lowest px-3.5 py-2 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                    >
                      <span>Detail Booking</span>
                      <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                    <button
                      v-if="request.canRetryGateway && canRefundTransactions"
                      type="button"
                      :disabled="processingKey === `refund-${request.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-warning px-3.5 py-2 text-xs font-bold text-on-warning transition-colors hover:bg-warning/90 disabled:opacity-60"
                      @click="retryRefund(request)"
                    >
                      <RefreshCw class="h-3.5 w-3.5" />
                      Retry Gateway
                    </button>
                    <button
                      v-if="canRefundTransactions"
                      type="button"
                      :disabled="processingKey === `refund-${request.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-success px-3.5 py-2 text-xs font-bold text-on-success transition-colors hover:bg-success/90 disabled:opacity-60"
                      @click="approveRefund(request)"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" />
                      Approve
                    </button>
                    <button
                      v-if="canRefundTransactions"
                      type="button"
                      :disabled="processingKey === `refund-${request.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-error/30 text-error bg-error/5 px-3.5 py-2 text-xs font-bold transition-colors hover:bg-error/10 disabled:opacity-60"
                      @click="declineRefund(request)"
                    >
                      <XCircle class="h-3.5 w-3.5" />
                      Decline
                    </button>
                  </div>
                </div>
              </article>
              <p
                v-if="props.refundRequests.length === 0"
                class="p-8 text-center text-sm text-on-surface-variant font-medium bg-surface-container-lowest"
              >
                Tidak ada permintaan refund aktif.
              </p>
            </div>
          </section>

          <!-- 3. Support Cases Section -->
          <section v-if="props.supportCases.length > 0 || props.filters.type === 'support' || props.filters.type === 'all'" class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
            <div class="bg-surface-container-low border-b border-outline-variant px-6 py-4 flex items-center justify-between">
              <h2 class="font-bold text-on-surface text-lg inline-flex items-center gap-2">
                <HelpCircle class="h-5 w-5 text-primary" />
                Support Cases
              </h2>
              <span class="rounded-full bg-primary/10 border border-primary/20 px-2.5 py-0.5 text-xs font-semibold text-primary">
                {{ props.supportCases.length }} Aktif
              </span>
            </div>
            <div class="divide-y divide-outline-variant/60">
              <article
                v-for="supportCase in props.supportCases"
                :key="supportCase.id"
                class="p-6 transition-colors hover:bg-surface-container-lowest"
              >
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                  <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                      <p class="font-bold text-on-surface text-base">
                        {{ supportCase.subject ?? supportCase.categoryLabel }}
                      </p>
                      <span :class="['rounded px-2 py-0.5 text-xs font-semibold uppercase tracking-wider', slaBadgeClasses(supportCase.slaState)]">
                        SLA: {{ supportCase.slaState }}
                      </span>
                    </div>
                    <p class="mt-1 text-xs text-on-surface-variant">
                      Kategori: <span class="font-semibold text-on-surface">{{ supportCase.categoryLabel }}</span> · Status: <span class="font-semibold text-on-surface">{{ supportCase.statusLabel }}</span> · Diajukan: {{ supportCase.createdAt }}
                    </p>
                    <p class="mt-2 text-sm text-on-surface-variant font-medium">
                      {{ supportCase.userName }} → {{ supportCase.expertName }}
                    </p>

                    <div v-if="supportCase.latestInternalNote" class="mt-4 rounded-xl border border-primary/20 bg-primary/5 p-4 text-sm text-on-surface-variant relative">
                      <span class="absolute -top-2.5 left-3 bg-surface-container-lowest px-2 text-xs font-bold text-primary inline-flex items-center gap-1">
                        <MessageSquare class="h-3 w-3" />
                        Catatan Internal Terakhir
                      </span>
                      <p class="leading-relaxed font-normal mt-1">{{ supportCase.latestInternalNote }}</p>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-row lg:flex-col gap-2 shrink-0 self-end lg:self-start">
                    <Link
                      :href="supportCase.bookingUrl"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant bg-surface-container-lowest px-3.5 py-2 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                    >
                      <span>Detail Booking</span>
                      <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                    <button
                      v-if="canUpdateAppointments"
                      type="button"
                      :disabled="processingKey === `support-${supportCase.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-outline-variant bg-surface-container-lowest px-3.5 py-2 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low disabled:opacity-60"
                      @click="addSupportNote(supportCase)"
                    >
                      <Clipboard class="h-3.5 w-3.5 text-on-surface-variant" />
                      Add Note
                    </button>
                    <button
                      v-if="canUpdateAppointments"
                      type="button"
                      :disabled="processingKey === `support-${supportCase.id}`"
                      class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-bold text-on-primary transition-colors hover:bg-primary-hover disabled:opacity-60"
                      @click="resolveSupport(supportCase)"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" />
                      Resolve
                    </button>
                  </div>
                </div>
              </article>
              <p
                v-if="props.supportCases.length === 0"
                class="p-8 text-center text-sm text-on-surface-variant font-medium bg-surface-container-lowest"
              >
                Tidak ada support case aktif.
              </p>
            </div>
          </section>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
