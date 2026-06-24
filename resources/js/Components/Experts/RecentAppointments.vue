<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Calendar, Clock, Inbox } from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import type {
  ExpertDashboardMoney,
  ExpertDashboardRecentAppointment,
} from "@/types/expert-dashboard";

const props = defineProps<{
  appointments: ExpertDashboardRecentAppointment[];
  embedded?: boolean;
}>();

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

type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

const statusTone = (status: string): StatusTone => {
  if (status === "completed") {
    return "success";
  }

  if (status === "pending_payment" || status === "pending_expert") {
    return "warning";
  }

  if (status === "rejected") {
    return "danger";
  }

  if (status === "confirmed" || status === "in_progress") {
    return "info";
  }

  return "neutral";
};
</script>

<template>
  <div>
    <div
      v-if="appointments.length > 0"
      :class="[
        'overflow-hidden rounded-lg bg-surface-container-lowest',
        props.embedded ? '' : 'border border-outline-variant shadow-modern-sm',
      ]">
      <div
        class="hidden items-center gap-5 bg-surface-container-low px-4 py-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant lg:grid lg:grid-cols-[minmax(14rem,0.9fr)_minmax(13rem,0.7fr)_minmax(8rem,0.35fr)]">
        <span>Booking</span>
        <span>Jadwal</span>
        <span>Status</span>
      </div>

      <div class="divide-y divide-outline-variant">
        <article
          v-for="appointment in appointments"
          :key="appointment.id"
          class="group relative transition-colors hover:bg-surface-container-low">
          <Link
            :href="appointment.detail_url"
            class="absolute inset-0 z-10"
            :aria-label="`Buka detail booking ${appointment.code}`" />

          <div
            class="pointer-events-none relative z-20 grid gap-4 px-4 py-4 lg:min-h-21 lg:grid-cols-[minmax(14rem,0.9fr)_minmax(13rem,0.7fr)_minmax(8rem,0.35fr)] lg:items-center lg:gap-5">
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-base font-semibold text-primary">
                <img
                  v-if="appointment.user_avatar"
                  :src="appointment.user_avatar"
                  :alt="appointment.user_name"
                  class="h-full w-full object-cover" />
                <span v-else>
                  {{ appointment.user_name.charAt(0).toUpperCase() }}
                </span>
              </div>

              <div class="min-w-0">
                <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                  <h3
                    class="truncate text-base font-semibold text-on-surface"
                    :title="appointment.user_name">
                    {{ appointment.user_name }}
                  </h3>
                  <span
                    class="text-xs font-semibold uppercase tracking-wider text-primary">
                    {{ appointment.code }}
                  </span>
                </div>
                <p
                  class="mt-1 truncate text-sm font-medium text-on-surface-variant"
                  :title="appointment.title">
                  {{ appointment.title }}
                </p>
                <p class="mt-1 truncate text-xs text-on-surface-variant">
                  {{ formatCurrency(appointment.price) }}
                  <span v-if="appointment.created_at">
                    · Masuk {{ appointment.created_at }}
                  </span>
                </p>
              </div>
            </div>

            <div
              class="grid min-w-0 gap-1.5 text-sm font-medium text-on-surface sm:grid-cols-2 lg:flex lg:items-center lg:gap-4">
              <p
                class="flex min-w-0 items-center gap-2"
                :title="appointment.appointment_date">
                <Calendar class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">{{ appointment.appointment_date }}</span>
              </p>
              <p
                class="flex min-w-0 items-center gap-2"
                :title="`${appointment.start_time} - ${appointment.end_time} WIB`">
                <Clock class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">
                  {{ appointment.start_time }} - {{ appointment.end_time }} WIB
                </span>
              </p>
            </div>

            <div class="flex flex-wrap gap-2 lg:items-center">
              <DashboardStatusBadge
                :label="appointment.status_label"
                :tone="statusTone(appointment.status)" />
            </div>
          </div>
        </article>
      </div>
    </div>

    <div
      v-else
      :class="[
        'rounded-lg px-6 py-12 text-center',
        props.embedded
          ? 'bg-surface-container-low'
          : 'border border-dashed border-outline-variant bg-surface-container-lowest',
      ]">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
        <Inbox class="h-6 w-6" />
      </div>
      <h3 class="mt-4 font-semibold text-on-surface">Belum ada appointment</h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">
        Appointment terbaru akan muncul setelah user membuat booking.
      </p>
    </div>
  </div>
</template>
