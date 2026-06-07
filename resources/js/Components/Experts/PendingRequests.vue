<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";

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
    expert_response_state?: string;
    detail_url?: string;
    chat_url?: string;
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

const processingId = ref<number | null>(null);

const slaLabel = (state: string | undefined): string => {
    const labels: Record<string, string> = {
        normal: "Normal",
        waiting: "Menunggu",
        warning_h24: "H-24",
        urgent_h1: "H-1 urgent",
        overdue: "Overdue",
    };

    return labels[state ?? ""] ?? "Menunggu";
};

const slaClass = (state: string | undefined): string => {
    if (state === "overdue" || state === "urgent_h1") {
        return "bg-red-100 text-red-700";
    }

    if (state === "warning_h24") {
        return "bg-amber-100 text-amber-700";
    }

    return "bg-emerald-100 text-emerald-700";
};

const approve = (appointmentId: number): void => {
    processingId.value = appointmentId;
    router.post(route("expert.appointments.approve", { appointment: appointmentId }), {}, {
        preserveScroll: true,
        onFinish: () => {
            processingId.value = null;
        },
    });
};

const reject = (appointmentId: number): void => {
    const reason = window.prompt("Alasan penolakan booking ini:");

    if (!reason || reason.trim().length < 10) {
        return;
    }

    processingId.value = appointmentId;
    router.post(route("expert.appointments.reject", { appointment: appointmentId }), {
        reason: reason.trim(),
    }, {
        preserveScroll: true,
        onFinish: () => {
            processingId.value = null;
        },
    });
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
                            <span
                                :class="slaClass(apt.expert_response_state)"
                                class="text-xs px-2 py-0.5 rounded-full font-semibold"
                            >
                                {{ slaLabel(apt.expert_response_state) }}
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
                        <p class="mt-1 text-xs text-gray-400">
                            Masuk {{ apt.created_at }}
                        </p>
                        <div class="flex flex-wrap gap-2 mt-3">
                            <button
                                type="button"
                                :disabled="processingId === apt.id"
                                @click="approve(apt.id)"
                                class="px-3 py-1 text-xs bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors"
                            >
                                {{ processingId === apt.id ? "Memproses" : "Terima" }}
                            </button>
                            <button
                                type="button"
                                :disabled="processingId === apt.id"
                                @click="reject(apt.id)"
                                class="px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Tolak
                            </button>
                            <Link
                                v-if="apt.detail_url"
                                :href="apt.detail_url"
                                class="px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Detail
                            </Link>
                            <a
                                v-if="apt.chat_url"
                                :href="apt.chat_url"
                                class="px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Chat
                            </a>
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
