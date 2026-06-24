<script setup lang="ts">
import { computed, onMounted, onUnmounted } from "vue";
import type { Component } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import {
  ArrowRight,
  Banknote,
  CalendarCheck,
  CheckCircle2,
  ClipboardList,
  Grid2X2,
  Link as LinkIcon,
  MessageCircle,
  RefreshCw,
  Star,
  UserCircle,
  Video,
  WalletCards,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DashboardStats from "@/Components/Experts/DashboardStats.vue";
import RecentAppointments from "@/Components/Experts/RecentAppointments.vue";
import UpcomingAppointments from "@/Components/Experts/UpcomingAppointments.vue";
import WelcomeHeader from "@/Components/Experts/WelcomeHeader.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import type { PageProps, User } from "@/types";
import type {
  ExpertDashboardEarningsSummary,
  ExpertDashboardRecentAppointment,
  ExpertDashboardRescheduleRequest,
  ExpertDashboardStats,
  ExpertDashboardSummary,
  ExpertDashboardUpcomingAppointment,
} from "@/types/expert-dashboard";

interface ExpertActionItem {
  id: string;
  label: string;
  description: string;
  value: string;
  href: string;
  icon: Component;
  external?: boolean;
  tone: "warning" | "success" | "primary";
}

const props = defineProps<{
  expert: ExpertDashboardSummary;
  stats: ExpertDashboardStats;
  recentAppointments: ExpertDashboardRecentAppointment[];
  upcomingAppointments: ExpertDashboardUpcomingAppointment[];
  rescheduleRequests: ExpertDashboardRescheduleRequest[];
  earningsSummary: ExpertDashboardEarningsSummary;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const dashboardReloadProps = [
  "stats",
  "recentAppointments",
  "upcomingAppointments",
  "rescheduleRequests",
  "earningsSummary",
] as const;

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("expert.dashboard"),
    icon: Grid2X2,
    active: route().current("expert.dashboard"),
  },
  {
    label: "Daftar Konsultasi",
    href: route("expert.appointments.index"),
    icon: ClipboardList,
    active: route().current("expert.appointments.*"),
  },
  {
    label: "Availability",
    href: route("expert.availability.index"),
    icon: CalendarCheck,
    active: route().current("expert.availability.*"),
  },
  {
    label: "Reviews",
    href: route("expert.reviews.index"),
    icon: Star,
    active: route().current("expert.reviews.*"),
  },
  {
    label: "Payouts",
    href: route("expert.payouts.index"),
    icon: Banknote,
    active: route().current("expert.payouts.*"),
  },
  {
    label: "Rekening Bank",
    href: route("expert.bank-accounts.index"),
    icon: WalletCards,
    active: route().current("expert.bank-accounts.*"),
  },
  {
    label: "Profil Expert",
    href: route("expert.profile.edit"),
    icon: UserCircle,
    active: route().current("expert.profile.*"),
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "Atur Jadwal",
  href: route("expert.availability.index"),
  icon: CalendarCheck,
}));

const firstJoinableAppointment =
  computed<ExpertDashboardUpcomingAppointment | null>(
    () =>
      props.upcomingAppointments.find(
        appointment => appointment.can_join_meeting,
      ) ?? null,
  );

const firstMissingMeetingLinkAppointment =
  computed<ExpertDashboardUpcomingAppointment | null>(
    () =>
      props.upcomingAppointments.find(
        appointment =>
          appointment.can_manage_meeting_link && !appointment.meeting_link,
      ) ?? null,
  );

const firstCompletableAppointment =
  computed<ExpertDashboardUpcomingAppointment | null>(
    () =>
      props.upcomingAppointments.find(
        appointment => appointment.can_complete,
      ) ?? null,
  );

const firstChatUrl = computed<string>(
  () => {
    const detailUrl =
      props.recentAppointments[0]?.detail_url ??
      props.upcomingAppointments[0]?.detail_url;

    if (!detailUrl) {
      return route("expert.dashboard");
    }

    return `${detailUrl}${detailUrl.includes("?") ? "&" : "?"}tab=session-room`;
  },
);

const priorityActions = computed<ExpertActionItem[]>(() => {
  const actions: ExpertActionItem[] = [
    {
      id: "pending",
      label: "Request booking",
      description:
        props.stats.pending_requests > 0
          ? "Konfirmasi request masuk agar jadwal user segera pasti."
          : "Tidak ada request booking yang menunggu respons.",
      value: `${props.stats.pending_requests} pending`,
      href: route("expert.appointments.index", { status: "pending_expert" }),
      icon: ClipboardList,
      tone: props.stats.pending_requests > 0 ? "warning" : "success",
    },
    {
      id: "reschedule",
      label: "Reschedule",
      description:
        props.rescheduleRequests.length > 0
          ? "Ada perubahan jadwal yang menunggu keputusan Anda."
          : "Belum ada request reschedule dari user.",
      value: `${props.rescheduleRequests.length} request`,
      href:
        props.rescheduleRequests[0]?.detail_url ??
        route("expert.appointments.index"),
      icon: RefreshCw,
      tone: props.rescheduleRequests.length > 0 ? "warning" : "success",
    },
  ];

  if (firstCompletableAppointment.value) {
    actions.push({
      id: "complete",
      label: "Selesaikan sesi",
      description: `${firstCompletableAppointment.value.user_name} - ${firstCompletableAppointment.value.start_time}`,
      value: "Post-session",
      href: `${route("expert.dashboard")}#upcoming-appointments`,
      icon: CheckCircle2,
      tone: "warning",
    });
  } else if (firstMissingMeetingLinkAppointment.value) {
    actions.push({
      id: "meeting-link",
      label: "Siapkan link meeting",
      description: `${firstMissingMeetingLinkAppointment.value.user_name} belum punya link meeting.`,
      value: "Perlu disiapkan",
      href: `${route("expert.dashboard")}#upcoming-appointments`,
      icon: LinkIcon,
      tone: "warning",
    });
  } else if (firstJoinableAppointment.value?.meeting_link) {
    actions.push({
      id: "join",
      label: "Join sesi",
      description: `${firstJoinableAppointment.value.user_name} - ${firstJoinableAppointment.value.start_time}`,
      value: "Meeting aktif",
      href: firstJoinableAppointment.value.meeting_link,
      icon: Video,
      external: true,
      tone: "primary",
    });
  } else {
    actions.push({
      id: "today",
      label: "Jadwal hari ini",
      description: "Lihat sesi yang perlu disiapkan hari ini.",
      value: `${props.stats.today_appointments} sesi`,
      href: `${route("expert.dashboard")}#upcoming-appointments`,
      icon: CalendarCheck,
      tone: "primary",
    });
  }

  actions.push({
    id: "messages",
    label: "Pantau komunikasi",
    description: "Buka chat appointment terbaru untuk follow-up user.",
    value: "Chat appointment",
    href: firstChatUrl.value,
    icon: MessageCircle,
    tone: "primary",
  });

  return actions;
});

const internalPriorityActions = computed<ExpertActionItem[]>(() =>
  priorityActions.value.filter(action => !action.external),
);

const externalPriorityActions = computed<ExpertActionItem[]>(() =>
  priorityActions.value.filter(action => action.external),
);

const actionClasses = (tone: ExpertActionItem["tone"]): string => {
  const classes = {
    warning:
      "border-2 border-warning/75 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
    success:
      "border-2 border-success/55 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
    primary:
      "border-primary/10 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
  };

  return classes[tone];
};

const actionIconClasses = (tone: ExpertActionItem["tone"]): string => {
  const classes = {
    warning: "bg-warning/15 text-warning",
    success: "bg-success/15 text-success",
    primary: "bg-primary/10 text-primary",
  };

  return classes[tone];
};

const reloadExpertDashboard = (): void => {
  router.reload({
    only: [...dashboardReloadProps],
  });
};

onMounted(() => {
  if (!window.Echo || !user.value) {
    return;
  }

  window.Echo.private(`user.${user.value.id}`)
    .listen(".appointment.updated", reloadExpertDashboard)
    .listen(".appointment.reminder.triggered", reloadExpertDashboard)
    .listen(".appointment.escalated", reloadExpertDashboard)
    .listen(".appointment.message.sent", reloadExpertDashboard)
    .listen(".support-case.updated", reloadExpertDashboard)
    .listen(".refund-request.updated", reloadExpertDashboard)
    .listen(".reschedule-request.updated", reloadExpertDashboard);
});

onUnmounted(() => {
  if (user.value) {
    window.Echo?.leave(`user.${user.value.id}`);
  }
});
</script>

<template>
  <Head title="Expert Dashboard" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Expert Portal"
    :brand-href="route('expert.dashboard')"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <WelcomeHeader :expert="props.expert" :stats="props.stats" />

      <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12 xl:items-start">
        <div class="xl:col-span-12">
          <DashboardStats
            :stats="props.stats"
            :earnings-summary="props.earningsSummary" />
        </div>

        <section id="upcoming-appointments" class="xl:col-span-8">
          <UpcomingAppointments
            :appointments="props.upcomingAppointments"
            @refresh-appointments="reloadExpertDashboard" />
        </section>

        <aside class="space-y-5 xl:col-span-4 xl:row-span-3">
          <section
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <p
              class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Action Center
            </p>
            <h2 class="mt-1 text-lg font-semibold text-on-surface">
              Prioritas expert
            </h2>

            <div class="mt-4 space-y-3">
              <a
                v-for="item in externalPriorityActions"
                :key="item.id"
                :href="item.href"
                target="_blank"
                rel="noopener noreferrer"
                :class="[
                  'flex min-h-16 items-center gap-3 rounded-lg border p-3 shadow-modern-sm transition-colors',
                  actionClasses(item.tone),
                ]">
                <span
                  :class="[
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                    actionIconClasses(item.tone),
                  ]">
                  <component :is="item.icon" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold">
                    {{ item.label }}
                  </span>
                  <span
                    class="mt-0.5 block truncate text-xs text-on-surface-variant">
                    {{ item.value }}
                  </span>
                  <span
                    class="mt-1 line-clamp-2 block text-xs leading-5 text-on-surface-variant">
                    {{ item.description }}
                  </span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-on-surface-variant" />
              </a>

              <Link
                v-for="item in internalPriorityActions"
                :key="item.id"
                :href="item.href"
                :class="[
                  'flex min-h-16 items-center gap-3 rounded-lg border p-3 shadow-modern-sm transition-colors',
                  actionClasses(item.tone),
                ]">
                <span
                  :class="[
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                    actionIconClasses(item.tone),
                  ]">
                  <component :is="item.icon" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold">
                    {{ item.label }}
                  </span>
                  <span
                    class="mt-0.5 block truncate text-xs text-on-surface-variant">
                    {{ item.value }}
                  </span>
                  <span
                    class="mt-1 line-clamp-2 block text-xs leading-5 text-on-surface-variant">
                    {{ item.description }}
                  </span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-on-surface-variant" />
              </Link>
            </div>
          </section>
        </aside>

        <section
          id="recent-appointments"
          class="flex min-h-96 min-w-0 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm xl:col-span-8">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p
                class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Recent Appointments
              </p>
              <h2 class="mt-1 text-lg font-semibold text-on-surface">
                Appointment terbaru
              </h2>
            </div>
            <Link
              :href="route('expert.appointments.index')"
              class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-tertiary active:text-tertiary">
              Lihat semua
            </Link>
          </div>

          <div class="mt-5 flex-1">
            <RecentAppointments
              :appointments="props.recentAppointments"
              embedded />
          </div>
        </section>
      </section>
    </div>
  </DashboardShell>
</template>
