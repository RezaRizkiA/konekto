<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import { reactive } from "vue";

interface DayOption {
    value: number;
    label: string;
}

interface AvailabilitySlot {
    day_of_week: number;
    start_time: string | null;
    end_time: string | null;
    is_available: boolean;
}

interface Props {
    availability: AvailabilitySlot[];
    days: DayOption[];
}

const props = defineProps<Props>();

// Initialize schedule for all days
const defaultSchedule: Record<number, AvailabilitySlot> = {};
props.days.forEach((day) => {
    const existing = props.availability.find(
        (a) => a.day_of_week === day.value,
    );
    defaultSchedule[day.value] = existing || {
        day_of_week: day.value,
        start_time: "09:00",
        end_time: "17:00",
        is_available: false,
    };
});

const schedule = reactive(defaultSchedule);

const form = useForm({
    availability: [] as AvailabilitySlot[],
});

const timeOptions = [
    "06:00",
    "07:00",
    "08:00",
    "09:00",
    "10:00",
    "11:00",
    "12:00",
    "13:00",
    "14:00",
    "15:00",
    "16:00",
    "17:00",
    "18:00",
    "19:00",
    "20:00",
    "21:00",
    "22:00",
];

const toggleDay = (dayValue: number) => {
    schedule[dayValue].is_available = !schedule[dayValue].is_available;
};

const hasSelectedDays = () => {
    return Object.values(schedule).some((s) => s.is_available);
};

const submit = () => {
    form.availability = Object.values(schedule);
    form.post(route("expert.onboarding.availability"));
};
</script>

<template>
    <GuestLayout>
        <Head title="Jadwal Ketersediaan - Step 3" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
            </div>
            <p class="text-sm text-gray-500">
                Langkah 3 dari 3: Jadwal Ketersediaan
            </p>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Atur Jadwal Ketersediaan Anda
        </h2>
        <p class="text-sm text-gray-600 mb-6">
            Pilih hari dan jam kerja Anda. Anda bisa mengubahnya kapan saja
            nanti.
        </p>

        <form @submit.prevent="submit" class="space-y-4">
            <div class="space-y-3">
                <div
                    v-for="day in days"
                    :key="day.value"
                    class="flex items-center gap-3 p-3 border rounded-lg"
                    :class="
                        schedule[day.value].is_available
                            ? 'border-purple-200 bg-purple-50'
                            : 'border-gray-100'
                    "
                >
                    <!-- Toggle -->
                    <button
                        type="button"
                        @click="toggleDay(day.value)"
                        :class="[
                            schedule[day.value].is_available
                                ? 'bg-purple-600'
                                : 'bg-gray-200',
                            'relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full transition-colors',
                        ]"
                    >
                        <span
                            :class="[
                                schedule[day.value].is_available
                                    ? 'translate-x-5'
                                    : 'translate-x-0',
                                'inline-block h-6 w-6 transform rounded-full bg-white shadow ring-0 transition',
                            ]"
                        />
                    </button>

                    <!-- Day Label -->
                    <span class="w-16 font-medium text-gray-900">{{
                        day.label
                    }}</span>

                    <!-- Time Selectors -->
                    <div
                        v-if="schedule[day.value].is_available"
                        class="flex items-center gap-2 flex-1"
                    >
                        <select
                            v-model="schedule[day.value].start_time"
                            class="rounded-md border-gray-300 text-sm py-1.5"
                        >
                            <option
                                v-for="time in timeOptions"
                                :key="time"
                                :value="time"
                            >
                                {{ time }}
                            </option>
                        </select>
                        <span class="text-gray-500">-</span>
                        <select
                            v-model="schedule[day.value].end_time"
                            class="rounded-md border-gray-300 text-sm py-1.5"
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
                    <span v-else class="text-sm text-gray-400 flex-1">
                        Tidak tersedia
                    </span>
                </div>
            </div>

            <InputError :message="form.errors.availability" />

            <!-- Hint -->
            <p class="text-xs text-gray-500 mt-2">
                💡 Tips: Pilih minimal 1 hari kerja. Klien akan booking
                berdasarkan jadwal ini.
            </p>

            <!-- Navigation -->
            <div class="flex gap-3 pt-4">
                <Link
                    :href="route('expert.onboarding.show')"
                    class="flex-1 text-center py-2 px-4 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                >
                    Kembali
                </Link>
                <PrimaryButton
                    :class="{
                        'opacity-25': form.processing || !hasSelectedDays(),
                    }"
                    :disabled="form.processing || !hasSelectedDays()"
                    class="flex-1 justify-center bg-purple-600 hover:bg-purple-700"
                >
                    Selesai
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
