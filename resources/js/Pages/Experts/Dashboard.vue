<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import type { Component } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import {
  ArrowRight,
  CalendarCheck,
  CheckCircle2,
  ClipboardList,
  Clock,
  FileOutput,
  Link as LinkIcon,
  MessageCircle,
  RefreshCw,
  Video,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DashboardStats from "@/Components/Experts/DashboardStats.vue";
import RecentAppointments from "@/Components/Experts/RecentAppointments.vue";
import UpcomingAppointments from "@/Components/Experts/UpcomingAppointments.vue";
import WelcomeHeader from "@/Components/Experts/WelcomeHeader.vue";
import EarningsTrendChart from "@/Components/Experts/EarningsTrendChart.vue";
import InlineMeetingLinkModal from "@/Components/Experts/InlineMeetingLinkModal.vue";
import ShareablePackageRow from "@/Components/Experts/ShareablePackageRow.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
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
  packages?: Array<{
    id: number;
    name: string;
    price: number;
    tier: string;
    checkout_url: string;
    clicks_count: number;
  }>;
  completedWithoutDeliverables?: {
    id: number;
    title: string;
    user_name: string | null;
    user_avatar: string | null;
    show_url: string;
  } | null;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

const isMeetingModalOpen = ref(false);
const selectedAppointmentForMeeting = ref<any>(null);

const openMeetingModal = (appointment: any) => {
  selectedAppointmentForMeeting.value = appointment;
  isMeetingModalOpen.value = true;
};

const dashboardReloadProps = [
  "stats",
  "recentAppointments",
  "upcomingAppointments",
  "rescheduleRequests",
  "earningsSummary",
] as const;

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

  if (props.completedWithoutDeliverables) {
    actions.push({
      id: "deliverables",
      label: "Unggah hasil sesi",
      description: `Sesi dengan ${props.completedWithoutDeliverables.user_name ?? 'klien'} selesai — unggah berkas atau catatan untuk klien.`,
      value: "Perlu diunggah",
      href: props.completedWithoutDeliverables.show_url,
      icon: FileOutput,
      tone: "warning",
    });
  }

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

// Clock Ticker for Live Hero Card
const clientNow = ref<number>(Date.now());
const serverNowBaseline = ref<number>(Date.now());
const clientNowBaseline = ref<number>(Date.now());
const hasRequestedCountdownRefresh = ref<boolean>(false);
let ticker: ReturnType<typeof window.setInterval> | null = null;

const parseTimestamp = (value: string | null | undefined, fallback: number): number => {
  if (!value) {
    return fallback;
  }
  const timestamp = Date.parse(value);
  return Number.isNaN(timestamp) ? fallback : timestamp;
};

const firstServerTimestamp = computed<number>(() =>
  parseTimestamp(props.upcomingAppointments[0]?.server_now, Date.now())
);

const serverSyncedNow = computed<number>(
  () => serverNowBaseline.value + (clientNow.value - clientNowBaseline.value)
);

const syncServerClock = (): void => {
  const now = Date.now();
  clientNow.value = now;
  clientNowBaseline.value = now;
  serverNowBaseline.value = firstServerTimestamp.value;
  hasRequestedCountdownRefresh.value = false;
};

const currentActiveSessionIndex = ref(0);

const activeUpcomingAppointments = computed<ExpertDashboardUpcomingAppointment[]>(
  () =>
    props.upcomingAppointments.filter(
      appointment => appointment.is_session_active || appointment.show_countdown,
    )
);

const activeUpcomingAppointment = computed<ExpertDashboardUpcomingAppointment | null>(() => {
  if (activeUpcomingAppointments.value.length === 0) {
    return null;
  }
  if (currentActiveSessionIndex.value >= activeUpcomingAppointments.value.length) {
    currentActiveSessionIndex.value = 0;
  }
  return activeUpcomingAppointments.value[currentActiveSessionIndex.value];
});

const countdownLabel = computed<string>(() => {
  const appointment = activeUpcomingAppointment.value;
  if (!appointment || !appointment.show_countdown || !appointment.countdown_target) {
    return "00:00";
  }

  const target = Date.parse(appointment.countdown_target);
  if (Number.isNaN(target)) {
    return "00:00";
  }

  const totalSeconds = Math.ceil(Math.max(target - serverSyncedNow.value, 0) / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
});

const elapsedCountdownExists = computed<boolean>(
  () => {
    const appointment = activeUpcomingAppointment.value;
    if (!appointment || !appointment.show_countdown || !appointment.countdown_target) {
      return false;
    }
    const target = Date.parse(appointment.countdown_target);
    return !Number.isNaN(target) && target <= serverSyncedNow.value;
  }
);

watch(
  () => props.upcomingAppointments.map(appointment => `${appointment.id}:${appointment.server_now}`).join("|"),
  syncServerClock,
);

watch(elapsedCountdownExists, hasElapsed => {
  if (!hasElapsed || hasRequestedCountdownRefresh.value) {
    return;
  }
  hasRequestedCountdownRefresh.value = true;
  reloadExpertDashboard();
});

onMounted(() => {
  // Sync server clock for countdown
  syncServerClock();
  ticker = window.setInterval(() => {
    clientNow.value = Date.now();
  }, 1000);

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
  if (ticker) {
    window.clearInterval(ticker);
  }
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
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <WelcomeHeader :expert="props.expert" :stats="props.stats" />

      <!-- Hero Card "Sesi Aktif Sekarang / Mendatang" -->
      <div
        v-if="activeUpcomingAppointment"
        class="mt-6 overflow-hidden rounded-2xl border border-primary/25 bg-gradient-to-r from-primary to-indigo-800 text-on-primary p-6 shadow-modern-lg relative animate-pulse-slow">
        <!-- background radial glow -->
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_var(--tw-gradient-stops))] from-tertiary/20 via-transparent to-transparent pointer-events-none"></div>

        <!-- Pager Nav jika ada lebih dari 1 sesi aktif -->
        <div v-if="activeUpcomingAppointments.length > 1" class="relative z-10 flex items-center justify-between pb-3 mb-3 border-b border-white/15 text-xs font-semibold">
          <span class="text-white/80 flex items-center gap-1.5">
            <span>🔔</span> Ada {{ activeUpcomingAppointments.length }} sesi aktif/mendatang secara bersamaan
          </span>
          <div class="flex items-center gap-2">
            <button
              @click="currentActiveSessionIndex = (currentActiveSessionIndex - 1 + activeUpcomingAppointments.length) % activeUpcomingAppointments.length"
              class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 transition active:scale-95 text-white"
              title="Sesi Sebelumnya">
              ◀
            </button>
            <span class="text-white select-none">
              {{ currentActiveSessionIndex + 1 }} / {{ activeUpcomingAppointments.length }}
            </span>
            <button
              @click="currentActiveSessionIndex = (currentActiveSessionIndex + 1) % activeUpcomingAppointments.length"
              class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 transition active:scale-95 text-white"
              title="Sesi Selanjutnya">
              ▶
            </button>
          </div>
        </div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
          <div class="space-y-3">
            <span
              v-if="activeUpcomingAppointment.is_session_active && activeUpcomingAppointment.meeting_link"
              class="inline-flex items-center gap-1.5 rounded-full bg-red-500/20 border border-red-500/40 px-3 py-1 text-xs font-bold text-red-200">
              <span class="h-2 w-2 rounded-full bg-red-400 animate-ping"></span>
              Sesi Berlangsung Sekarang
            </span>
            <span
              v-else-if="activeUpcomingAppointment.is_session_active"
              class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 border border-amber-500/40 px-3 py-1 text-xs font-bold text-amber-200 animate-pulse">
              <Clock class="h-3.5 w-3.5" />
              Sesi Sedang Berlangsung (Link Belum Diisi)
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1.5 rounded-full bg-white/15 border border-white/25 px-3 py-1 text-xs font-bold text-indigo-100">
              <Clock class="h-3.5 w-3.5" />
              Sesi Mulai Dalam: {{ countdownLabel }}
            </span>
            <div>
              <h2 class="text-xl font-bold tracking-tight text-white md:text-2xl">
                {{ activeUpcomingAppointment.title }}
              </h2>
              <p v-if="activeUpcomingAppointment.is_session_active && !activeUpcomingAppointment.meeting_link" class="text-amber-200 text-sm mt-1 font-semibold">
                ⚠️ Anda belum menyiapkan link meeting. Mohon siapkan segera agar user dapat bergabung.
              </p>
              <p v-else class="text-indigo-200 text-sm mt-1">
                Klien: <span class="font-bold text-white">{{ activeUpcomingAppointment.user_name }}</span> | Jadwal: {{ activeUpcomingAppointment.start_time }} - {{ activeUpcomingAppointment.end_time }}
              </p>
            </div>
          </div>

          <div class="shrink-0 flex flex-wrap gap-3">
            <button
              v-if="activeUpcomingAppointment.is_session_active && !activeUpcomingAppointment.meeting_link"
              @click="openMeetingModal(activeUpcomingAppointment)"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 text-sm font-bold text-white shadow-modern-md transition-all hover:bg-amber-600 active:scale-[0.98]">
              <Video class="h-4.5 w-4.5" />
              Siapkan Link Rapat
            </button>
            <template v-else>
              <Link
                :href="activeUpcomingAppointment.detail_url"
                class="inline-flex h-11 items-center justify-center rounded-xl bg-white/10 px-5 text-sm font-semibold text-white border border-white/20 transition-all hover:bg-white/20 active:scale-[0.98]">
                Lihat Detail
              </Link>
              <a
                v-if="activeUpcomingAppointment.can_join_meeting && activeUpcomingAppointment.meeting_link"
                :href="activeUpcomingAppointment.meeting_link"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-white px-6 text-sm font-bold text-primary shadow-modern-md transition-all hover:bg-indigo-50 active:scale-[0.98]">
                <Video class="h-4.5 w-4.5 animate-pulse" />
                Gabung Rapat
              </a>
            </template>
          </div>
        </div>
      </div>

      <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12 xl:items-start">
        <div class="xl:col-span-12">
          <DashboardStats
            :stats="props.stats"
            :earnings-summary="props.earningsSummary" />
        </div>

        <section id="upcoming-appointments" class="xl:col-span-8 space-y-6">
          <EarningsTrendChart
            :earnings-summary="props.earningsSummary" />

          <UpcomingAppointments
            :appointments="props.upcomingAppointments"
            :synced-now="serverSyncedNow"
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

          <section
            v-if="props.packages && props.packages.length > 0"
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm mt-5">
            <p
              class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Storefront Checkout
            </p>
            <h2 class="mt-1 text-lg font-semibold text-on-surface mb-4">
              Link Pembelian Paket
            </h2>
            <div class="space-y-3">
              <ShareablePackageRow
                v-for="pkg in props.packages"
                :key="pkg.id"
                :package-item="pkg" />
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

  <InlineMeetingLinkModal
    v-if="selectedAppointmentForMeeting"
    :show="isMeetingModalOpen"
    :appointment-id="selectedAppointmentForMeeting.id"
    :user-name="selectedAppointmentForMeeting.user_name"
    :current-link="selectedAppointmentForMeeting.meeting_link"
    :current-platform="selectedAppointmentForMeeting.meeting_platform"
    @close="isMeetingModalOpen = false" />
</template>
