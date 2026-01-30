<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { ref } from "vue";

interface AvailabilitySlot {
    day_of_week: number;
    day_name: string;
    is_available: boolean;
    start_time: string;
    end_time: string;
}

const props = defineProps<{
    availability: AvailabilitySlot[];
}>();

const form = useForm({
    availability: props.availability.map((slot) => ({ ...slot })),
});

const timeOptions = (() => {
    const times: string[] = [];
    for (let h = 6; h <= 23; h++) {
        times.push(`${h.toString().padStart(2, "0")}:00`);
        times.push(`${h.toString().padStart(2, "0")}:30`);
    }
    return times;
})();

const toggleDay = (index: number) => {
    form.availability[index].is_available =
        !form.availability[index].is_available;
};

const submit = () => {
    form.put(route("expert.availability.update"), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Kelola Jadwal" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Kelola Jadwal
                </h2>
                <p class="text-sm text-gray-500">
                    Atur jadwal ketersediaan Anda untuk menerima konsultasi
                </p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <!-- Flash Message -->
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-6 rounded-lg bg-green-50 border border-green-200 p-4"
                >
                    <div class="flex items-center gap-2 text-green-700">
                        <svg
                            class="w-5 h-5"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <span>{{ $page.props.flash.success }}</span>
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b bg-gray-50">
                            <h3 class="font-semibold text-gray-900">
                                Jadwal Mingguan
                            </h3>
                            <p class="text-sm text-gray-500">
                                Klik pada hari untuk mengaktifkan/menonaktifkan
                            </p>
                        </div>

                        <div class="divide-y">
                            <div
                                v-for="(slot, index) in form.availability"
                                :key="slot.day_of_week"
                                class="px-6 py-4"
                            >
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <!-- Day Toggle -->
                                    <div class="flex items-center gap-3 w-32">
                                        <button
                                            type="button"
                                            @click="toggleDay(index)"
                                            :class="[
                                                'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2',
                                                slot.is_available
                                                    ? 'bg-purple-600'
                                                    : 'bg-gray-200',
                                            ]"
                                        >
                                            <span
                                                :class="[
                                                    'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out',
                                                    slot.is_available
                                                        ? 'translate-x-5'
                                                        : 'translate-x-0',
                                                ]"
                                            />
                                        </button>
                                        <span
                                            :class="[
                                                'font-medium',
                                                slot.is_available
                                                    ? 'text-gray-900'
                                                    : 'text-gray-400',
                                            ]"
                                        >
                                            {{ slot.day_name }}
                                        </span>
                                    </div>

                                    <!-- Time Selectors -->
                                    <div
                                        v-if="slot.is_available"
                                        class="flex items-center gap-2 flex-1"
                                    >
                                        <select
                                            v-model="slot.start_time"
                                            class="block w-28 rounded-lg border-gray-300 text-sm focus:border-purple-500 focus:ring-purple-500"
                                        >
                                            <option
                                                v-for="time in timeOptions"
                                                :key="time"
                                                :value="time"
                                            >
                                                {{ time }}
                                            </option>
                                        </select>
                                        <span class="text-gray-400">-</span>
                                        <select
                                            v-model="slot.end_time"
                                            class="block w-28 rounded-lg border-gray-300 text-sm focus:border-purple-500 focus:ring-purple-500"
                                        >
                                            <option
                                                v-for="time in timeOptions"
                                                :key="time"
                                                :value="time"
                                            >
                                                {{ time }}
                                            </option>
                                        </select>
                                    </div>
                                    <div
                                        v-else
                                        class="flex-1 text-sm text-gray-400"
                                    >
                                        Tidak tersedia
                                    </div>
                                </div>

                                <!-- Error -->
                                <p
                                    v-if="
                                        form.errors[
                                            `availability.${index}.end_time`
                                        ]
                                    "
                                    class="mt-1 text-sm text-red-500"
                                >
                                    {{
                                        form.errors[
                                            `availability.${index}.end_time`
                                        ]
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="mt-6 flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-2.5 bg-purple-600 text-white font-medium rounded-lg hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 disabled:opacity-50 transition-colors"
                        >
                            {{
                                form.processing
                                    ? "Menyimpan..."
                                    : "Simpan Jadwal"
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
