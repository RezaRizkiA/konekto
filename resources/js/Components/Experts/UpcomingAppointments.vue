<script setup lang="ts">
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";

interface Appointment {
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

const props = defineProps<{
    appointments: Appointment[];
}>();

const activeProposalId = ref<number | null>(null);
const processingId = ref<number | null>(null);
const proposalForm = reactive({
    requested_appointment_date: "",
    requested_start_time: "",
    requested_end_time: "",
    reason: "",
});

const openProposal = (appointmentId: number): void => {
    activeProposalId.value = appointmentId;
    proposalForm.requested_appointment_date = "";
    proposalForm.requested_start_time = "";
    proposalForm.requested_end_time = "";
    proposalForm.reason = "";
};

const submitProposal = (appointmentId: number): void => {
    if (
        !proposalForm.requested_appointment_date ||
        !proposalForm.requested_start_time ||
        !proposalForm.requested_end_time ||
        proposalForm.reason.trim().length < 10
    ) {
        return;
    }

    processingId.value = appointmentId;
    router.post(route("expert.appointments.reschedule-proposals.store", { appointment: appointmentId }), {
        requested_appointment_date: proposalForm.requested_appointment_date,
        requested_start_time: proposalForm.requested_start_time,
        requested_end_time: proposalForm.requested_end_time,
        reason: proposalForm.reason.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            activeProposalId.value = null;
        },
        onFinish: () => {
            processingId.value = null;
        },
    });
};

const getStatusLabel = (status: string | undefined) => {
    const labels: Record<string, string> = {
        confirmed: "Terkonfirmasi",
        in_progress: "Sedang Berlangsung",
    };
    return labels[status || ""] || status;
};

const getStatusColor = (status: string | undefined) => {
    const colors: Record<string, string> = {
        confirmed: "bg-blue-100 text-blue-700",
        in_progress: "bg-green-100 text-green-700",
    };
    return colors[status || ""] || "bg-gray-100 text-gray-700";
};
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b">
            <h3 class="font-semibold text-gray-900">Jadwal Mendatang</h3>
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
                                :class="getStatusColor(apt.status)"
                                class="text-xs px-2 py-0.5 rounded-full"
                            >
                                {{ getStatusLabel(apt.status) }}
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
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <a
                                v-if="apt.meeting_link"
                                :href="apt.meeting_link"
                                target="_blank"
                                class="inline-flex items-center gap-1 px-3 py-1 text-xs bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"
                                    />
                                </svg>
                                Join Meeting
                            </a>
                            <a
                                v-if="apt.chat_url"
                                :href="apt.chat_url"
                                class="inline-flex items-center gap-1 px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Chat
                            </a>
                            <a
                                v-if="apt.detail_url"
                                :href="apt.detail_url"
                                class="inline-flex items-center gap-1 px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Detail
                            </a>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 px-3 py-1 text-xs border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                                @click="openProposal(apt.id)">
                                Propose Reschedule
                            </button>
                        </div>

                        <div
                            v-if="activeProposalId === apt.id"
                            class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <div class="grid gap-2 sm:grid-cols-3">
                                <input
                                    v-model="proposalForm.requested_appointment_date"
                                    type="date"
                                    class="rounded-md border-gray-300 text-xs" />
                                <input
                                    v-model="proposalForm.requested_start_time"
                                    type="time"
                                    class="rounded-md border-gray-300 text-xs" />
                                <input
                                    v-model="proposalForm.requested_end_time"
                                    type="time"
                                    class="rounded-md border-gray-300 text-xs" />
                            </div>
                            <textarea
                                v-model="proposalForm.reason"
                                rows="3"
                                minlength="10"
                                placeholder="Alasan proposal reschedule"
                                class="mt-2 w-full rounded-md border-gray-300 text-xs"></textarea>
                            <div class="mt-2 flex gap-2">
                                <button
                                    type="button"
                                    :disabled="processingId === apt.id"
                                    class="rounded-lg bg-purple-600 px-3 py-1 text-xs font-semibold text-white disabled:opacity-60"
                                    @click="submitProposal(apt.id)">
                                    {{ processingId === apt.id ? "Mengirim" : "Kirim proposal" }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600"
                                    @click="activeProposalId = null">
                                    Batal
                                </button>
                            </div>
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
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                />
            </svg>
            <p>Belum ada jadwal mendatang</p>
        </div>
    </div>
</template>
