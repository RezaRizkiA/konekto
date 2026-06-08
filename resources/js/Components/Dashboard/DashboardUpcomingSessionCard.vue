<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import {
  AlertTriangle,
  ArrowRight,
  CheckCircle2,
  Clock,
  Eye,
  Headphones,
  Info,
  MessageCircle,
  ShieldCheck,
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
}

const props = defineProps<Props>();
const { locale, t } = useI18n();

const now = ref<number>(Date.now());
let ticker: ReturnType<typeof window.setInterval> | null = null;

const isPendingExpert = computed<boolean>(() => props.session.status === "pending_expert");
const canJoin = computed<boolean>(() => props.session.canJoinMeeting && Boolean(props.session.meetingLink));
const bookingHref = computed<string>(() => route("bookings.show", { appointment: props.session.id }));
const chatHref = computed<string>(() => `${bookingHref.value}#appointment-chat`);
const supportHref = computed<string>(() => `${bookingHref.value}#help-center`);

const bookingTone = (
  status: string | null,
  expertResponseState: string,
): "success" | "warning" | "danger" | "info" | "neutral" => {
  if (["urgent_h1", "overdue"].includes(expertResponseState)) {
    return "danger";
  }

  if (status === "pending_expert") {
    return "warning";
  }

  if (status === "confirmed" || status === "in_progress") {
    return "info";
  }

  return "neutral";
};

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

const statusHeadline = computed<string>(() => {
  if (props.session.expertResponseState === "overdue") {
    return t("dashboard.upcoming.status.overdue");
  }

  if (props.session.expertResponseState === "urgent_h1") {
    return t("dashboard.upcoming.status.urgentH1");
  }

  if (props.session.expertResponseState === "warning_h24") {
    return t("dashboard.upcoming.status.warningH24");
  }

  if (isPendingExpert.value) {
    return t("dashboard.upcoming.status.pendingExpert");
  }

  if (props.session.showCountdown) {
    return t("dashboard.upcoming.status.countdown");
  }

  return props.session.statusLabel ?? t("dashboard.upcoming.status.fallback");
});

const helperText = computed<string>(() => {
  if (props.session.expertResponseState === "overdue") {
    return t("dashboard.upcoming.helper.overdue");
  }

  if (props.session.expertResponseState === "urgent_h1") {
    return t("dashboard.upcoming.helper.urgentH1");
  }

  if (props.session.expertResponseState === "warning_h24") {
    return t("dashboard.upcoming.helper.warningH24");
  }

  if (isPendingExpert.value) {
    return t("dashboard.upcoming.helper.pendingExpert");
  }

  if (props.session.showCountdown) {
    return t("dashboard.upcoming.helper.countdown");
  }

  return t("dashboard.upcoming.helper.confirmed");
});

const indicatorClass = computed<string>(() => {
  if (["urgent_h1", "overdue"].includes(props.session.expertResponseState)) {
    return "bg-error";
  }

  if (isPendingExpert.value || props.session.expertResponseState === "warning_h24") {
    return "bg-warning";
  }

  return "bg-success";
});

const statusTextClass = computed<string>(() => {
  if (["urgent_h1", "overdue"].includes(props.session.expertResponseState)) {
    return "text-error";
  }

  if (isPendingExpert.value || props.session.expertResponseState === "warning_h24") {
    return "text-warning";
  }

  return "text-success";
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
  <article class="relative overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="pointer-events-none absolute right-5 top-1/2 hidden -translate-y-1/2 text-surface-container-highest xl:block">
      <ArrowRight class="h-16 w-16" />
    </div>

    <div class="relative">
      <div class="mb-7 flex min-w-0 items-center gap-3">
        <span :class="['h-2.5 w-2.5 rounded-full', indicatorClass]"></span>
        <p
          :class="['truncate text-sm font-semibold uppercase tracking-widest', statusTextClass]"
          :title="statusHeadline">
          {{ statusHeadline }}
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
            class="flex h-full w-full items-center justify-center bg-primary text-2xl font-bold text-on-primary">
            {{ session.expertName.charAt(0).toUpperCase() }}
          </div>
        </div>

        <div class="min-w-0 flex-1">
          <h3
            class="truncate text-2xl font-bold tracking-normal text-primary"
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

      <div
        v-if="session.showCountdown"
        class="mt-7 grid gap-3 rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:grid-cols-[1fr_auto] sm:items-center">
        <div class="flex min-w-0 items-center gap-3">
          <Clock class="h-5 w-5 shrink-0 text-primary" />
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
              {{ t("dashboard.upcoming.countdownLabel") }}
            </p>
            <p class="mt-1 truncate text-sm font-semibold text-on-surface">
              {{ t("dashboard.upcoming.countdownText") }}
            </p>
          </div>
        </div>
        <p class="text-3xl font-bold tabular-nums text-primary">{{ countdownLabel }}</p>
      </div>

      <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <a
          v-if="canJoin"
          :href="session.meetingLink ?? '#'"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center justify-center gap-3 rounded-lg bg-primary px-8 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
          {{ t("dashboard.upcoming.joinMeeting") }}
          <Video class="h-5 w-5" />
        </a>

        <button
          v-else-if="session.status === 'confirmed' || session.status === 'in_progress'"
          type="button"
          disabled
          class="inline-flex cursor-not-allowed items-center justify-center gap-3 rounded-lg bg-primary/45 px-8 py-3 text-sm font-semibold text-on-primary shadow-modern-sm">
          {{ joinAvailableLabel }}
          <Video class="h-5 w-5" />
        </button>

        <Link
          :href="bookingHref"
          :class="[
            'inline-flex items-center justify-center gap-3 rounded-lg px-8 py-3 text-sm font-semibold shadow-modern-sm transition-colors',
            canJoin ? 'border border-outline-variant bg-surface-container-lowest text-primary hover:bg-surface-container' : 'bg-primary text-on-primary hover:bg-tertiary',
          ]">
          {{ t("dashboard.upcoming.viewBooking") }}
          <Eye class="h-5 w-5" />
        </Link>

        <Link
          v-if="isPendingExpert"
          :href="chatHref"
          class="inline-flex items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-8 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container">
          {{ t("dashboard.upcoming.chatExpert") }}
          <MessageCircle class="h-5 w-5" />
        </Link>
      </div>

      <div class="mt-7 flex flex-col gap-3 text-sm text-on-surface">
        <p
          class="flex min-w-0 items-start gap-2"
          :title="helperText">
          <Info class="mt-0.5 h-4 w-4 shrink-0 text-on-surface-variant" />
          <span>{{ helperText }}</span>
        </p>

        <div
          v-if="isPendingExpert"
          class="grid gap-2 rounded-lg bg-surface-container-low p-3 text-xs font-semibold text-on-surface-variant sm:grid-cols-3">
          <span class="inline-flex items-center gap-2">
            <CheckCircle2 class="h-4 w-4 text-success" />
            {{ t("dashboard.upcoming.paymentSuccessful") }}
          </span>
          <span class="inline-flex items-center gap-2">
            <ShieldCheck class="h-4 w-4 text-primary" />
            {{ t("dashboard.upcoming.expertNotified") }}
          </span>
          <Link
            :href="supportHref"
            class="inline-flex items-center gap-2 font-semibold text-primary">
            <Headphones class="h-4 w-4" />
            {{ t("dashboard.upcoming.supportStandby") }}
          </Link>
        </div>

        <p
          v-if="session.expertResponseState === 'urgent_h1' || session.expertResponseState === 'overdue'"
          class="flex items-start gap-2 rounded-lg bg-error-container px-3 py-2 text-xs font-semibold text-on-error-container">
          <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
          <span>{{ t("dashboard.upcoming.urgentNotice") }}</span>
        </p>

        <div class="flex flex-wrap gap-2">
          <DashboardStatusBadge
            v-if="session.paymentStatusLabel"
            :label="session.paymentStatusLabel"
            tone="success" />
          <DashboardStatusBadge
            v-if="session.statusLabel"
            :label="session.statusLabel"
            :tone="bookingTone(session.status, session.expertResponseState)" />
        </div>
      </div>
    </div>
  </article>
</template>
