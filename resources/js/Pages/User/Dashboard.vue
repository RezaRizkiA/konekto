<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import type { Component } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import {
  Activity,
  ArrowRight,
  Bell,
  Calendar,
  CheckCircle2,
  ClipboardCheck,
  CreditCard,
  Grid2X2,
  MessageCircle,
  Search,
  Settings,
  UserCircle,
  Plus,
  Video,
} from "lucide-vue-next";
import DashboardBookingList from "@/Components/Dashboard/DashboardBookingList.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DashboardUpcomingSessionCard from "@/Components/Dashboard/DashboardUpcomingSessionCard.vue";
import type { BookingListItem, PageProps, User } from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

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

interface DashboardActionItem {
  id: string;
  label: string;
  description: string;
  href: string;
  icon: Component;
  external?: boolean;
}

interface DashboardActivityItem {
  id: string;
  title: string;
  description: string;
}

interface DashboardMetricCard {
  id: string;
  label: string;
  value: string;
  helper: string;
  icon: Component;
}

const props = defineProps<{
  upcomingSession: DashboardUpcomingSession | null;
  recentBookings: BookingListItem[];
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const localUpcomingSession = ref<DashboardUpcomingSession | null>(props.upcomingSession);

const user = computed<User | null>(() => page.props.auth.user);

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: t("dashboard.nav.overview"),
    href: route("user.dashboard"),
    icon: Grid2X2,
    active: route().current("user.dashboard"),
  },
  {
    label: t("dashboard.nav.myBookings"),
    href: route("bookings.index"),
    icon: Calendar,
    active: route().current("bookings.*"),
  },
  {
    label: t("dashboard.nav.profile"),
    href: route("profile.edit"),
    icon: UserCircle,
  },
  {
    label: t("dashboard.nav.settings"),
    href: route("profile.edit"),
    icon: Settings,
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: t("dashboard.actions.newConsultation"),
  href: route("experts.index"),
  icon: Plus,
}));

const greetingName = computed<string>(() => user.value?.name ?? t("dashboard.hero.userFallback"));

const upcomingBookingHref = computed<string>(() => (
  localUpcomingSession.value ? route("bookings.show", { appointment: localUpcomingSession.value.id }) : route("bookings.index")
));

const pendingPaymentBookings = computed<BookingListItem[]>(() => (
  props.recentBookings.filter((booking) => booking.canContinuePayment)
));

const paidBookings = computed<BookingListItem[]>(() => (
  props.recentBookings.filter((booking) => booking.paymentStatus === "paid")
));

const activeBookingCount = computed<number>(() => (
  props.recentBookings.filter((booking) => (
    ["pending_payment", "pending_expert", "confirmed", "in_progress"].includes(booking.status ?? "")
  )).length
));

const dashboardActions = computed<DashboardActionItem[]>(() => {
  const actions: DashboardActionItem[] = [];
  const upcomingSession = localUpcomingSession.value;

  if (upcomingSession?.canJoinMeeting && upcomingSession.meetingLink) {
    actions.push({
      id: `join-${upcomingSession.id}`,
      label: t("dashboard.bento.actions.joinSession"),
      description: upcomingSession.sessionTitle,
      href: upcomingSession.meetingLink,
      icon: Video,
      external: true,
    });
  }

  if (upcomingSession && ["urgent_h1", "overdue"].includes(upcomingSession.expertResponseState)) {
    actions.push({
      id: `message-${upcomingSession.id}`,
      label: t("dashboard.bento.actions.messageExpert"),
      description: upcomingSession.expertName,
      href: `${route("bookings.show", { appointment: upcomingSession.id })}#appointment-chat`,
      icon: MessageCircle,
    });
  }

  pendingPaymentBookings.value.slice(0, 2).forEach((booking) => {
    actions.push({
      id: `pay-${booking.id}`,
      label: t("dashboard.bento.actions.continuePayment"),
      description: `${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")} • ${booking.title}`,
      href: booking.checkoutUrl,
      icon: CreditCard,
    });
  });

  props.recentBookings
    .filter((booking) => booking.canJoinMeeting)
    .slice(0, 2)
    .forEach((booking) => {
      if (!booking.meetingLink) {
        return;
      }

      actions.push({
        id: `join-booking-${booking.id}`,
        label: t("dashboard.bento.actions.joinSession"),
        description: `${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")} • ${booking.timeRange}`,
        href: booking.meetingLink,
        icon: Video,
        external: true,
      });
    });

  return actions.slice(0, 3);
});

const metricCards = computed<DashboardMetricCard[]>(() => [
  {
    id: "next-session",
    label: t("dashboard.metrics.nextSession.label"),
    value: localUpcomingSession.value?.dateLabel ?? t("dashboard.metrics.emptyValue"),
    helper: localUpcomingSession.value?.timeRange ?? t("dashboard.metrics.nextSession.empty"),
    icon: Calendar,
  },
  {
    id: "active-bookings",
    label: t("dashboard.metrics.activeBookings.label"),
    value: String(activeBookingCount.value),
    helper: t("dashboard.metrics.activeBookings.helper"),
    icon: Activity,
  },
  {
    id: "pending-payment",
    label: t("dashboard.metrics.pendingPayment.label"),
    value: String(pendingPaymentBookings.value.length),
    helper: t("dashboard.metrics.pendingPayment.helper"),
    icon: CreditCard,
  },
  {
    id: "action-items",
    label: t("dashboard.metrics.actionItems.label"),
    value: String(dashboardActions.value.length),
    helper: t("dashboard.metrics.actionItems.helper"),
    icon: Bell,
  },
]);

const externalDashboardActions = computed<DashboardActionItem[]>(() => (
  dashboardActions.value.filter((action) => action.external)
));

const internalDashboardActions = computed<DashboardActionItem[]>(() => (
  dashboardActions.value.filter((action) => !action.external)
));

const prepItems = computed<string[]>(() => [
  t("dashboard.bento.prep.items.brief"),
  t("dashboard.bento.prep.items.notes"),
  t("dashboard.bento.prep.items.connection"),
]);

const activityItems = computed<DashboardActivityItem[]>(() => (
  props.recentBookings.slice(0, 3).map((booking) => ({
    id: String(booking.id),
    title: booking.statusLabel ?? t("dashboard.bookingList.unknownStatus"),
    description: `${booking.code} • ${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")}`,
  }))
));

const logout = (): void => {
  router.post(route("logout"));
};

const appointmentChannelName = computed<string | null>(() => {
  if (!localUpcomingSession.value) {
    return null;
  }

  return `appointments.${localUpcomingSession.value.id}`;
});

const reloadDashboardSession = (): void => {
  router.reload({
    only: ["upcomingSession", "recentBookings"],
  });
};

const handleAppointmentPayload = (payload: { appointment?: DashboardUpcomingSession }): void => {
  if (!payload.appointment) {
    return;
  }

  if (localUpcomingSession.value?.id === payload.appointment.id) {
    localUpcomingSession.value = payload.appointment;
    return;
  }

  reloadDashboardSession();
};

let subscribedAppointmentChannel: string | null = null;

const subscribeAppointmentChannel = (channelName: string | null): void => {
  const echo = window.Echo;

  if (!echo) {
    return;
  }

  if (subscribedAppointmentChannel) {
    echo.leave(subscribedAppointmentChannel);
    subscribedAppointmentChannel = null;
  }

  if (!channelName) {
    return;
  }

  subscribedAppointmentChannel = channelName;
  echo
    .private(channelName)
    .listen(".appointment.updated", handleAppointmentPayload)
    .listen(".appointment.reminder.triggered", handleAppointmentPayload)
    .listen(".appointment.escalated", handleAppointmentPayload);
};

watch(
  () => props.upcomingSession,
  (session) => {
    localUpcomingSession.value = session;
  },
);

watch(appointmentChannelName, (channelName) => {
  subscribeAppointmentChannel(channelName);
});

onMounted(() => {
  const echo = window.Echo;

  if (!echo || !user.value) {
    return;
  }

  echo
    .private(`user.${user.value.id}`)
    .listen(".appointment.updated", handleAppointmentPayload)
    .listen(".appointment.reminder.triggered", handleAppointmentPayload)
    .listen(".appointment.escalated", handleAppointmentPayload);

  subscribeAppointmentChannel(appointmentChannelName.value);
});

onUnmounted(() => {
  const echo = window.Echo;

  if (!echo) {
    return;
  }

  if (user.value) {
    echo.leave(`user.${user.value.id}`);
  }

  if (subscribedAppointmentChannel) {
    echo.leave(subscribedAppointmentChannel);
  }
});
</script>

<template>
  <Head :title="t('dashboard.pageTitle')" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :portal-label="t('dashboard.portalLabel')"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <section>
      <h1 class="text-3xl font-semibold tracking-normal text-primary md:text-4xl">
        {{ t("dashboard.hero.greeting", { name: greetingName }) }}
      </h1>
      <p class="mt-2 text-base leading-7 text-on-surface md:text-lg">
        {{ t("dashboard.hero.snapshot") }}
      </p>
    </section>

    <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <article
        v-for="metric in metricCards"
        :key="metric.id"
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
        <div class="flex items-center justify-between gap-3">
          <div class="flex min-w-0 items-center gap-2">
            <component
              :is="metric.icon"
              class="h-4 w-4 shrink-0 text-on-surface-variant" />
            <p class="truncate text-sm font-semibold text-on-surface-variant">
              {{ metric.label }}
            </p>
          </div>
        </div>
        <p class="mt-4 truncate text-2xl font-semibold text-on-surface">
          {{ metric.value }}
        </p>
        <p class="mt-1 truncate text-sm text-on-surface-variant">
          {{ metric.helper }}
        </p>
      </article>
    </section>

    <section class="mt-8 grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(22rem,1fr)] xl:items-start">
      <div class="grid min-w-0 gap-8">
        <section class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.sections.upcomingSession") }}
              </p>
              <h2 class="mt-1 text-lg font-semibold text-on-surface">
                {{ t("dashboard.bento.upcoming.heading") }}
              </h2>
            </div>
            <Calendar class="h-4 w-4 shrink-0 text-primary" />
          </div>

          <div class="mt-5">
            <DashboardUpcomingSessionCard
              v-if="localUpcomingSession"
              :session="localUpcomingSession"
              embedded />
            <div
              v-else
              class="rounded-lg bg-surface-container-low p-5">
              <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                  <h3 class="text-base font-semibold text-on-surface">
                    {{ t("dashboard.empty.upcomingTitle") }}
                  </h3>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    {{ t("dashboard.empty.upcomingMessage") }}
                  </p>
                </div>
                <Link
                  :href="route('experts.index')"
                  class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
                  {{ t("dashboard.actions.expertSearch") }}
                  <Search class="h-4 w-4" />
                </Link>
              </div>
            </div>
          </div>
        </section>

        <section id="my-bookings" class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.sections.recentBookings") }}
              </p>
              <h2 class="mt-1 text-lg font-semibold text-on-surface">
                {{ t("dashboard.bento.bookings.heading") }}
              </h2>
            </div>
            <Link
              :href="route('bookings.index')"
              class="inline-flex items-center gap-2 text-sm font-semibold text-primary">
              {{ t("dashboard.actions.viewAllBookings") }}
              <ArrowRight class="h-4 w-4" />
            </Link>
          </div>

          <div class="mt-5">
            <DashboardBookingList :bookings="props.recentBookings" embedded />
          </div>
        </section>
      </div>

      <aside class="grid gap-5">
        <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.bento.actionCenter.title") }}
              </p>
              <h2 class="mt-1 text-lg font-semibold tracking-normal text-on-surface">
                {{ t("dashboard.bento.actionCenter.heading") }}
              </h2>
            </div>
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
              <Bell class="h-4 w-4" />
            </div>
          </div>

          <div class="mt-4 space-y-2">
            <template v-if="dashboardActions.length > 0">
              <a
                v-for="item in externalDashboardActions"
                :key="item.id"
                :href="item.href"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center gap-3 rounded-lg bg-surface-container-low p-3 transition-colors hover:bg-surface-container">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                  <component :is="item.icon" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold text-on-surface">{{ item.label }}</span>
                  <span class="mt-0.5 block truncate text-sm text-on-surface-variant">{{ item.description }}</span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-on-surface-variant" />
              </a>

              <Link
                v-for="item in internalDashboardActions"
                :key="item.id"
                :href="item.href"
                class="flex items-center gap-3 rounded-lg bg-surface-container-low p-3 transition-colors hover:bg-surface-container">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                  <component :is="item.icon" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold text-on-surface">{{ item.label }}</span>
                  <span class="mt-0.5 block truncate text-sm text-on-surface-variant">{{ item.description }}</span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-on-surface-variant" />
              </Link>
            </template>

            <p
              v-else
              class="rounded-lg bg-surface-container-low p-3 text-sm leading-6 text-on-surface-variant">
              {{ t("dashboard.bento.actionCenter.empty") }}
            </p>
          </div>
        </section>

        <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
              <ClipboardCheck class="h-4 w-4" />
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.bento.prep.title") }}
              </p>
              <h2 class="text-lg font-semibold text-on-surface">{{ t("dashboard.bento.prep.heading") }}</h2>
            </div>
          </div>

          <ul class="mt-4 space-y-2 text-sm text-on-surface">
            <li
              v-for="item in prepItems"
              :key="item"
              class="flex items-start gap-3">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-success" />
              <span>{{ item }}</span>
            </li>
          </ul>

          <Link
            :href="upcomingBookingHref"
            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary">
            {{ t("dashboard.bento.prep.action") }}
            <ArrowRight class="h-4 w-4" />
          </Link>
        </section>
        <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.bento.payments.title") }}
              </p>
              <h2 class="mt-1 text-lg font-semibold tracking-normal text-on-surface">
                {{ t("dashboard.bento.payments.heading") }}
              </h2>
            </div>
            <CreditCard class="h-4 w-4 shrink-0 text-primary" />
          </div>

          <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-lg bg-surface-container-low p-3">
              <p class="text-2xl font-semibold text-on-surface">{{ pendingPaymentBookings.length }}</p>
              <p class="mt-1 text-sm text-on-surface-variant">{{ t("dashboard.bento.payments.pending") }}</p>
            </div>
            <div class="rounded-lg bg-surface-container-low p-3">
              <p class="text-2xl font-semibold text-on-surface">{{ paidBookings.length }}</p>
              <p class="mt-1 text-sm text-on-surface-variant">{{ t("dashboard.bento.payments.paid") }}</p>
            </div>
          </div>

          <Link
            :href="route('bookings.index')"
            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary">
            {{ t("dashboard.bento.payments.action") }}
            <ArrowRight class="h-4 w-4" />
          </Link>
        </section>

        <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                {{ t("dashboard.bento.updates.title") }}
              </p>
              <h2 class="mt-1 text-lg font-semibold tracking-normal text-on-surface">
                {{ t("dashboard.bento.updates.heading") }}
              </h2>
            </div>
            <MessageCircle class="h-4 w-4 shrink-0 text-primary" />
          </div>

          <div class="mt-4 space-y-3">
            <div
              v-for="item in activityItems"
              :key="item.id"
              class="flex gap-3">
              <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary"></span>
              <span class="min-w-0">
                <span class="block text-sm font-semibold text-on-surface">{{ item.title }}</span>
                <span class="mt-0.5 block truncate text-sm text-on-surface-variant">{{ item.description }}</span>
              </span>
            </div>

            <p
              v-if="activityItems.length === 0"
              class="rounded-lg bg-surface-container-low p-4 text-sm leading-6 text-on-surface-variant">
              {{ t("dashboard.bento.updates.empty") }}
            </p>
          </div>
        </section>
      </aside>
    </section>
  </DashboardShell>
</template>
