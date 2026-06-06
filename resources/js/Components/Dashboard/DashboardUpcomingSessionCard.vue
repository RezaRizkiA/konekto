<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Clock, Info, Video, Eye, ArrowRight } from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";

interface DashboardUpcomingSession {
  id: number;
  code: string;
  expertName: string;
  expertAvatar: string | null;
  sessionTitle: string;
  dateLabel: string | null;
  timeRange: string;
  timezoneLabel: string;
  meetingLabel: string;
  meetingLink: string | null;
  status: string | null;
  statusLabel: string | null;
  paymentStatus: string | null;
  paymentStatusLabel: string | null;
}

interface Props {
  session: DashboardUpcomingSession;
}

defineProps<Props>();

const bookingTone = (status: string | null): "success" | "warning" | "info" | "neutral" => {
  if (status === "pending_expert") {
    return "warning";
  }

  if (status === "confirmed" || status === "in_progress") {
    return "info";
  }

  return "neutral";
};

const helperText = (status: string | null): string => {
  if (status === "pending_expert") {
    return "Waiting for the expert to confirm your booking request. You'll receive a notification once confirmed.";
  }

  return "Your consultation schedule is ready. Please check your booking details before the session starts.";
};
</script>

<template>
  <article class="relative overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="pointer-events-none absolute right-5 top-1/2 hidden -translate-y-1/2 text-surface-container-highest xl:block">
      <ArrowRight class="h-16 w-16" />
    </div>

    <div class="relative">
      <div class="mb-7 flex min-w-0 items-center gap-3">
        <span class="h-2.5 w-2.5 rounded-full bg-warning"></span>
        <p
          class="truncate text-sm font-black uppercase tracking-widest text-warning"
          :title="session.status === 'pending_expert' ? 'Waiting Confirmation Expert' : session.statusLabel ?? ''">
          {{ session.status === "pending_expert" ? "Waiting Confirmation Expert" : session.statusLabel }}
        </p>
      </div>

      <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
        <div class="h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
          <img
            v-if="session.expertAvatar"
            :src="session.expertAvatar"
            :alt="session.expertName"
            class="h-full w-full object-cover" />
          <div
            v-else
            class="flex h-full w-full items-center justify-center bg-primary text-2xl font-black text-on-primary">
            {{ session.expertName.charAt(0).toUpperCase() }}
          </div>
        </div>

        <div class="min-w-0 flex-1">
          <h3
            class="truncate text-2xl font-black tracking-normal text-primary"
            :title="session.expertName">
            {{ session.expertName }}
          </h3>
          <p
            class="mt-2 truncate text-base leading-6 text-on-surface"
            :title="session.sessionTitle">
            {{ session.sessionTitle }}
          </p>

          <div class="mt-4 grid min-w-0 gap-2 text-sm font-medium text-on-surface">
            <span
              class="inline-flex min-w-0 items-center gap-2"
              :title="`${session.dateLabel ?? ''} • ${session.timeRange} (${session.timezoneLabel})`">
              <Clock class="h-4 w-4 text-on-surface-variant" />
              <span class="truncate">
                {{ session.dateLabel }} • {{ session.timeRange }} ({{ session.timezoneLabel }})
              </span>
            </span>
            <span
              class="inline-flex min-w-0 items-center gap-2"
              :title="session.meetingLabel">
              <Video class="h-4 w-4 text-on-surface-variant" />
              <span class="truncate">{{ session.meetingLabel }}</span>
            </span>
          </div>
        </div>
      </div>

      <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <Link
          :href="route('bookings.show', { appointment: session.id })"
          class="inline-flex items-center justify-center gap-3 rounded-lg bg-primary px-8 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
          View Booking
          <Eye class="h-5 w-5" />
        </Link>

        <button
          type="button"
          disabled
          class="inline-flex cursor-not-allowed items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-8 py-3 text-sm font-black text-on-surface-variant opacity-70">
          Reschedule
        </button>
      </div>

      <div class="mt-7 flex flex-col gap-3 text-sm text-on-surface">
        <p
          class="flex min-w-0 items-start gap-2"
          :title="helperText(session.status)">
          <Info class="mt-0.5 h-4 w-4 shrink-0 text-on-surface-variant" />
          <span class="truncate">
            {{ helperText(session.status) }}
          </span>
        </p>

        <div class="flex flex-wrap gap-2">
          <DashboardStatusBadge
            v-if="session.paymentStatusLabel"
            :label="session.paymentStatusLabel"
            tone="success" />
          <DashboardStatusBadge
            v-if="session.statusLabel"
            :label="session.statusLabel"
            :tone="bookingTone(session.status)" />
        </div>
      </div>
    </div>
  </article>
</template>
