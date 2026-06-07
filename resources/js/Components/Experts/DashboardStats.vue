<script setup lang="ts">
interface Stats {
    pending_requests: number;
    today_appointments: number;
    month_completed: number;
    month_earnings: number;
    total_completed: number;
    rating: number | null;
}

interface EarningsSummary {
    total_earnings: number;
    pending_balance: number;
    last_7_days: number;
    this_month: number;
    last_month: number;
}

const props = defineProps<{
    stats: Stats;
    earningsSummary: EarningsSummary;
}>();

const formatPrice = (price: number | null) => {
    if (!price) return "Rp 0";
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(price);
};
</script>

<template>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Pending Requests -->
        <div
            class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-yellow-400"
        >
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Request Masuk</p>
                    <p class="text-2xl font-bold text-gray-900">
                        {{ stats.pending_requests }}
                    </p>
                </div>
                <div
                    class="w-12 h-12 bg-yellow-50 rounded-full flex items-center justify-center"
                >
                    <svg
                        class="w-6 h-6 text-yellow-500"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                        />
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Menunggu konfirmasi</p>
        </div>

        <!-- Today Appointments -->
        <div
            class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-400"
        >
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Jadwal Hari Ini</p>
                    <p class="text-2xl font-bold text-gray-900">
                        {{ stats.today_appointments }}
                    </p>
                </div>
                <div
                    class="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center"
                >
                    <svg
                        class="w-6 h-6 text-blue-500"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Konsultasi terjadwal</p>
        </div>

        <!-- Month Completed -->
        <div
            class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-400"
        >
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Selesai Bulan Ini</p>
                    <p class="text-2xl font-bold text-gray-900">
                        {{ stats.month_completed }}
                    </p>
                </div>
                <div
                    class="w-12 h-12 bg-green-50 rounded-full flex items-center justify-center"
                >
                    <svg
                        class="w-6 h-6 text-green-500"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Konsultasi selesai</p>
        </div>

        <!-- Month Earnings -->
        <div
            class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-400"
        >
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Pendapatan Bulan Ini</p>
                    <p class="text-xl font-bold text-gray-900">
                        {{ formatPrice(stats.month_earnings) }}
                    </p>
                </div>
                <div
                    class="w-12 h-12 bg-purple-50 rounded-full flex items-center justify-center"
                >
                    <svg
                        class="w-6 h-6 text-purple-500"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">
                Saldo pending:
                {{ formatPrice(earningsSummary.pending_balance) }}
            </p>
        </div>
    </div>
</template>
