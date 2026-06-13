<script setup lang="ts">
import { computed, onMounted, onUnmounted } from "vue";
import type { Component } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import {
  Banknote,
  CalendarCheck,
  ClipboardList,
  Grid2X2,
  MessageCircle,
  Star,
  UserCircle,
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

interface ExpertSummary {
  name: string;
  avatar: string | null;
  hourly_rate: number | null;
  rating: number | string | null;
  total_reviews: number;
  isTrusted: boolean;
  status: string | null;
  statusLabel: string;
}

interface ExpertStats {
  pending_requests: number;
  today_appointments: number;
  month_completed: number;
  month_earnings: number;
  total_completed: number;
  rating: number | null;
}

interface PendingAppointment {
  id: number;
  user_name: string;
  user_avatar: string | null;
  skill: string;
  title: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  price?: number;
  created_at?: string;
  expert_response_state?: string;
  detail_url?: string;
  chat_url?: string;
}

interface UpcomingAppointment {
  id: number;
  user_name: string;
  user_avatar: string | null;
  skill: string;
  title: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  status?: string;
  meeting_link?: string;
  detail_url?: string;
  chat_url?: string;
}

interface RescheduleRequest {
  id: number;
  appointment_id: number;
  user_name: string | null;
  user_avatar: string | null;
  skill: string;
  title: string;
  current_date: string;
  current_time: string;
  requested_date: string | null;
  requested_time: string;
  reason: string;
  detail_url: string;
}

interface EarningsSummary {
  total_earnings: number;
  pending_balance: number;
  last_7_days: number;
  this_month: number;
  last_month: number;
}

interface ExpertActionItem {
  id: string;
  label: string;
  value: string;
  href: string;
  icon: Component;
  tone: "warning" | "success" | "primary";
}

const props = defineProps<{
  expert: ExpertSummary;
  stats: ExpertStats;
  pendingAppointments: PendingAppointment[];
  upcomingAppointments: UpcomingAppointment[];
  rescheduleRequests: RescheduleRequest[];
  earningsSummary: EarningsSummary;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview Expert",
    href: route("expert.dashboard"),
    icon: Grid2X2,
    active: route().current("expert.dashboard"),
  },
  {
    label: "Request Konsultasi",
    href: `${route("expert.dashboard")}#pending-requests`,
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

const formatCurrency = (value: number): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(value);

const actionItems = computed<ExpertActionItem[]>(() => [
  {
    id: "pending",
    label: "Request perlu respons",
    value: `${props.stats.pending_requests} request`,
    href: `${route("expert.dashboard")}#pending-requests`,
    icon: ClipboardList,
    tone: props.stats.pending_requests > 0 ? "warning" : "success",
  },
  {
    id: "today",
    label: "Jadwal hari ini",
    value: `${props.stats.today_appointments} sesi`,
    href: `${route("expert.dashboard")}#upcoming-appointments`,
    icon: CalendarCheck,
    tone: "primary",
  },
  {
    id: "messages",
    label: "Pantau komunikasi",
    value: "Chat appointment",
    href:
      props.pendingAppointments[0]?.chat_url ??
      props.upcomingAppointments[0]?.chat_url ??
      route("expert.dashboard"),
    icon: MessageCircle,
    tone: "primary",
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
    only: [
      "stats",
      "pendingAppointments",
      "upcomingAppointments",
      "rescheduleRequests",
      "earningsSummary",
    ],
  });
};

const logout = (): void => {
  router.post(route("logout"));
};

onMounted(() => {
  if (!window.Echo || !user.value) {
    return;
  }

  window.Echo
    .private(`user.${user.value.id}`)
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
          <section id="pending-requests">
            <PendingRequests
              :appointments="props.pendingAppointments"
              :pending-count="props.stats.pending_requests" />
          </section>

          <RescheduleRequests :requests="props.rescheduleRequests" />

          <section id="upcoming-appointments">
            <UpcomingAppointments :appointments="props.upcomingAppointments" />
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
                v-for="item in actionItems"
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
                </span>
              </a>
            </div>
          </section>

          <QuickActions />

          <section
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <h3 class="font-semibold text-on-surface">Ringkasan Earnings</h3>
            <dl class="mt-4 space-y-3 text-sm">
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">Total</dt>
                <dd class="font-bold text-on-surface">
                  {{ formatCurrency(props.earningsSummary.total_earnings) }}
                </dd>
              </div>
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">Pending payout</dt>
                <dd class="font-bold text-on-surface">
                  {{ formatCurrency(props.earningsSummary.pending_balance) }}
                </dd>
              </div>
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">7 hari terakhir</dt>
                <dd class="font-bold text-on-surface">
                  {{ formatCurrency(props.earningsSummary.last_7_days) }}
                </dd>
              </div>
            </dl>
          </section>
        </aside>
      </div>
    </div>
  </DashboardShell>
</template>
