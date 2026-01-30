<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

interface Payout {
    id: number;
    bank_name: string | null;
    account_masked: string | null;
    gross_amount: number;
    platform_fee: number;
    net_amount: number;
    total_transactions: number;
    status: string;
    processed_at: string | null;
    created_at: string;
    receipt_url: string | null;
}

interface Stats {
    total_payouts: number;
    total_earned: number;
    pending_amount: number;
}

interface PaginatedPayouts {
    data: Payout[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
}

const props = defineProps<{
    payouts: PaginatedPayouts;
    stats: Stats;
}>();

const formatPrice = (price: number | null) => {
    if (!price) return "Rp 0";
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(price);
};

const getStatusColor = (status: string) => {
    const colors: Record<string, string> = {
        pending: "bg-yellow-100 text-yellow-700",
        processing: "bg-blue-100 text-blue-700",
        completed: "bg-green-100 text-green-700",
        failed: "bg-red-100 text-red-700",
    };
    return colors[status] || "bg-gray-100 text-gray-700";
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        pending: "Menunggu",
        processing: "Diproses",
        completed: "Selesai",
        failed: "Gagal",
    };
    return labels[status] || status;
};
</script>

<template>
    <Head title="Riwayat Pencairan" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Riwayat Pencairan
                </h2>
                <p class="text-sm text-gray-500">
                    Lihat riwayat pencairan pendapatan Anda
                </p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <p class="text-sm text-gray-500">Total Dicairkan</p>
                        <p class="text-2xl font-bold text-gray-900">
                            {{ formatPrice(stats.total_earned) }}
                        </p>
                        <p class="text-xs text-gray-400 mt-1">
                            {{ stats.total_payouts }} kali pencairan
                        </p>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <p class="text-sm text-gray-500">Menunggu Dicairkan</p>
                        <p class="text-2xl font-bold text-yellow-600">
                            {{ formatPrice(stats.pending_amount) }}
                        </p>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <p class="text-sm text-gray-500">Jadwal Pencairan</p>
                        <p class="text-lg font-medium text-gray-900">
                            Setiap Senin
                        </p>
                        <p class="text-xs text-gray-400 mt-1">
                            Minimal saldo Rp 100.000
                        </p>
                    </div>
                </div>

                <!-- Payouts List -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b">
                        <h3 class="font-semibold text-gray-900">
                            Daftar Pencairan
                        </h3>
                    </div>

                    <div v-if="payouts.data.length > 0" class="divide-y">
                        <div
                            v-for="payout in payouts.data"
                            :key="payout.id"
                            class="px-6 py-5"
                        >
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-gray-900">
                                            {{ formatPrice(payout.net_amount) }}
                                        </p>
                                        <span
                                            :class="
                                                getStatusColor(payout.status)
                                            "
                                            class="px-2 py-0.5 text-xs rounded-full"
                                        >
                                            {{ getStatusLabel(payout.status) }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ payout.bank_name }} •
                                        {{ payout.account_masked }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        {{ payout.total_transactions }}
                                        transaksi
                                        <span v-if="payout.processed_at">
                                            • Diproses {{ payout.processed_at }}
                                        </span>
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p class="text-sm text-gray-600">
                                        {{ payout.created_at }}
                                    </p>
                                    <a
                                        v-if="payout.receipt_url"
                                        :href="payout.receipt_url"
                                        target="_blank"
                                        class="text-xs text-purple-600 hover:underline"
                                    >
                                        Lihat Bukti
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-12 text-center text-gray-400">
                        <svg
                            class="w-12 h-12 mx-auto mb-3 text-gray-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        <p>Belum ada riwayat pencairan</p>
                        <p class="text-sm mt-1">
                            Pencairan akan muncul setelah pendapatan Anda
                            dicairkan
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="payouts.last_page > 1"
                        class="px-6 py-4 border-t flex justify-center gap-1"
                    >
                        <Link
                            v-for="link in payouts.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1 rounded text-sm',
                                link.active
                                    ? 'bg-purple-600 text-white'
                                    : link.url
                                      ? 'text-gray-600 hover:bg-gray-100'
                                      : 'text-gray-300 cursor-not-allowed',
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
