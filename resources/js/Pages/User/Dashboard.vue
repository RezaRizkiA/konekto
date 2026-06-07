<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import {
  Calendar,
  Grid2X2,
  LifeBuoy,
  Search,
  Settings,
  UserCircle,
  Plus,
} from "lucide-vue-next";
import DashboardActivityTimeline from "@/Components/Dashboard/DashboardActivityTimeline.vue";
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
const localUpcomingSession = ref<DashboardUpcomingSession | null>(props.upcomingSession);

const user = computed<User | null>(() => page.props.auth.user);

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("user.dashboard"),
    icon: Grid2X2,
    active: route().current("user.dashboard"),
  },
  {
    label: "My Bookings",
    href: route("bookings.index"),
    icon: Calendar,
    active: route().current("bookings.*"),
  },
  {
    label: "Profile",
    href: route("profile.edit"),
    icon: UserCircle,
  },
  {
    label: "Settings",
    href: route("profile.edit"),
    icon: Settings,
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "New Consultation",
  href: route("experts.index"),
  icon: Plus,
}));

const greetingName = computed<string>(() => user.value?.name ?? "User");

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
  <Head title="User Dashboard" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Client Portal"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(300px,3fr)]">
      <div class="min-w-0">
        <section>
          <h1 class="text-3xl font-semibold tracking-normal text-primary md:text-4xl">
            Welcome back, {{ greetingName }}
          </h1>
          <p class="mt-2 text-base leading-7 text-on-surface md:text-lg">
            Here is a snapshot of your consulting sessions and bookings.
          </p>
        </section>

        <section class="mt-16">
          <p class="mb-4 text-sm font-semibold uppercase tracking-wider text-on-surface">
            Upcoming Session
          </p>
          <DashboardUpcomingSessionCard
            v-if="localUpcomingSession"
            :session="localUpcomingSession" />
          <DashboardEmptyPanel
            v-else
            title="There are no upcoming sessions yet"
            message="Start your consulting journey by completing your first session with your chosen expert."
            :icon="Calendar"
            :action="{
              label: 'Expert search',
              href: route('experts.index'),
              icon: Search,
            }" />
        </section>

        <section id="my-bookings" class="mt-10">
          <DashboardSectionHeader
            title="Recent Bookings"
            action-label="View All Bookings"
            :action-href="route('bookings.index')" />

          <div class="mt-4">
            <DashboardBookingList :bookings="props.recentBookings" />
          </div>
        </section>
      </div>

      <!-- <div class="min-w-0 space-y-6">
        <section>
          <p class="mb-5 text-sm font-semibold uppercase tracking-wider text-on-surface">
            Recent Activities
          </p>
          <DashboardActivityTimeline />
        </section>

        <aside class="relative overflow-hidden rounded-lg bg-primary p-6 text-on-primary shadow-modern-sm">
          <div class="relative z-10">
            <div class="mb-8 flex h-10 w-10 items-center justify-center rounded-lg bg-on-primary/10">
              <LifeBuoy class="h-5 w-5" />
            </div>
            <h2 class="text-lg font-black tracking-normal">Butuh Bantuan?</h2>
            <p class="mt-4 text-sm leading-6 text-on-primary/80">
              Hubungi tim support kami jika Anda mengalami kendala pada sesi konsultasi Anda.
            </p>
          </div>
          <LifeBuoy class="pointer-events-none absolute -bottom-5 -right-5 h-24 w-24 text-on-primary/10" />
        </aside>
      </div> -->
    </div>
  </DashboardShell>
</template>
