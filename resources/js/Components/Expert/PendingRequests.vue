<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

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
    created_at?: string;
}

const props = defineProps<{
    appointments: Appointment[];
    pendingCount: number;
}>();

const formatPrice = (price: number | null | undefined) => {
    if (!price) return "Rp 0";
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(price);
};
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Request Booking Baru</h3>
            <span
                v-if="appointments.length > 0"
                class="text-xs bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full"
            >
                {{ pendingCount }} pending
            </span>
        </div>

        <div v-if="appointments.length > 0" class="divide-y">
            <div
                v-for="apt in appointments"
                :key="apt.id"
                class="px-5 py-4 hover:bg-gray-50 transition-colors"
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
                        <span v-else class="text-gray-400 text-sm">
                            {{ apt.user_name.charAt(0) }}
                        </span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="font-medium text-gray-900 truncate">
                                {{ apt.user_name }}
                            </p>
                            <span class="text-xs text-gray-400">
                                {{ apt.created_at }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-500 truncate">
                            {{ apt.skill }} - {{ apt.title }}
                        </p>
                        <div
                            class="flex items-center gap-2 mt-1 text-xs text-gray-400"
                        >
                            <span>{{ apt.appointment_date }}</span>
                            <span>•</span>
                            <span
                                >{{ apt.start_time }} - {{ apt.end_time }}</span
                            >
                            <span>•</span>
                            <span class="text-purple-600 font-medium">
                                {{ formatPrice(apt.price) }}
                            </span>
                        </div>
                        <div class="flex gap-2 mt-2">
                            <button
                                class="px-3 py-1 text-xs bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors"
                            >
                                Terima
                            </button>
                            <button
                                class="px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="px-5 py-12 text-center text-gray-400">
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
            <p>Belum ada request booking</p>
            <p class="text-sm mt-1">
                Request akan muncul saat ada klien yang booking
            </p>
        </div>
    </div>
</template>
