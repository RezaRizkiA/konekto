<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import {
  Calendar,
  Grid2X2,
  Search,
  Settings,
  UserCircle,
  Plus,
} from "lucide-vue-next";
import DashboardBookingList from "@/Components/Dashboard/DashboardBookingList.vue";
import DashboardEmptyPanel from "@/Components/Dashboard/DashboardEmptyPanel.vue";
import DashboardSectionHeader from "@/Components/Dashboard/DashboardSectionHeader.vue";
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
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-1">
      <div class="min-w-0">
        <section>
          <h1 class="text-3xl font-semibold tracking-normal text-primary md:text-4xl">
            {{ t("dashboard.hero.greeting", { name: greetingName }) }}
          </h1>
          <p class="mt-2 text-base leading-7 text-on-surface md:text-lg">
            {{ t("dashboard.hero.snapshot") }}
          </p>
        </section>

        <section class="mt-16">
          <p class="mb-4 text-sm font-semibold uppercase tracking-wider text-on-surface">
            {{ t("dashboard.sections.upcomingSession") }}
          </p>
          <DashboardUpcomingSessionCard
            v-if="localUpcomingSession"
            :session="localUpcomingSession" />
          <DashboardEmptyPanel
            v-else
            :title="t('dashboard.empty.upcomingTitle')"
            :message="t('dashboard.empty.upcomingMessage')"
            :icon="Calendar"
            :action="{
              label: t('dashboard.actions.expertSearch'),
              href: route('experts.index'),
              icon: Search,
            }" />
        </section>

        <section id="my-bookings" class="mt-10">
          <DashboardSectionHeader
            :title="t('dashboard.sections.recentBookings')"
            :action-label="t('dashboard.actions.viewAllBookings')"
            :action-href="route('bookings.index')" />

          <div class="mt-4">
            <DashboardBookingList :bookings="props.recentBookings" />
          </div>
        </section>
      </div>
    </div>
  </DashboardShell>
</template>
