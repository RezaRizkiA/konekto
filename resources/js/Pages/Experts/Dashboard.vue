<script setup lang="ts">
import { computed, onMounted, onUnmounted } from "vue";
import type { Component } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import {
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
import PendingRequests from "@/Components/Experts/PendingRequests.vue";
import QuickActions from "@/Components/Experts/QuickActions.vue";
import RescheduleRequests from "@/Components/Experts/RescheduleRequests.vue";
import UpcomingAppointments from "@/Components/Experts/UpcomingAppointments.vue";
import WelcomeHeader from "@/Components/Experts/WelcomeHeader.vue";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import type { PageProps, User } from "@/types";
import type {
  ExpertDashboardEarningsSummary,
  ExpertDashboardMoney,
  ExpertDashboardPendingAppointment,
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

interface EarningsRow {
  label: string;
  value: string;
}

const props = defineProps<{
  expert: ExpertDashboardSummary;
  stats: ExpertDashboardStats;
  pendingAppointments: ExpertDashboardPendingAppointment[];
  upcomingAppointments: ExpertDashboardUpcomingAppointment[];
  rescheduleRequests: ExpertDashboardRescheduleRequest[];
  earningsSummary: ExpertDashboardEarningsSummary;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const dashboardReloadProps = [
  "stats",
  "pendingAppointments",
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

const formatCurrency = (value: ExpertDashboardMoney): string => {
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
  () =>
    props.pendingAppointments[0]?.chat_url ??
    props.upcomingAppointments[0]?.chat_url ??
    route("expert.dashboard"),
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
      href: `${route("expert.dashboard")}#pending-requests`,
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
      href: `${route("expert.dashboard")}#reschedule-requests`,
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

const earningsRows = computed<EarningsRow[]>(() => [
  {
    label: "Total",
    value: formatCurrency(props.earningsSummary.total_earnings),
  },
  {
    label: "Pending payout",
    value: formatCurrency(props.earningsSummary.pending_balance),
  },
  {
    label: "7 hari terakhir",
    value: formatCurrency(props.earningsSummary.last_7_days),
  },
]);

const actionClasses = (tone: ExpertActionItem["tone"]): string => {
  const classes = {
    warning:
      "border-warning/55 bg-warning/10 text-on-surface hover:bg-warning/15",
    success:
      "border-success/45 bg-success/10 text-on-surface hover:bg-success/15",
    primary:
      "border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low",
  };

  return classes[tone];
};

const reloadExpertDashboard = (): void => {
  router.reload({
    only: [...dashboardReloadProps],
  });
};

const logout = (): void => {
  router.post(route("logout"));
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

      <div class="mt-6">
        <DashboardStats
          :stats="props.stats"
          :earnings-summary="props.earningsSummary" />
      </div>

      <div
        class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
          <section id="upcoming-appointments">
            <UpcomingAppointments :appointments="props.upcomingAppointments" />
          </section>

          <section id="pending-requests">
            <PendingRequests
              :appointments="props.pendingAppointments"
              :pending-count="props.stats.pending_requests" />
          </section>

          <section id="reschedule-requests">
            <RescheduleRequests :requests="props.rescheduleRequests" />
          </section>
        </div>

        <aside class="space-y-6">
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
                  'flex items-center gap-3 rounded-lg border p-3 transition-colors',
                  actionClasses(item.tone),
                ]">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <component :is="item.icon" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                  <span class="block text-sm font-semibold">
                    {{ item.label }}
                  </span>
                  <span
                    class="mt-0.5 block truncate text-xs text-on-surface-variant">
                    {{ item.value }}
                  </span>
                  <span
                    class="mt-1 block text-xs leading-5 text-on-surface-variant">
                    {{ item.description }}
                  </span>
                </span>
              </a>

              <Link
                v-for="item in internalPriorityActions"
                :key="item.id"
                :href="item.href"
                :class="[
                  'flex items-center gap-3 rounded-lg border p-3 transition-colors',
                  actionClasses(item.tone),
                ]">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <component :is="item.icon" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                  <span class="block text-sm font-semibold">
                    {{ item.label }}
                  </span>
                  <span
                    class="mt-0.5 block truncate text-xs text-on-surface-variant">
                    {{ item.value }}
                  </span>
                  <span
                    class="mt-1 block text-xs leading-5 text-on-surface-variant">
                    {{ item.description }}
                  </span>
                </span>
              </Link>
            </div>
          </section>

          <QuickActions />

          <section
            id="earnings-summary"
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <h3 class="font-semibold text-on-surface">Ringkasan Earnings</h3>
            <dl class="mt-4 space-y-3 text-sm">
              <div
                v-for="row in earningsRows"
                :key="row.label"
                class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">{{ row.label }}</dt>
                <dd class="font-bold text-on-surface">
                  {{ row.value }}
                </dd>
              </div>
            </dl>
          </section>
        </aside>
      </div>
    </div>
  </DashboardShell>
</template>
