<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";

interface SupportCaseItem {
  id: number;
  appointmentId: number;
  subject: string | null;
  categoryLabel: string;
  statusLabel: string;
  userName: string | null;
  expertName: string | null;
  createdAt: string | null;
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
  bookingUrl: string;
}

const props = defineProps<{
  supportCases: SupportCaseItem[];
  rescheduleRequests: RescheduleItem[];
  refundRequests: RefundItem[];
}>();

const processingKey = ref<string | null>(null);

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
</script>

<template>
  <Head title="Support Queue" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Support Queue</h1>
          <p class="text-sm text-gray-500">
            Tindak lanjuti support case, refund, dan reschedule yang masih aktif.
          </p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Support aktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.supportCases.length }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Reschedule aktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.rescheduleRequests.length }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Refund aktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ props.refundRequests.length }}</p>
          </div>
        </div>

        <section class="mt-6 rounded-lg bg-white shadow-sm">
          <div class="border-b px-5 py-4">
            <h2 class="font-semibold text-gray-900">Reschedule Requests</h2>
          </div>
          <div class="divide-y">
            <article
              v-for="request in props.rescheduleRequests"
              :key="request.id"
              class="p-5">
              <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                  <p class="font-semibold text-gray-900">
                    {{ request.userName }} → {{ request.expertName }}
                  </p>
                  <p class="mt-1 text-sm text-gray-500">
                    {{ request.statusLabel }}<span v-if="request.waitingOnLabel"> · {{ request.waitingOnLabel }}</span>
                  </p>
                  <dl class="mt-3 grid gap-3 text-sm md:grid-cols-2">
                    <div class="rounded-lg bg-gray-50 p-3">
                      <dt class="text-xs font-semibold uppercase text-gray-400">Jadwal lama</dt>
                      <dd class="mt-1 text-gray-700">{{ request.currentSchedule }}</dd>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                      <dt class="text-xs font-semibold uppercase text-gray-400">Jadwal diminta</dt>
                      <dd class="mt-1 text-gray-700">{{ request.requestedSchedule }}</dd>
                    </div>
                  </dl>
                  <p class="mt-3 text-sm leading-6 text-gray-600">{{ request.reason }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                  <Link
                    :href="request.bookingUrl"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600">
                    Booking
                  </Link>
                  <button
                    type="button"
                    :disabled="processingKey === `reschedule-${request.id}`"
                    class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60"
                    @click="approveReschedule(request)">
                    Approve
                  </button>
                  <button
                    type="button"
                    :disabled="processingKey === `reschedule-${request.id}`"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600 disabled:opacity-60"
                    @click="declineReschedule(request)">
                    Decline
                  </button>
                </div>
              </div>
            </article>
            <p
              v-if="props.rescheduleRequests.length === 0"
              class="p-8 text-center text-sm text-gray-400">
              Tidak ada reschedule aktif.
            </p>
          </div>
        </section>

        <section class="mt-6 rounded-lg bg-white shadow-sm">
          <div class="border-b px-5 py-4">
            <h2 class="font-semibold text-gray-900">Refund Requests</h2>
          </div>
          <div class="divide-y">
            <article
              v-for="request in props.refundRequests"
              :key="request.id"
              class="p-5">
              <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                  <p class="font-semibold text-gray-900">
                    {{ request.userName }} · {{ request.amountLabel }}
                  </p>
                  <p class="mt-1 text-sm text-gray-500">
                    {{ request.statusLabel }}<span v-if="request.waitingOnLabel"> · {{ request.waitingOnLabel }}</span>
                  </p>
                  <p class="mt-3 text-sm leading-6 text-gray-600">{{ request.reason }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                  <Link
                    :href="request.bookingUrl"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600">
                    Booking
                  </Link>
                  <button
                    type="button"
                    :disabled="processingKey === `refund-${request.id}`"
                    class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60"
                    @click="approveRefund(request)">
                    Approve
                  </button>
                  <button
                    type="button"
                    :disabled="processingKey === `refund-${request.id}`"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600 disabled:opacity-60"
                    @click="declineRefund(request)">
                    Decline
                  </button>
                </div>
              </div>
            </article>
            <p
              v-if="props.refundRequests.length === 0"
              class="p-8 text-center text-sm text-gray-400">
              Tidak ada refund aktif.
            </p>
          </div>
        </section>

        <section class="mt-6 rounded-lg bg-white shadow-sm">
          <div class="border-b px-5 py-4">
            <h2 class="font-semibold text-gray-900">Support Cases</h2>
          </div>
          <div class="divide-y">
            <article
              v-for="supportCase in props.supportCases"
              :key="supportCase.id"
              class="flex flex-col gap-3 p-5 md:flex-row md:items-start md:justify-between">
              <div>
                <p class="font-semibold text-gray-900">{{ supportCase.subject ?? supportCase.categoryLabel }}</p>
                <p class="mt-1 text-sm text-gray-500">
                  {{ supportCase.statusLabel }} · {{ supportCase.categoryLabel }} · {{ supportCase.createdAt }}
                </p>
                <p class="mt-1 text-sm text-gray-500">
                  {{ supportCase.userName }} → {{ supportCase.expertName }}
                </p>
              </div>
              <Link
                :href="supportCase.bookingUrl"
                class="w-fit rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600">
                Booking
              </Link>
            </article>
            <p
              v-if="props.supportCases.length === 0"
              class="p-8 text-center text-sm text-gray-400">
              Tidak ada support case aktif.
            </p>
          </div>
        </section>
      </div>
    </div>
  </AdminLayout>
</template>
