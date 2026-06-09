<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import {
  Calendar,
  Clock,
  Eye,
  MessageCircle,
  Video,
} from "lucide-vue-next";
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
  startsAt: string;
  endsAt: string;
  serverNow: string;
  canViewBooking: boolean;
  canJoinMeeting: boolean;
  joinAvailableAt: string;
  showCountdown: boolean;
  countdownTarget: string | null;
  urgencyState: string;
  expertResponseState: string;
  primaryAction: "view_booking" | "join_meeting" | "disabled";
}

interface Props {
  session: DashboardUpcomingSession;
  embedded?: boolean;
}

type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

interface DisplayState {
  label: string;
  description: string;
  tone: StatusTone;
  showEscalationAction: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  embedded: false,
});
const { locale, t } = useI18n();

const now = ref<number>(Date.now());
let ticker: ReturnType<typeof window.setInterval> | null = null;

const isPendingExpert = computed<boolean>(() => props.session.status === "pending_expert");
const isConfirmedOrLive = computed<boolean>(() => props.session.status === "confirmed" || props.session.status === "in_progress");
const canJoin = computed<boolean>(() => props.session.canJoinMeeting && Boolean(props.session.meetingLink));
const bookingHref = computed<string>(() => route("bookings.show", { appointment: props.session.id }));
const chatHref = computed<string>(() => `${bookingHref.value}#appointment-chat`);

const joinAvailableLabel = computed<string>(() => {
  const timestamp = Date.parse(props.session.joinAvailableAt);

  if (Number.isNaN(timestamp)) {
    return t("dashboard.upcoming.joinAvailableFallback");
  }

  const time = new Intl.DateTimeFormat(locale.value === "en" ? "en-US" : "id-ID", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
    timeZone: "Asia/Jakarta",
  }).format(new Date(timestamp));

  return t("dashboard.upcoming.joinAvailableAt", { time });
});

const countdownMs = computed<number>(() => {
  if (!props.session.showCountdown || !props.session.countdownTarget) {
    return 0;
  }

  const target = Date.parse(props.session.countdownTarget);

  if (Number.isNaN(target)) {
    return 0;
  }

  return Math.max(target - now.value, 0);
});

const countdownLabel = computed<string>(() => {
  const totalSeconds = Math.ceil(countdownMs.value / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
});

const displayState = computed<DisplayState>(() => {
  if (props.session.expertResponseState === "overdue") {
    return {
      label: t("dashboard.upcoming.status.overdue"),
      description: t("dashboard.upcoming.helper.overdue"),
      tone: "danger",
      showEscalationAction: true,
    };
  }

  if (props.session.expertResponseState === "urgent_h1") {
    return {
      label: t("dashboard.upcoming.status.urgentH1"),
      description: t("dashboard.upcoming.helper.urgentH1"),
      tone: "warning",
      showEscalationAction: true,
    };
  }

  if (props.session.expertResponseState === "warning_h24") {
    return {
      label: t("dashboard.upcoming.status.warningH24"),
      description: t("dashboard.upcoming.helper.warningH24"),
      tone: "warning",
      showEscalationAction: false,
    };
  }

  if (isPendingExpert.value) {
    return {
      label: t("dashboard.upcoming.status.pendingExpert"),
      description: t("dashboard.upcoming.helper.pendingExpert"),
      tone: "warning",
      showEscalationAction: false,
    };
  }

  if (canJoin.value) {
    return {
      label: t("dashboard.upcoming.status.ready"),
      description: t("dashboard.upcoming.helper.ready"),
      tone: "success",
      showEscalationAction: false,
    };
  }

  if (props.session.showCountdown) {
    return {
      label: t("dashboard.upcoming.status.countdown"),
      description: t("dashboard.upcoming.helper.countdown"),
      tone: "info",
      showEscalationAction: false,
    };
  }

  if (isConfirmedOrLive.value) {
    return {
      label: props.session.statusLabel ?? t("dashboard.upcoming.status.confirmed"),
      description: t("dashboard.upcoming.helper.confirmed"),
      tone: "info",
      showEscalationAction: false,
    };
  }

  return {
    label: props.session.statusLabel ?? t("dashboard.upcoming.status.fallback"),
    description: t("dashboard.upcoming.helper.fallback"),
    tone: "neutral",
    showEscalationAction: false,
  };
});

onMounted(() => {
  ticker = window.setInterval(() => {
    now.value = Date.now();
  }, 1000);
});

onUnmounted(() => {
  if (ticker) {
    window.clearInterval(ticker);
  }
});
</script>

<template>
  <article
    :class="[
      props.embedded ? '' : 'rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm sm:p-6',
    ]">
    <div class="flex flex-col gap-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
          <DashboardStatusBadge
            :label="displayState.label"
            :tone="displayState.tone" />
          <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            {{ t("dashboard.upcoming.bookingCode", { code: session.code }) }}
          </span>
        </div>

        <span
          v-if="session.paymentStatusLabel"
          class="text-sm font-medium text-on-surface-variant">
          {{ t("dashboard.upcoming.paymentStatus", { status: session.paymentStatusLabel }) }}
        </span>
      </div>

      <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row">
          <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
            <img
              v-if="session.expertAvatar"
              :src="session.expertAvatar"
              :alt="session.expertName"
              class="h-full w-full object-cover" />
            <div
              v-else
              class="flex h-full w-full items-center justify-center bg-primary text-xl font-semibold text-on-primary">
              {{ session.expertName.charAt(0).toUpperCase() }}
            </div>
          </div>

          <div class="min-w-0 flex-1">
            <h3
              class="truncate text-xl font-semibold tracking-normal text-on-surface"
              :title="session.expertName">
              {{ session.expertName }}
            </h3>
            <p
              class="mt-1 truncate text-base leading-6 text-on-surface-variant"
              :title="session.sessionTitle">
              {{ session.sessionTitle }}
            </p>

            <div class="mt-4 grid min-w-0 gap-2 text-sm font-medium text-on-surface sm:grid-cols-2">
              <span
                class="inline-flex min-w-0 items-center gap-2"
                :title="`${session.dateLabel ?? ''} • ${session.timeRange} (${session.timezoneLabel})`">
                <Calendar class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">
                  {{ session.dateLabel }} • {{ session.timeRange }} {{ session.timezoneLabel }}
                </span>
              </span>
              <span
                class="inline-flex min-w-0 items-center gap-2"
                :title="session.meetingLabel">
                <Video class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">{{ session.meetingLabel }}</span>
              </span>
            </div>

            <p class="mt-4 max-w-3xl text-sm leading-6 text-on-surface-variant">
              {{ displayState.description }}
            </p>
          </div>
        </div>

        <div class="flex flex-col gap-3 lg:min-w-68 lg:items-end">
          <div
            v-if="session.showCountdown"
            class="flex w-full items-center justify-between gap-4 rounded-lg bg-surface-container-low px-4 py-3 lg:w-auto lg:min-w-60">
            <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              {{ t("dashboard.upcoming.countdownLabel") }}
            </span>
            <span class="text-xl font-semibold tabular-nums text-primary">
              {{ countdownLabel }}
            </span>
          </div>

          <a
            v-if="canJoin"
            :href="session.meetingLink ?? '#'"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary lg:w-auto">
            {{ t("dashboard.upcoming.joinMeeting") }}
            <Video class="h-4 w-4" />
          </a>

          <button
            v-else-if="isConfirmedOrLive"
            type="button"
            disabled
            class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-surface-container-low px-5 py-3 text-sm font-semibold text-on-surface-variant lg:w-auto">
            {{ joinAvailableLabel }}
            <Clock class="h-4 w-4" />
          </button>

          <Link
            :href="bookingHref"
            :class="[
              'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg px-5 py-3 text-sm font-semibold transition-colors lg:w-auto',
              canJoin || isConfirmedOrLive
                ? 'border border-outline-variant bg-surface-container-lowest text-primary hover:bg-surface-container'
                : 'bg-primary text-on-primary shadow-modern-sm hover:bg-tertiary',
            ]">
            {{ t("dashboard.upcoming.viewBooking") }}
            <Eye class="h-4 w-4" />
          </Link>

          <Link
            v-if="displayState.showEscalationAction"
            :href="chatHref"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container lg:w-auto">
            {{ t("dashboard.upcoming.chatExpert") }}
            <MessageCircle class="h-4 w-4" />
          </Link>
        </div>
      </div>
    </div>
  </article>
</template>
