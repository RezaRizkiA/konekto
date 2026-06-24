<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import { Inbox } from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import type { ExpertDashboardRescheduleRequest } from "@/types/expert-dashboard";

const props = defineProps<{
  requests: ExpertDashboardRescheduleRequest[];
}>();

interface DecideRescheduleForm {
  note: string | null;
}

const processingId = ref<number | null>(null);
const decliningId = ref<number | null>(null);
const approveForm = useForm<DecideRescheduleForm>({
  note: null,
});
const declineForm = useForm<DecideRescheduleForm>({
  note: null,
});

const openDecline = (requestId: number): void => {
  decliningId.value = requestId;
  declineForm.reset();
  declineForm.clearErrors();
};

const closeDecline = (): void => {
  decliningId.value = null;
  declineForm.reset();
  declineForm.clearErrors();
};

const approve = (requestId: number): void => {
  processingId.value = requestId;
  approveForm.post(route("expert.reschedule-requests.approve", { rescheduleRequest: requestId }), {
    preserveScroll: true,
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const decline = (requestId: number): void => {
  processingId.value = requestId;
  declineForm.transform(data => ({
    note: data.note?.trim() || null,
  })).post(route("expert.reschedule-requests.decline", { rescheduleRequest: requestId }), {
    preserveScroll: true,
    onSuccess: closeDecline,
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
          Reschedule
        </p>
        <h2 class="mt-1 text-lg font-semibold text-on-surface">
          Menunggu keputusan
        </h2>
      </div>
      <DashboardStatusBadge
        v-if="props.requests.length > 0"
        :label="`${props.requests.length} request`"
        tone="warning" />
    </div>

    <div v-if="props.requests.length > 0" class="divide-y divide-outline-variant">
      <article
        v-for="request in props.requests"
        :key="request.id"
        class="px-5 py-4 transition-colors hover:bg-surface-container-low">
        <div class="flex items-start gap-3">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-sm font-semibold text-primary">
            <img
              v-if="request.user_avatar"
              :src="request.user_avatar"
              :alt="request.user_name ?? 'User'"
              class="h-full w-full object-cover" />
            <span v-else>{{ request.user_name?.charAt(0).toUpperCase() ?? "U" }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
              <div class="min-w-0">
                <p class="font-semibold text-on-surface">
                  {{ request.user_name ?? "User Konekto" }}
                </p>
                <p class="mt-0.5 truncate text-sm text-on-surface-variant">
                  {{ request.skill }} - {{ request.title }}
                </p>
              </div>
              <Link
                :href="request.detail_url"
                class="inline-flex min-h-9 w-fit items-center justify-center rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary">
                Detail
              </Link>
            </div>

            <dl class="mt-3 grid gap-3 rounded-lg bg-surface-container-low p-3 text-xs sm:grid-cols-2">
              <div>
                <dt class="font-semibold uppercase tracking-wider text-on-surface-variant">
                  Jadwal lama
                </dt>
                <dd class="mt-1 font-medium text-on-surface">
                  {{ request.current_date }} - {{ request.current_time }}
                </dd>
              </div>
              <div>
                <dt class="font-semibold uppercase tracking-wider text-on-surface-variant">
                  Jadwal diminta
                </dt>
                <dd class="mt-1 font-medium text-on-surface">
                  {{ request.requested_date ?? "Belum diisi" }} -
                  {{ request.requested_time || "Belum diisi" }}
                </dd>
              </div>
            </dl>

            <p class="mt-3 text-sm leading-6 text-on-surface-variant">
              {{ request.reason }}
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                :disabled="processingId === request.id"
                class="inline-flex min-h-9 items-center justify-center rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60"
                @click="approve(request.id)">
                {{ processingId === request.id ? "Memproses" : "Approve" }}
              </button>
              <button
                type="button"
                :disabled="processingId === request.id"
                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface disabled:cursor-not-allowed disabled:opacity-60"
                @click="openDecline(request.id)">
                Decline
              </button>
            </div>

            <div
              v-if="decliningId === request.id"
              class="mt-3 rounded-lg border border-outline-variant bg-surface-container-low p-3">
              <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Catatan penolakan
              </label>
              <textarea
                v-model="declineForm.note"
                rows="3"
                placeholder="Opsional: jelaskan kenapa jadwal ini belum bisa disetujui."
                class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant"></textarea>
              <p
                v-if="declineForm.errors.note"
                class="mt-1 text-xs font-medium text-error">
                {{ declineForm.errors.note }}
              </p>
              <div class="mt-2 flex flex-wrap gap-2">
                <button
                  type="button"
                  :disabled="processingId === request.id"
                  class="rounded-lg bg-error-container px-3 py-1.5 text-xs font-semibold text-on-error-container transition-colors hover:bg-error-container/80 disabled:cursor-not-allowed disabled:opacity-60"
                  @click="decline(request.id)">
                  {{ processingId === request.id ? "Mengirim" : "Kirim decline" }}
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low"
                  @click="closeDecline">
                  Batal
                </button>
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
      <h3 class="mt-4 font-semibold text-on-surface">
        Belum ada request reschedule
      </h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">
        Permintaan perubahan jadwal dari user akan muncul di sini.
      </p>
    </div>
  </section>
</template>
