<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import WelcomeHeader from "@/Components/Expert/WelcomeHeader.vue";
import DashboardStats from "@/Components/Expert/DashboardStats.vue";
import PendingRequests from "@/Components/Expert/PendingRequests.vue";
import UpcomingAppointments from "@/Components/Expert/UpcomingAppointments.vue";
import QuickActions from "@/Components/Expert/QuickActions.vue";

interface Expert {
    name: string;
    avatar: string | null;
    hourly_rate: number;
    rating: number | null;
    total_reviews: number;
    is_verified: boolean;
    status: string;
}

interface Stats {
    pending_requests: number;
    today_appointments: number;
    month_completed: number;
    month_earnings: number;
    total_completed: number;
    rating: number | null;
}

interface Appointment {
    id: number;
    user_name: string;
    user_avatar: string | null;
    skill: string;
    title: string;
    appointment_date: string;
    start_time: string;
    end_time: string;
    price?: number;
    status?: string;
    meeting_link?: string;
    created_at?: string;
}

interface EarningsSummary {
    total_earnings: number;
    pending_balance: number;
    last_7_days: number;
    this_month: number;
    last_month: number;
}

defineProps<{
    expert: Expert;
    stats: Stats;
    pendingAppointments: Appointment[];
    upcomingAppointments: Appointment[];
    earningsSummary: EarningsSummary;
}>();
</script>

<template>
    <Head title="Expert Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Expert Dashboard
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Welcome Header -->
                <WelcomeHeader :expert="expert" :stats="stats" />

                <!-- Stats Cards -->
                <DashboardStats
                    :stats="stats"
                    :earnings-summary="earningsSummary"
                />

                <!-- Content Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Pending Requests -->
                    <PendingRequests
                        :appointments="pendingAppointments"
                        :pending-count="stats.pending_requests"
                    />

                    <!-- Upcoming Appointments -->
                    <UpcomingAppointments
                        :appointments="upcomingAppointments"
                    />
                </div>

                <!-- Quick Actions -->
                <QuickActions />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
