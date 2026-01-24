<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import StatCard from "@/Components/Admin/StatCard.vue";
import type { DashboardStats } from "@/types/admin";

interface Props {
    stats: DashboardStats;
}

const props = defineProps<Props>();

const formatCurrency = (value: number): string => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(value);
};
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout>
        <template #header>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">
                Selamat datang di Admin Panel Konekto
            </p>
        </template>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                title="Total Users"
                :value="stats.totalUsers"
                icon="users"
                color="blue"
            />
            <StatCard
                title="Total Clients"
                :value="stats.totalClients"
                icon="building"
                color="green"
            />
            <StatCard
                title="Total Experts"
                :value="stats.totalExperts"
                icon="academic"
                color="purple"
            />
            <StatCard
                title="Pendapatan Bulan Ini"
                :value="formatCurrency(stats.monthlyRevenue)"
                icon="currency"
                color="indigo"
            />
        </div>

        <!-- Pending Approvals -->
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Pending Clients -->
            <div
                class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5"
            >
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Menunggu Approval
                    </h3>
                </div>
                <div class="p-6">
                    <dl class="space-y-4">
                        <div class="flex items-center justify-between">
                            <dt class="text-sm text-gray-500">
                                Clients Pending
                            </dt>
                            <dd class="text-sm font-medium text-gray-900">
                                <span
                                    v-if="stats.pendingClients > 0"
                                    class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800"
                                >
                                    {{ stats.pendingClients }}
                                </span>
                                <span v-else class="text-gray-400">0</span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-sm text-gray-500">
                                Experts Pending
                            </dt>
                            <dd class="text-sm font-medium text-gray-900">
                                <span
                                    v-if="stats.pendingExperts > 0"
                                    class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800"
                                >
                                    {{ stats.pendingExperts }}
                                </span>
                                <span v-else class="text-gray-400">0</span>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Monthly Stats -->
            <div
                class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5"
            >
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Statistik Bulan Ini
                    </h3>
                </div>
                <div class="p-6">
                    <dl class="space-y-4">
                        <div class="flex items-center justify-between">
                            <dt class="text-sm text-gray-500">
                                Total Appointments
                            </dt>
                            <dd class="text-sm font-medium text-gray-900">
                                {{ stats.monthlyAppointments }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-sm text-gray-500">Total Revenue</dt>
                            <dd class="text-sm font-medium text-gray-900">
                                {{ formatCurrency(stats.monthlyRevenue) }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
