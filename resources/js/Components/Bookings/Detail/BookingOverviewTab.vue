<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import {
  CalendarCheck,
  CheckCircle2,
  Circle,
  ClipboardList,
  Clock,
  CreditCard,
  Headphones,
  UserCircle,
  Video,
} from "lucide-vue-next";
import type { BookingShow } from "@/types";

type OverviewTone = "danger" | "warning" | "success" | "neutral";
type OverviewActionVariant = "primary" | "secondary" | "danger";
type OverviewLifecycleState = "complete" | "active" | "pending" | "blocked";
type OverviewActionEvent =
  | "contact-support"
  | "approve-booking"
  | "reject-booking"
  | "complete-session";
type BookingSupportCase = NonNullable<BookingShow["supportCase"]>;

interface OverviewAction {
  id: string;
  label: string;
  href?: string;
  tab?: string;
  external?: boolean;
  event?: OverviewActionEvent;
  variant?: OverviewActionVariant;
}

interface OverviewLifecycleStep {
  id: string;
  label: string;
  state: OverviewLifecycleState;
  tone?: OverviewTone;
}

const props = defineProps<{
  booking: BookingShow;
  actionRequiredTitle: string;
  actionRequiredMessage: string;
  milestoneTone: OverviewTone;
  primaryAction: OverviewAction;
  supportAction: OverviewAction | null;
  lifecycleSteps: OverviewLifecycleStep[];
  isSubmittingWorkflow: boolean;
  workflowSuccess?: string | null;
  workflowError?: string | null;
}>();

const emit = defineEmits<{
  action: [event: OverviewActionEvent];
  "open-tab": [tab: string];
}>();
const { t } = useI18n();

const formatDateTime = (value: string | null): string | null => {
  if (!value) {
    return null;
  }

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
};

const humanizeToken = (value: string): string =>
  value
    .replace(/[_-]/g, " ")
    .replace(/\s+/g, " ")
    .trim()
    .replace(/\b\w/g, (letter) => letter.toUpperCase());

const supportCaseStatusLabel = (status: string | null): string => {
  switch (status) {
    case "closed":
      return t("bookingDetails.activity.supportCaseStatuses.closed");
    case "in_review":
      return t("bookingDetails.activity.supportCaseStatuses.inReview");
    case "open":
      return t("bookingDetails.activity.supportCaseStatuses.open");
    case "pending":
      return t("bookingDetails.activity.supportCaseStatuses.pending");
    case "resolved":
      return t("bookingDetails.activity.supportCaseStatuses.resolved");
    default:
      return status
        ? humanizeToken(status)
        : t("bookingDetails.activity.supportCaseStatuses.unknown");
  }
};

const supportCaseActivityDescription = (
  supportCase: BookingSupportCase,
): string => {
  const subject = supportCase.subject?.trim();
  const statusLabel = supportCase.statusLabel ?? supportCaseStatusLabel(supportCase.status);
  const statusMeta = supportCase.createdAtLabel
    ? `${statusLabel} • ${supportCase.createdAtLabel}`
    : statusLabel;

  return subject ? `${subject} • ${statusMeta}` : statusMeta;
};

const milestoneClasses: Record<OverviewTone, string> = {
  danger: "border-error/25 bg-error-container/60 text-on-error-container",
  warning: "border-warning/25 bg-warning/10 text-on-surface",
  success: "border-success/25 bg-success/10 text-on-surface",
  neutral: "border-outline-variant bg-surface-container-lowest text-on-surface",
};

const actionClasses: Record<OverviewActionVariant, string> = {
  primary: "bg-primary text-on-primary hover:bg-tertiary",
  secondary:
    "border border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low",
  danger:
    "bg-error-container text-on-error-container hover:bg-error-container/80",
};

const accentTextClasses: Record<OverviewTone, string> = {
  danger: "text-error",
  warning: "text-warning",
  success: "text-success",
  neutral: "text-primary",
};

const lifecycleDotClasses: Record<OverviewLifecycleState, string> = {
  complete: "border-primary bg-primary text-on-primary",
  active:
    "border-primary bg-surface-container-lowest text-primary shadow-modern-sm",
  pending:
    "border-outline-variant bg-surface-container text-on-surface-variant",
  blocked: "border-error bg-error-container text-error",
};

const lifecycleLabelClasses: Record<OverviewLifecycleState, string> = {
  complete: "text-on-surface",
  active: "text-primary",
  pending: "text-on-surface-variant",
  blocked: "text-error",
};

const handleActionClick = (action: OverviewAction): void => {
  if (action.event) {
    emit("action", action.event);
    return;
  }

  if (action.tab) {
    emit("open-tab", action.tab);
  }
};

const counterparty = computed<{
  label: string;
  name: string;
  avatar: string | null;
  description: string;
  meta: string;
  tone: OverviewTone;
}>(() => {
  if (props.booking.viewerRole === "expert") {
    return {
      label: "User",
      name: props.booking.user.name ?? "User",
      avatar: props.booking.user.avatar,
      description: "Client yang mengikuti sesi konsultasi ini.",
      meta: props.booking.packageName,
      tone: "neutral",
    };
  }

  return {
    label: t("bookingDetails.overview.expert"),
    name: props.booking.expert.name ?? t("bookingDetails.expert.defaultProfession"),
    avatar: props.booking.expert.avatar,
    description: expertDescription.value,
    meta: expertMeta.value,
    tone: expertTone.value,
  };
});

const paymentTone = computed<OverviewTone>(() => {
  const status = props.booking.transaction?.paymentStatus;

  if (status === "paid") {
    return "success";
  }

  if (status === "pending" || props.booking.canContinuePayment) {
    return "warning";
  }

  if (["failed", "cancelled", "expired"].includes(status ?? "")) {
    return "danger";
  }

  return "neutral";
});

const paymentTitle = computed<string>(
  () =>
    props.booking.transaction?.paymentStatusLabel ??
    (props.booking.canContinuePayment
      ? t("bookingDetails.payment.pending")
      : t("bookingDetails.payment.noTransaction")),
);

const paymentDescription = computed<string>(() => {
  if (props.booking.transaction?.paymentStatus === "paid") {
    return t("bookingDetails.payment.paidDescription", {
      amount: props.booking.formattedTotalPayment,
      method:
        props.booking.transaction.paymentMethodLabel ??
        props.booking.transaction.paymentGateway ??
        t("bookingDetails.payment.gatewayFallback"),
    });
  }

  const expiresAt = formatDateTime(props.booking.paymentExpiresAt);

  if (
    props.booking.transaction?.paymentStatus === "failed" &&
    props.booking.canContinuePayment &&
    expiresAt
  ) {
    return t("bookingDetails.payment.failedRetryDescription", {
      amount: props.booking.formattedTotalPayment,
      expiresAt,
    });
  }

  if (props.booking.canContinuePayment && expiresAt) {
    return t("bookingDetails.payment.pendingDescription", {
      amount: props.booking.formattedTotalPayment,
      expiresAt,
    });
  }

  return t("bookingDetails.payment.totalDescription", {
    amount: props.booking.formattedTotalPayment,
  });
});

const paymentMeta = computed<string>(
  () =>
    props.booking.transaction?.paymentMethodLabel ??
    props.booking.transaction?.paymentGateway ??
    (props.booking.canContinuePayment
      ? t("bookingDetails.payment.waitingMethod")
      : t("bookingDetails.payment.methodUnset")),
);

const expertTone = computed<OverviewTone>(() => {
  if (
    props.booking.expertResponseState === "overdue" ||
    props.booking.requiresSupportReview
  ) {
    return "danger";
  }

  if (
    ["urgent_h1", "warning_h24", "waiting"].includes(
      props.booking.expertResponseState,
    )
  ) {
    return "warning";
  }

  if (
    ["confirmed", "in_progress", "completed"].includes(
      props.booking.status ?? "",
    )
  ) {
    return "success";
  }

  return "neutral";
});

const expertTitle = computed<string>(() => {
  if (props.booking.requiresSupportReview) {
    return t("bookingDetails.expert.needsReview");
  }

  return (
    props.booking.statusLabel ?? t("bookingDetails.expert.statusUnavailable")
  );
});

const expertDescription = computed<string>(() => {
  if (props.booking.expertResponseState === "overdue") {
    return t("bookingDetails.expert.overdue");
  }

  if (props.booking.expertResponseState === "urgent_h1") {
    return t("bookingDetails.expert.urgent");
  }

  if (props.booking.expertResponseState === "warning_h24") {
    return t("bookingDetails.expert.warning");
  }

  if (props.booking.expertResponseState === "waiting") {
    return t("bookingDetails.expert.waiting");
  }

  return props.booking.expert.name
    ? t("bookingDetails.expert.withExpert", { name: props.booking.expert.name })
    : t("bookingDetails.expert.fallback");
});

const expertMeta = computed<string>(
  () =>
    props.booking.expert.profession ??
    t("bookingDetails.expert.defaultProfession"),
);

const sessionTone = computed<OverviewTone>(() => {
  if (props.booking.canJoinMeeting) {
    return "success";
  }

  if (props.booking.meetingLink || props.booking.showCountdown) {
    return "warning";
  }

  return "neutral";
});

const sessionTitle = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return t("bookingDetails.session.meetingReady");
  }

  if (props.booking.meetingLink) {
    return t("bookingDetails.session.meetingPrepared");
  }

  return t("bookingDetails.session.meetingUnavailable");
});

const sessionDescription = computed<string>(() => {
  return `${props.booking.formattedDate ?? props.booking.appointmentDate ?? t("bookingDetails.session.dateUnavailable")} • ${props.booking.timeStr}`;
});

const sessionDetails = computed<Array<{ label: string; value: string; accent?: boolean }>>(
  () => [
    {
      label: t("bookingDetails.session.dateTimeLabel"),
      value: sessionDescription.value,
    },
    {
      label: t("bookingDetails.session.durationLabel"),
      value: props.booking.durationLabel,
    },
    {
      label: t("bookingDetails.session.timezoneLabel"),
      value: t("bookingDetails.session.timezone"),
      accent: true,
    },
  ],
);

const sessionDateTime = computed<string>(() => sessionDetails.value[0]?.value ?? sessionDescription.value);

const sessionSupportingDetails = computed<Array<{ label: string; value: string; accent?: boolean }>>(
  () => sessionDetails.value.slice(1),
);

const meetingTone = computed<OverviewTone>(() => sessionTone.value);

const meetingTitle = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return t("bookingDetails.meeting.readyTitle");
  }

  if (props.booking.meetingLink) {
    return t("bookingDetails.meeting.linkAvailable");
  }

  return t("bookingDetails.meeting.waitingLink");
});

const meetingDescription = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return t("bookingDetails.meeting.readyDescription", {
      platform:
        props.booking.meetingPlatformLabel ??
        t("bookingDetails.meeting.fallback"),
    });
  }

  if (props.booking.meetingLink) {
    return t("bookingDetails.meeting.joinAvailable", {
      time:
        formatDateTime(props.booking.joinAvailableAt) ??
        t("bookingDetails.meeting.joinFallback"),
    });
  }

  return t("bookingDetails.meeting.pendingDescription");
});

const meetingMeta = computed<string>(
  () =>
    props.booking.meetingPlatformLabel ??
    t("bookingDetails.meeting.secureVideo"),
);

const preparationTone = computed<OverviewTone>(() =>
  props.booking.preparationProgress.completed >=
  props.booking.preparationProgress.total
    ? "success"
    : "warning",
);
const usesClientNeedsCopy = computed<boolean>(() => props.booking.viewerRole !== "user");
const shouldShowPreparationSummary = computed<boolean>(() => props.booking.viewerRole !== "expert");
const preparationEyebrow = computed<string>(() => (
  usesClientNeedsCopy.value
    ? t("bookingDetails.overview.clientNeeds")
    : t("bookingDetails.overview.preparation")
));
const openPreparationLabel = computed<string>(() => (
  usesClientNeedsCopy.value
    ? t("bookingDetails.actions.openClientNeeds")
    : t("bookingDetails.actions.openPreparation")
));

const preparationTitle = computed<string>(() =>
  t("bookingDetails.preparation.progress", {
    completed: props.booking.preparationProgress.completed,
    total: props.booking.preparationProgress.total,
  }),
);

const preparationDescription = computed<string>(() =>
  props.booking.preparationProgress.completed >=
  props.booking.preparationProgress.total
    ? usesClientNeedsCopy.value
      ? t("bookingDetails.preparation.clientNeedsComplete")
      : t("bookingDetails.preparation.complete")
    : usesClientNeedsCopy.value
      ? t("bookingDetails.preparation.clientNeedsIncomplete")
      : t("bookingDetails.preparation.incomplete"),
);

const latestActivityItems = computed<
  Array<{ id: string; title: string; description: string; tone: OverviewTone }>
>(() => {
  const items: Array<{
    id: string;
    title: string;
    description: string;
    tone: OverviewTone;
  }> = [];

  if (props.booking.supportCase) {
    items.push({
      id: "support-case",
      title: t("bookingDetails.activity.supportCase"),
      description: supportCaseActivityDescription(props.booking.supportCase),
      tone: "warning",
    });
  }

  const latestRefund = props.booking.refundRequests[0];
  if (latestRefund) {
    items.push({
      id: `refund-${latestRefund.id}`,
      title: t("bookingDetails.activity.refundRequest"),
      description: `${latestRefund.statusLabel}${latestRefund.createdAtLabel ? ` • ${latestRefund.createdAtLabel}` : ""}`,
      tone: "warning",
    });
  }

  const latestReschedule = props.booking.rescheduleRequests[0];
  if (latestReschedule) {
    items.push({
      id: `reschedule-${latestReschedule.id}`,
      title: t("bookingDetails.activity.rescheduleRequest"),
      description: `${latestReschedule.statusLabel}${latestReschedule.createdAtLabel ? ` • ${latestReschedule.createdAtLabel}` : ""}`,
      tone: "warning",
    });
  }

  if (props.booking.transaction?.paymentStatusLabel) {
    items.push({
      id: "payment",
      title: t("bookingDetails.activity.paymentStatus"),
      description: props.booking.transaction.paymentStatusLabel,
      tone: paymentTone.value,
    });
  }

  items.push({
    id: "booking-status",
    title: t("bookingDetails.activity.bookingStatus"),
    description: props.booking.requiresSupportReview
      ? t("bookingDetails.expert.needsReview")
      : (props.booking.statusLabel ?? t("bookingDetails.activity.unavailable")),
    tone: expertTone.value,
  });

  return items.slice(0, 3);
});
</script>

<template>
  <div class="space-y-6">
    <section
      :class="[
        'flex min-h-56 rounded-lg border p-6 shadow-modern-sm md:p-7',
        milestoneClasses[props.milestoneTone],
      ]">
      <div
        class="grid w-full gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(15rem,auto)] lg:items-center">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-widest text-current/70">
            {{ t("bookingDetails.overview.currentState") }}
          </p>
          <h2
            class="mt-2 max-w-3xl text-2xl font-semibold tracking-normal md:text-3xl">
            {{ props.actionRequiredTitle }}
          </h2>
          <p
            class="mt-3 max-w-3xl text-sm leading-6 text-current/75 md:text-base md:leading-7">
            {{ props.actionRequiredMessage }}
          </p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
          <a
            v-if="props.primaryAction.external && props.primaryAction.href"
            :href="props.primaryAction.href"
            target="_blank"
            rel="noopener noreferrer"
            :class="[
              'inline-flex min-h-14 items-center justify-center rounded-lg px-6 py-3 text-base font-semibold shadow-modern-sm transition-colors',
              actionClasses[props.primaryAction.variant ?? 'primary'],
            ]">
            {{ props.primaryAction.label }}
          </a>
          <Link
            v-else-if="props.primaryAction.href"
            :href="props.primaryAction.href"
            :class="[
              'inline-flex min-h-14 items-center justify-center rounded-lg px-6 py-3 text-base font-semibold shadow-modern-sm transition-colors',
              actionClasses[props.primaryAction.variant ?? 'primary'],
            ]">
            {{ props.primaryAction.label }}
          </Link>
          <button
            v-else
            type="button"
            :disabled="props.isSubmittingWorkflow"
            :class="[
              'inline-flex min-h-14 items-center justify-center rounded-lg px-6 py-3 text-base font-semibold shadow-modern-sm transition-colors disabled:cursor-not-allowed disabled:opacity-60',
              actionClasses[props.primaryAction.variant ?? 'primary'],
            ]"
            @click="handleActionClick(props.primaryAction)">
            {{
              props.isSubmittingWorkflow &&
              props.primaryAction.event === "contact-support"
                ? t("bookingDetails.actions.processing")
                : props.primaryAction.label
            }}
          </button>
          <button
            v-if="props.supportAction"
            type="button"
            :disabled="props.isSubmittingWorkflow"
            :class="[
              'inline-flex min-h-14 items-center justify-center rounded-lg px-5 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60',
              actionClasses[props.supportAction.variant ?? 'secondary'],
            ]"
            @click="handleActionClick(props.supportAction)">
            {{
              props.isSubmittingWorkflow &&
              props.supportAction.event === "contact-support"
                ? t("bookingDetails.actions.processing")
                : props.supportAction.label
            }}
          </button>
        </div>
      </div>
    </section>

    <p
      v-if="props.workflowSuccess || props.workflowError"
      class="rounded-lg px-4 py-3 text-sm font-medium"
      :class="props.workflowSuccess ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
      {{ props.workflowSuccess ?? props.workflowError }}
    </p>

    <section
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
      <p
        class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
        {{ t("bookingDetails.overview.lifecycle") }}
      </p>

      <div class="mt-6 overflow-x-auto pb-1">
        <div class="grid min-w-2xl grid-cols-5 items-start">
          <div
            v-for="(step, index) in props.lifecycleSteps"
            :key="step.id"
            class="relative grid justify-items-center gap-3 px-2">
            <div
              v-if="index > 0"
              :class="[
                'absolute left-0 top-4 h-0.5 w-1/2 -translate-x-1/2 rounded-full',
                ['complete', 'active'].includes(step.state)
                  ? 'bg-primary'
                  : 'bg-outline-variant',
              ]"></div>
            <div
              v-if="index < props.lifecycleSteps.length - 1"
              :class="[
                'absolute right-0 top-4 h-0.5 w-1/2 translate-x-1/2 rounded-full',
                step.state === 'complete' ? 'bg-primary' : 'bg-outline-variant',
              ]"></div>

            <span
              :class="[
                'relative z-10 flex h-9 w-9 items-center justify-center rounded-full border-2',
                lifecycleDotClasses[step.state],
              ]">
              <CheckCircle2 v-if="step.state === 'complete'" class="h-4 w-4" />
              <Headphones
                v-else-if="step.state === 'blocked'"
                class="h-4 w-4" />
              <Circle v-else class="h-3 w-3 fill-current" />
            </span>

            <span
              :class="[
                'max-w-24 text-center text-sm font-semibold',
                lifecycleLabelClasses[step.state],
              ]">
              {{ step.label }}
            </span>
          </div>
        </div>
      </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
      <div>
        <div class="grid gap-4 md:grid-cols-2">
          <article
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex h-full flex-col">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                  <CalendarCheck
                    :class="['h-5 w-5', accentTextClasses[sessionTone]]" />
                </span>
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  {{ t("bookingDetails.overview.schedule") }}
                </p>
              </div>

              <div class="mt-5">
                <p class="text-xs font-semibold text-on-surface-variant">
                  {{ t("bookingDetails.session.dateTimeLabel") }}
                </p>
                <p class="mt-1 text-lg font-semibold leading-7 text-on-surface">
                  {{ sessionDateTime }}
                </p>
              </div>

              <dl class="mt-5 grid grid-cols-2 gap-3">
                <div
                  v-for="detail in sessionSupportingDetails"
                  :key="detail.label"
                  class="rounded-lg bg-surface-container-low px-3 py-2">
                  <dt class="text-xs font-semibold text-on-surface-variant">
                    {{ detail.label }}
                  </dt>
                  <dd
                    :class="[
                      'mt-1 truncate text-sm font-semibold',
                      detail.accent ? accentTextClasses[sessionTone] : 'text-on-surface',
                    ]">
                    {{ detail.value }}
                  </dd>
                </div>
              </dl>
            </div>
          </article>

          <article
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex h-full flex-col">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                  <Video
                    :class="['h-5 w-5', accentTextClasses[meetingTone]]" />
                </span>
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  {{ t("bookingDetails.overview.meeting") }}
                </p>
              </div>

              <div class="mt-5">
                <h4 class="text-lg font-semibold leading-7 text-on-surface">{{ meetingTitle }}</h4>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant">
                  {{ meetingDescription }}
                </p>
              </div>

              <p
                :class="[
                  'mt-auto pt-4 truncate text-xs font-semibold',
                  accentTextClasses[meetingTone],
                ]">
                {{ meetingMeta }}
              </p>
            </div>
          </article>

          <article
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex h-full flex-col">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                  <CreditCard
                    :class="['h-5 w-5', accentTextClasses[paymentTone]]" />
                </span>
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  {{ t("bookingDetails.overview.payment") }}
                </p>
              </div>

              <div class="mt-5">
                <h4 class="text-lg font-semibold leading-7 text-on-surface">{{ paymentTitle }}</h4>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant">
                  {{ paymentDescription }}
                </p>
              </div>

              <p
                :class="[
                  'mt-auto pt-4 truncate text-xs font-semibold',
                  accentTextClasses[paymentTone],
                ]">
                {{ paymentMeta }}
              </p>
            </div>
          </article>

          <!-- Scope of Work (from package snapshot) -->
          <article
            v-if="props.booking.package && ((props.booking.package.revisionsCount ?? 0) > 0 || (props.booking.package.deliverables && props.booking.package.deliverables.length > 0) || (props.booking.package.followUpDays ?? 0) > 0)"
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex h-full flex-col">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                  <ClipboardList class="h-5 w-5" />
                </span>
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  Cakupan Kerja
                </p>
              </div>

              <div class="mt-5 space-y-3">
                <div class="flex flex-wrap gap-2">
                  <span
                    v-if="(props.booking.package.revisionsCount ?? 0) > 0"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-500/10 px-2.5 py-1 text-xs font-medium text-blue-700 dark:text-blue-400 border border-blue-500/20">
                    {{ props.booking.package.revisionsCount }}x Revisi
                  </span>
                  <span
                    v-if="(props.booking.package.followUpDays ?? 0) > 0"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-400 border border-emerald-500/20">
                    {{ props.booking.package.followUpDays }} Hari Follow-up
                  </span>
                </div>

                <ul v-if="props.booking.package.deliverables && props.booking.package.deliverables.length > 0" class="space-y-2">
                  <li
                    v-for="(item, idx) in props.booking.package.deliverables"
                    :key="idx"
                    class="flex items-start gap-2 text-sm text-on-surface">
                    <ClipboardList class="h-4 w-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                    <span>{{ item }}</span>
                  </li>
                </ul>
              </div>

              <p class="mt-auto pt-4 truncate text-xs font-semibold text-primary">
                {{ props.booking.packageName }}
              </p>
            </div>
          </article>

          <article
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex h-full flex-col">
              <div class="flex items-center gap-3">
                <div
                  class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container-low text-primary">
                  <img
                    v-if="counterparty.avatar"
                    :src="counterparty.avatar"
                    :alt="counterparty.name"
                    class="h-full w-full object-cover" />
                  <UserCircle
                    v-else
                    class="h-5 w-5" />
                </div>
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                  {{ counterparty.label }}
                </p>
              </div>

              <div class="mt-5">
                <h4 class="truncate text-lg font-semibold leading-7 text-on-surface">
                  {{ counterparty.name }}
                </h4>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant">
                  {{ counterparty.description }}
                </p>
              </div>

              <p
                :class="[
                  'mt-auto pt-4 truncate text-xs font-semibold',
                  accentTextClasses[counterparty.tone],
                ]">
                {{ counterparty.meta }}
              </p>
            </div>
          </article>

          <article
            v-if="shouldShowPreparationSummary"
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm md:col-span-2">
            <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
              <div class="flex min-w-0 items-start gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                  <Clock
                    :class="['h-5 w-5', accentTextClasses[preparationTone]]" />
                </span>
                <div class="min-w-0">
                  <p
                    class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
                    {{ preparationEyebrow }}
                  </p>
                  <h4 class="mt-2 text-lg font-semibold leading-7 text-on-surface">{{ preparationTitle }}</h4>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    {{ preparationDescription }}
                  </p>
                </div>
              </div>

              <button
                type="button"
                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low"
                @click="emit('open-tab', 'preparation')">
                {{ openPreparationLabel }}
              </button>
            </div>
          </article>
        </div>
      </div>

      <div
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
        <div class="flex items-center justify-between gap-4">
          <div>
            <p
              class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
              {{ t("bookingDetails.overview.latestActivity") }}
            </p>
            <h3 class="mt-1 text-lg font-semibold text-on-surface">
              {{ t("bookingDetails.overview.latestSnapshot") }}
            </h3>
          </div>
          <button
            type="button"
            class="inline-flex text-sm font-semibold text-primary"
            @click="emit('open-tab', 'activity')">
            {{ t("bookingDetails.actions.viewAll") }}
          </button>
        </div>

        <div class="mt-4 space-y-3">
          <div
            v-for="item in latestActivityItems"
            :key="item.id"
            class="flex gap-3">
            <span
              :class="[
                'mt-1 h-2.5 w-2.5 shrink-0 rounded-full',
                item.tone === 'danger'
                  ? 'bg-error'
                  : item.tone === 'warning'
                    ? 'bg-warning'
                    : item.tone === 'success'
                      ? 'bg-success'
                      : 'bg-outline',
              ]"></span>
            <span class="min-w-0">
              <span class="block text-sm font-semibold text-on-surface">{{
                item.title
              }}</span>
              <span
                class="mt-0.5 block truncate text-sm text-on-surface-variant"
                >{{ item.description }}</span
              >
            </span>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
