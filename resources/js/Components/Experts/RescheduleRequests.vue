<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";

interface RescheduleRequest {
  id: number;
  appointment_id: number;
  user_name: string | null;
  user_avatar: string | null;
  skill: string;
  title: string;
  current_date: string;
  current_time: string;
  requested_date: string | null;
  requested_time: string;
  reason: string;
  detail_url: string;
}

const props = defineProps<{
  requests: RescheduleRequest[];
}>();

const processingId = ref<number | null>(null);

const approve = (requestId: number): void => {
  processingId.value = requestId;
  router.post(route("expert.reschedule-requests.approve", { rescheduleRequest: requestId }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const decline = (requestId: number): void => {
  const note = window.prompt("Catatan penolakan reschedule:");

  if (note === null) {
    return;
  }

  processingId.value = requestId;
  router.post(route("expert.reschedule-requests.decline", { rescheduleRequest: requestId }), {
    note: note.trim() || null,
  }, {
    preserveScroll: true,
    onFinish: () => {
      processingId.value = null;
    },
  });
};
</script>

<template>
  <section class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="flex items-center justify-between border-b px-5 py-4">
      <h3 class="font-semibold text-gray-900">Reschedule menunggu keputusan</h3>
      <span
        v-if="props.requests.length > 0"
        class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">
        {{ props.requests.length }} request
      </span>
    </div>

    <div
      v-if="props.requests.length > 0"
      class="divide-y">
      <article
        v-for="request in props.requests"
        :key="request.id"
        class="px-5 py-4">
        <div class="flex items-start gap-3">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100">
            <img
              v-if="request.user_avatar"
              :src="request.user_avatar"
              class="h-full w-full object-cover" />
            <span
              v-else
              class="text-sm text-gray-400">
              {{ request.user_name?.charAt(0) ?? "U" }}
            </span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="font-medium text-gray-900">{{ request.user_name }}</p>
                <p class="mt-0.5 text-sm text-gray-500">
                  {{ request.skill }} - {{ request.title }}
                </p>
              </div>
              <a
                :href="request.detail_url"
                class="shrink-0 rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50">
                Detail
              </a>
            </div>

            <dl class="mt-3 grid gap-3 rounded-lg bg-gray-50 p-3 text-xs sm:grid-cols-2">
              <div>
                <dt class="font-semibold uppercase tracking-wide text-gray-400">Jadwal lama</dt>
                <dd class="mt-1 font-medium text-gray-700">
                  {{ request.current_date }} · {{ request.current_time }}
                </dd>
              </div>
              <div>
                <dt class="font-semibold uppercase tracking-wide text-gray-400">Jadwal diminta</dt>
                <dd class="mt-1 font-medium text-gray-700">
                  {{ request.requested_date ?? "Belum diisi" }} · {{ request.requested_time || "Belum diisi" }}
                </dd>
              </div>
            </dl>

            <p class="mt-3 text-sm leading-6 text-gray-600">
              {{ request.reason }}
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                :disabled="processingId === request.id"
                class="rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-60"
                @click="approve(request.id)">
                {{ processingId === request.id ? "Memproses" : "Approve" }}
              </button>
              <button
                type="button"
                :disabled="processingId === request.id"
                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-60"
                @click="decline(request.id)">
                Decline
              </button>
            </div>
          </div>
        </div>
      </article>
    </div>

    <div
      v-else
      class="px-5 py-10 text-center text-gray-400">
      <p>Belum ada request reschedule.</p>
    </div>
  </section>
</template>
