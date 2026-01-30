<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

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

const props = defineProps<{
    expert: Expert;
    stats: Stats;
    pendingAppointments: Appointment[];
    upcomingAppointments: Appointment[];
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

const formatRating = (rating: number | string | null) => {
    if (rating === null || rating === undefined) return "-";
    const num = typeof rating === "string" ? parseFloat(rating) : rating;
    return isNaN(num) ? "-" : num.toFixed(1);
};
</script>

<template>
    <Head title="Expert Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2
                        class="text-xl font-semibold leading-tight text-gray-800"
                    >
                        Dashboard Expert
                    </h2>
                    <p class="text-sm text-gray-500">
                        Selamat datang kembali, {{ expert.name }}!
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span
                        v-if="expert.is_verified"
                        class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs"
                    >
                        <svg
                            class="w-3 h-3"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        Terverifikasi
                    </span>
                    <span class="text-sm text-gray-500">
                        ⭐ {{ formatRating(expert.rating) }} ({{
                            expert.total_reviews
                        }}
                        reviews)
                    </span>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Stats Cards -->
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4"
                >
                    <!-- Pending Requests -->
                    <div
                        class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-yellow-400"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Request Masuk
                                </p>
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
                        <p class="text-xs text-gray-400 mt-2">
                            Menunggu konfirmasi
                        </p>
                    </div>

                    <!-- Today's Appointments -->
                    <div
                        class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-400"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Jadwal Hari Ini
                                </p>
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
                        <p class="text-xs text-gray-400 mt-2">
                            Konsultasi terjadwal
                        </p>
                    </div>

                    <!-- Month Completed -->
                    <div
                        class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-400"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Selesai Bulan Ini
                                </p>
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
                        <p class="text-xs text-gray-400 mt-2">
                            Konsultasi selesai
                        </p>
                    </div>

                    <!-- Month Earnings -->
                    <div
                        class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-400"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Pendapatan Bulan Ini
                                </p>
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

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Pending Requests -->
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div
                            class="px-5 py-4 border-b flex items-center justify-between"
                        >
                            <h3 class="font-semibold text-gray-900">
                                Request Booking Baru
                            </h3>
                            <span
                                v-if="pendingAppointments.length > 0"
                                class="text-xs bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full"
                            >
                                {{ stats.pending_requests }} pending
                            </span>
                        </div>
                        <div
                            v-if="pendingAppointments.length > 0"
                            class="divide-y"
                        >
                            <div
                                v-for="apt in pendingAppointments"
                                :key="apt.id"
                                class="px-5 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-start gap-3">
                                    <div
                                        class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden shrink-0"
                                    >
                                        <img
                                            v-if="apt.user_avatar"
                                            :src="apt.user_avatar"
                                            class="w-full h-full object-cover"
                                        />
                                        <span v-else class="text-gray-400">{{
                                            apt.user_name.charAt(0)
                                        }}</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p
                                            class="font-medium text-gray-900 truncate"
                                        >
                                            {{ apt.user_name }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            {{ apt.skill }}
                                        </p>
                                        <div
                                            class="flex items-center gap-3 mt-1 text-xs text-gray-400"
                                        >
                                            <span
                                                >📅
                                                {{ apt.appointment_date }}</span
                                            >
                                            <span
                                                >🕐 {{ apt.start_time }} -
                                                {{ apt.end_time }}</span
                                            >
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p
                                            class="font-semibold text-purple-600"
                                        >
                                            {{ formatPrice(apt.price) }}
                                        </p>
                                        <p class="text-xs text-gray-400">
                                            {{ apt.created_at }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="px-5 py-12 text-center text-gray-400"
                        >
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
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                />
                            </svg>
                            <p>Belum ada request booking baru</p>
                        </div>
                    </div>

                    <!-- Upcoming Appointments -->
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div
                            class="px-5 py-4 border-b flex items-center justify-between"
                        >
                            <h3 class="font-semibold text-gray-900">
                                Jadwal Mendatang
                            </h3>
                        </div>
                        <div
                            v-if="upcomingAppointments.length > 0"
                            class="divide-y"
                        >
                            <div
                                v-for="apt in upcomingAppointments"
                                :key="apt.id"
                                class="px-5 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-start gap-3">
                                    <div
                                        class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden shrink-0"
                                    >
                                        <img
                                            v-if="apt.user_avatar"
                                            :src="apt.user_avatar"
                                            class="w-full h-full object-cover"
                                        />
                                        <span v-else class="text-gray-400">{{
                                            apt.user_name.charAt(0)
                                        }}</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p
                                            class="font-medium text-gray-900 truncate"
                                        >
                                            {{ apt.user_name }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            {{ apt.title || apt.skill }}
                                        </p>
                                        <div
                                            class="flex items-center gap-3 mt-1 text-xs text-gray-400"
                                        >
                                            <span
                                                >📅
                                                {{ apt.appointment_date }}</span
                                            >
                                            <span
                                                >🕐 {{ apt.start_time }} -
                                                {{ apt.end_time }}</span
                                            >
                                        </div>
                                    </div>
                                    <div class="shrink-0">
                                        <span
                                            :class="
                                                apt.status === 'confirmed'
                                                    ? 'bg-green-100 text-green-700'
                                                    : 'bg-blue-100 text-blue-700'
                                            "
                                            class="px-2 py-1 rounded-full text-xs"
                                        >
                                            {{
                                                apt.status === "confirmed"
                                                    ? "Terkonfirmasi"
                                                    : "Sedang Berlangsung"
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="px-5 py-12 text-center text-gray-400"
                        >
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
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                />
                            </svg>
                            <p>Belum ada jadwal mendatang</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-sm p-5">
                    <h3 class="font-semibold text-gray-900 mb-4">Aksi Cepat</h3>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                        <Link
                            :href="route('expert.availability.index')"
                            class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors"
                        >
                            <svg
                                class="w-5 h-5 text-purple-500"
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
                            <span class="text-sm">Atur Jadwal</span>
                        </Link>
                        <Link
                            :href="route('expert.reviews.index')"
                            class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors"
                        >
                            <svg
                                class="w-5 h-5 text-purple-500"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"
                                />
                            </svg>
                            <span class="text-sm">Lihat Review</span>
                        </Link>
                        <Link
                            :href="route('expert.bank-accounts.index')"
                            class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors"
                        >
                            <svg
                                class="w-5 h-5 text-purple-500"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                />
                            </svg>
                            <span class="text-sm">Rekening Bank</span>
                        </Link>
                        <Link
                            :href="route('expert.payouts.index')"
                            class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors"
                        >
                            <svg
                                class="w-5 h-5 text-purple-500"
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
                            <span class="text-sm">Riwayat Pencairan</span>
                        </Link>
                        <Link
                            href="#"
                            class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors"
                        >
                            <svg
                                class="w-5 h-5 text-purple-500"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                            <span class="text-sm">Edit Profil</span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
