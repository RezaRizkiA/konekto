<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import axios from "axios";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { useI18n } from "vue-i18n";
import {
  Calendar,
  Clock,
  Eye,
  Headphones,
  MessageCircle,
  Video,
} from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import type { DashboardUpcomingSession } from "@/types";

interface Props {
  session: DashboardUpcomingSession;
  embedded?: boolean;
}

type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

interface DisplayState {
  label: string;
  description: string;
  tone: StatusTone;
}

const props = withDefaults(defineProps<Props>(), {
  embedded: false,
});
const emit = defineEmits<{
  (event: "refresh-session"): void;
}>();
const { locale, t } = useI18n();

const parseTimestamp = (value: string | null, fallback: number): number => {
  if (!value) {
    return fallback;
  }

  const timestamp = Date.parse(value);

  return Number.isNaN(timestamp) ? fallback : timestamp;
};

const clientNow = ref<number>(Date.now());
const serverNowBaseline = ref<number>(
  parseTimestamp(props.session.serverNow, clientNow.value),
);
const clientNowBaseline = ref<number>(clientNow.value);
const hasRequestedCountdownRefresh = ref<boolean>(false);
const isOpeningSupportCase = ref<boolean>(false);
const supportActionError = ref<string | null>(null);
let ticker: ReturnType<typeof window.setInterval> | null = null;

const serverSyncedNow = computed<number>(
  () => serverNowBaseline.value + (clientNow.value - clientNowBaseline.value),
);
const isPendingExpert = computed<boolean>(
  () => props.session.status === "pending_expert",
);
const isConfirmedOrLive = computed<boolean>(
  () =>
    props.session.status === "confirmed" ||
    props.session.status === "in_progress",
);
const isOverdue = computed<boolean>(
  () => props.session.expertResponseState === "overdue",
);
const isUrgentH1 = computed<boolean>(
  () => props.session.expertResponseState === "urgent_h1",
);
const canOpenSupportCase = computed<boolean>(
  () => props.session.canOpenSupportCase,
);
const canJoin = computed<boolean>(
  () =>
    props.session.primaryAction === "join_meeting" &&
    props.session.canJoinMeeting &&
    Boolean(props.session.meetingLink),
);
const isMissingMeetingLink = computed<boolean>(
  () => isConfirmedOrLive.value && !props.session.meetingLink,
);
const shouldShowDisabledPrimary = computed<boolean>(
  () =>
    props.session.primaryAction === "disabled" ||
    (isConfirmedOrLive.value &&
      !canJoin.value &&
      Boolean(props.session.meetingLink)),
);
const shouldShowViewBooking = computed<boolean>(
  () =>
    props.session.primaryAction === "view_booking" ||
    props.session.canViewBooking ||
    canJoin.value ||
    shouldShowDisabledPrimary.value,
);
const bookingHref = computed<string>(() =>
  route("user.appointment.show", { appointment: props.session.id }),
);
const chatHref = computed<string>(
  () => `${bookingHref.value}#appointment-chat`,
);
const scheduleLabel = computed<string>(() => {
  const timeLabel =
    `${props.session.timeRange} ${props.session.timezoneLabel}`.trim();

  return props.session.dateLabel
    ? `${props.session.dateLabel} • ${timeLabel}`
    : timeLabel;
});

const joinAvailableLabel = computed<string>(() => {
  const timestamp = Date.parse(props.session.joinAvailableAt);

  if (Number.isNaN(timestamp)) {
    return t("dashboard.upcoming.joinAvailableFallback");
  }

  const time = new Intl.DateTimeFormat(
    locale.value === "en" ? "en-US" : "id-ID",
    {
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
      timeZone: "Asia/Jakarta",
    },
  ).format(new Date(timestamp));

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

  return Math.max(target - serverSyncedNow.value, 0);
});

const countdownLabel = computed<string>(() => {
  const totalSeconds = Math.ceil(countdownMs.value / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
});

const displayState = computed<DisplayState>(() => {
  if (isOverdue.value) {
    return {
      label: t("dashboard.upcoming.status.overdue"),
      description: t("dashboard.upcoming.helper.overdue"),
      tone: "danger",
    };
  }

  if (isUrgentH1.value) {
    return {
      label: t("dashboard.upcoming.status.urgentH1"),
      description: t("dashboard.upcoming.helper.urgentH1"),
      tone: "warning",
    };
  }

  if (props.session.expertResponseState === "warning_h24") {
    return {
      label: t("dashboard.upcoming.status.warningH24"),
      description: t("dashboard.upcoming.helper.warningH24"),
      tone: "warning",
    };
  }

  if (isPendingExpert.value) {
    return {
      label: t("dashboard.upcoming.status.pendingExpert"),
      description: t("dashboard.upcoming.helper.pendingExpert"),
      tone: "warning",
    };
  }

  if (canJoin.value) {
    return {
      label: t("dashboard.upcoming.status.ready"),
      description: t("dashboard.upcoming.helper.ready"),
      tone: "success",
    };
  }

  if (isMissingMeetingLink.value) {
    return {
      label:
        props.session.statusLabel ?? t("dashboard.upcoming.status.confirmed"),
      description: t("dashboard.upcoming.helper.missingMeetingLink"),
      tone: "info",
    };
  }

  if (props.session.showCountdown) {
    return {
      label: t("dashboard.upcoming.status.countdown"),
      description: t("dashboard.upcoming.helper.countdown"),
      tone: "info",
    };
  }

  if (isConfirmedOrLive.value) {
    return {
      label:
        props.session.statusLabel ?? t("dashboard.upcoming.status.confirmed"),
      description: t("dashboard.upcoming.helper.confirmed"),
      tone: "info",
    };
  }

  if (props.session.status === "completed") {
    return {
      label: props.session.statusLabel ?? t("dashboard.upcoming.status.fallback"),
      description: t("dashboard.upcoming.helper.fallback"),
      tone: "success",
    };
  }

  return {
    label: props.session.statusLabel ?? t("dashboard.upcoming.status.fallback"),
    description: t("dashboard.upcoming.helper.fallback"),
    tone: "neutral",
  };
});

const syncServerClock = (): void => {
  const now = Date.now();

  clientNow.value = now;
  clientNowBaseline.value = now;
  serverNowBaseline.value = parseTimestamp(props.session.serverNow, now);
  hasRequestedCountdownRefresh.value = false;
};

const requestCountdownRefresh = (): void => {
  if (
    !props.session.showCountdown ||
    !props.session.countdownTarget ||
    hasRequestedCountdownRefresh.value
  ) {
    return;
  }

  hasRequestedCountdownRefresh.value = true;
  emit("refresh-session");
};

const openSupportCase = async (): Promise<void> => {
  if (isOpeningSupportCase.value) {
    return;
  }

  isOpeningSupportCase.value = true;

  try {
    await axios.post(
      route("bookings.support-cases.store", { appointment: props.session.id }),
      {
        type: "expert_no_response",
        description: t("dashboard.upcoming.supportDescription"),
      },
    );
    supportActionError.value = null;
    emit("refresh-session");
  } catch {
    supportActionError.value = t("dashboard.upcoming.supportError");
  } finally {
    isOpeningSupportCase.value = false;
  }
};

watch(
  () => [
    props.session.id,
    props.session.serverNow,
    props.session.countdownTarget,
    props.session.showCountdown,
  ],
  () => {
    syncServerClock();
  },
);

watch(
  countdownMs,
  (currentValue, previousValue) => {
    if (
      currentValue === 0 &&
      (previousValue === undefined || previousValue > 0)
    ) {
      requestCountdownRefresh();
    }
  },
  { immediate: true },
);

onMounted(() => {
  ticker = window.setInterval(() => {
    clientNow.value = Date.now();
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
      'flex h-full min-h-72 flex-col',
      props.embedded
        ? ''
        : 'rounded-lg bg-surface-container-lowest p-5 shadow-modern-sm sm:p-6',
    ]">
    <div class="flex flex-1 flex-col gap-5">
      <div
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
          <DashboardStatusBadge
            :label="displayState.label"
            :tone="displayState.tone" />
          <span
            class="text-xs font-semibold uppercase tracking-wider text-primary">
            {{ session.code }}
          </span>
        </div>
      </div>

      <div class="grid flex-1 gap-5 lg:grid-cols-[minmax(0,1fr)_auto]">
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row">
          <div
            class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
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

            <div
              class="mt-4 grid min-w-0 gap-2 text-sm font-medium text-on-surface sm:grid-cols-2">
              <span
                class="inline-flex min-w-0 items-center gap-2"
                :title="scheduleLabel">
                <Calendar class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">
                  {{ scheduleLabel }}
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

        <div class="mt-auto flex flex-col gap-3 lg:min-w-68 lg:items-end lg:self-end">
          <div
            v-if="session.showCountdown && !isMissingMeetingLink"
            class="flex w-full items-center justify-between gap-4 rounded-lg bg-surface-container-low px-4 py-3 lg:w-auto lg:min-w-60">
            <span
              class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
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
            v-else-if="shouldShowDisabledPrimary"
            type="button"
            disabled
            class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-surface-container-low px-5 py-3 text-sm font-semibold text-on-surface-variant lg:w-auto">
            {{ joinAvailableLabel }}
            <Clock class="h-4 w-4" />
          </button>

          <Link
            v-if="shouldShowViewBooking"
            :href="bookingHref"
            :class="[
              'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg px-5 py-3 text-sm font-semibold transition-colors lg:w-auto',
              canJoin || shouldShowDisabledPrimary || isOverdue
                ? 'border border-outline-variant bg-surface-container-lowest text-primary hover:bg-surface-container'
                : 'bg-primary text-on-primary shadow-modern-sm hover:bg-tertiary',
            ]">
            {{ t("dashboard.upcoming.viewBooking") }}
            <Eye class="h-4 w-4" />
          </Link>

          <Link
            v-if="isUrgentH1"
            :href="chatHref"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container lg:w-auto">
            {{ t("dashboard.upcoming.chatExpert") }}
            <MessageCircle class="h-4 w-4" />
          </Link>

          <button
            v-if="canOpenSupportCase"
            type="button"
            :disabled="isOpeningSupportCase"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-wait disabled:bg-surface-container-low disabled:text-on-surface-variant lg:w-auto"
            @click="openSupportCase">
            {{
              isOpeningSupportCase
                ? t("dashboard.upcoming.supportLoading")
                : t("dashboard.upcoming.contactSupport")
            }}
            <Headphones class="h-4 w-4" />
          </button>

          <p
            v-if="supportActionError"
            class="max-w-60 text-sm leading-6 text-error lg:text-right">
            {{ supportActionError }}
          </p>
        </div>
      </div>
    </div>
  </article>
</template>
