<script setup lang="ts">
import { computed, onMounted, onUnmounted } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import DashboardStats from "@/Components/Experts/DashboardStats.vue";
import PendingRequests from "@/Components/Experts/PendingRequests.vue";
import QuickActions from "@/Components/Experts/QuickActions.vue";
import RescheduleRequests from "@/Components/Experts/RescheduleRequests.vue";
import UpcomingAppointments from "@/Components/Experts/UpcomingAppointments.vue";
import WelcomeHeader from "@/Components/Experts/WelcomeHeader.vue";
import type { PageProps, User } from "@/types";

interface ExpertSummary {
  name: string;
  avatar: string | null;
  hourly_rate: number;
  rating: number;
  total_reviews: number;
  is_verified: boolean;
  status: string;
}

interface ExpertStats {
  pending_requests: number;
  today_appointments: number;
  month_completed: number;
  month_earnings: number;
  total_completed: number;
  rating: number;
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

const reloadExpertDashboard = (): void => {
  router.reload({
    only: ["stats", "pendingAppointments", "upcomingAppointments", "rescheduleRequests", "earningsSummary"],
  });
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

  <AppLayout>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <WelcomeHeader :expert="props.expert" :stats="props.stats" />

      <div class="mt-6">
        <DashboardStats :stats="props.stats" :earnings-summary="props.earningsSummary" />
      </div>

      <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
          <PendingRequests
            :appointments="props.pendingAppointments"
            :pending-count="props.stats.pending_requests" />

          <RescheduleRequests :requests="props.rescheduleRequests" />

          <UpcomingAppointments :appointments="props.upcomingAppointments" />
        </div>

        <aside class="space-y-6">
          <QuickActions />

          <section class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Ringkasan Earnings</h3>
            <dl class="mt-4 space-y-3 text-sm">
              <div class="flex items-center justify-between">
                <dt class="text-gray-500">Total</dt>
                <dd class="font-bold text-gray-900">
                  {{ new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(props.earningsSummary.total_earnings) }}
                </dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-gray-500">Pending payout</dt>
                <dd class="font-bold text-gray-900">
                  {{ new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(props.earningsSummary.pending_balance) }}
                </dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-gray-500">7 hari terakhir</dt>
                <dd class="font-bold text-gray-900">
                  {{ new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(props.earningsSummary.last_7_days) }}
                </dd>
              </div>
            </dl>
          </section>
        </aside>
      </div>
    </div>
  </AppLayout>
</template>
