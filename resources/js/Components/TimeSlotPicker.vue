<script setup lang="ts">
import { ref, computed } from "vue";

interface TimeSlot {
    start: string;
    end: string;
}

interface DaySlot {
    date: string;
    day_name: string;
    day_short: string;
    date_formatted: string;
    is_today: boolean;
    slots: TimeSlot[];
}

const props = defineProps<{
    availability: DaySlot[];
}>();

const emit = defineEmits<{
    select: [date: string, time: string];
}>();

const selectedDate = ref<string | null>(null);
const selectedTime = ref<string | null>(null);

const currentDateSlots = computed(() => {
    if (!selectedDate.value) return [];
    const day = props.availability.find((d) => d.date === selectedDate.value);
    return day?.slots || [];
});

const selectDate = (date: string) => {
    selectedDate.value = date;
    selectedTime.value = null;
};

const selectTime = (time: string) => {
    selectedTime.value = time;
    if (selectedDate.value) {
        emit("select", selectedDate.value, time);
    }
};

// Auto-select first available date
if (props.availability.length > 0 && !selectedDate.value) {
    selectedDate.value = props.availability[0].date;
}
</script>

<template>
    <div>
        <!-- Date Picker -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2"
                >Pilih Tanggal</label
            >
            <div class="flex gap-2 overflow-x-auto pb-2">
                <button
                    v-for="day in availability"
                    :key="day.date"
                    @click="selectDate(day.date)"
                    :class="[
                        selectedDate === day.date
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'bg-white text-gray-700 border-gray-200 hover:border-indigo-300',
                        'shrink-0 flex flex-col items-center px-3 py-2 rounded-lg border transition-colors min-w-[70px]',
                    ]"
                >
                    <span class="text-xs opacity-80">{{ day.day_short }}</span>
                    <span class="font-semibold">{{ day.date_formatted }}</span>
                    <span
                        v-if="day.is_today"
                        class="text-[10px] mt-0.5"
                        :class="
                            selectedDate === day.date
                                ? 'text-indigo-200'
                                : 'text-indigo-600'
                        "
                        >Hari ini</span
                    >
                </button>
            </div>
            <p
                v-if="availability.length === 0"
                class="text-sm text-gray-500 text-center py-4"
            >
                Tidak ada jadwal tersedia dalam 14 hari ke depan
            </p>
        </div>

        <!-- Time Picker -->
        <div v-if="selectedDate && currentDateSlots.length > 0">
            <label class="block text-sm font-medium text-gray-700 mb-2"
                >Pilih Jam</label
            >
            <div class="grid grid-cols-3 gap-2">
                <button
                    v-for="slot in currentDateSlots"
                    :key="slot.start"
                    @click="selectTime(slot.start)"
                    :class="[
                        selectedTime === slot.start
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'bg-white text-gray-700 border-gray-200 hover:border-indigo-300',
                        'py-2 px-3 rounded-lg border text-sm font-medium transition-colors',
                    ]"
                >
                    {{ slot.start }}
                </button>
            </div>
        </div>

        <p
            v-if="selectedDate && currentDateSlots.length === 0"
            class="text-sm text-gray-500 text-center py-4"
        >
            Tidak ada slot tersedia pada tanggal ini
        </p>
    </div>
</template>
