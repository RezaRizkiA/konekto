<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { AvailableSlot } from "@/types";

interface CalendarDay {
  day: number;
  dateIso: string;
  isCurrentMonth: boolean;
  isPast: boolean;
  hasSlots: boolean;
}

const props = defineProps<{
  show: boolean;
  availableSlots: AvailableSlot[];
}>();

const emit = defineEmits<{
  (event: "close"): void;
  (event: "select", slot: AvailableSlot): void;
}>();

const currentDate = new Date();
const currentYear = ref<number>(currentDate.getFullYear());
const currentMonth = ref<number>(currentDate.getMonth());

const selectedDateIso = ref<string | null>(null);
const selectedSlot = ref<AvailableSlot | null>(null);

const dayNames = ["MIN", "SEN", "SEL", "RAB", "KAM", "JUM", "SAB"] as const;

const monthNames = [
  "Januari",
  "Februari",
  "Maret",
  "April",
  "Mei",
  "Juni",
  "Juli",
  "Agustus",
  "September",
  "Oktober",
  "November",
  "Desember",
] as const;

const currentMonthName = computed<string>(() => monthNames[currentMonth.value]);

const slotDateSet = computed<Set<string>>(() => {
  return new Set(props.availableSlots.map(slot => slot.dateIso));
});

const slotsBySelectedDate = computed<AvailableSlot[]>(() => {
  if (selectedDateIso.value === null) {
    return [];
  }

  return props.availableSlots.filter(
    slot => slot.dateIso === selectedDateIso.value,
  );
});

const formattedSelectedDate = computed<string>(() => {
  const slot = slotsBySelectedDate.value[0];

  if (!slot) {
    return "Pilih Tanggal";
  }

  return `${slot.day}, ${slot.date}`;
});

const daysInMonth = computed<number>(() => {
  return new Date(currentYear.value, currentMonth.value + 1, 0).getDate();
});

const firstDayOfWeek = computed<number>(() => {
  return new Date(currentYear.value, currentMonth.value, 1).getDay();
});

const toDateIso = (year: number, month: number, day: number): string => {
  const monthFormatted = String(month + 1).padStart(2, "0");
  const dayFormatted = String(day).padStart(2, "0");

  return `${year}-${monthFormatted}-${dayFormatted}`;
};

const calendarDays = computed<CalendarDay[]>(() => {
  const days: CalendarDay[] = [];
  const offset = firstDayOfWeek.value;

  const prevMonthLastDay = new Date(
    currentYear.value,
    currentMonth.value,
    0,
  ).getDate();
  const today = new Date();
  const todayStart = new Date(
    today.getFullYear(),
    today.getMonth(),
    today.getDate(),
  );

  for (let index = offset - 1; index >= 0; index--) {
    const day = prevMonthLastDay - index;

    days.push({
      day,
      dateIso: "",
      isCurrentMonth: false,
      isPast: true,
      hasSlots: false,
    });
  }

  for (let day = 1; day <= daysInMonth.value; day++) {
    const dateIso = toDateIso(currentYear.value, currentMonth.value, day);
    const calendarDate = new Date(currentYear.value, currentMonth.value, day);

    days.push({
      day,
      dateIso,
      isCurrentMonth: true,
      isPast: calendarDate < todayStart,
      hasSlots: slotDateSet.value.has(dateIso),
    });
  }

  const remaining = 42 - days.length;

  for (let day = 1; day <= remaining; day++) {
    days.push({
      day,
      dateIso: "",
      isCurrentMonth: false,
      isPast: false,
      hasSlots: false,
    });
  }

  return days;
});

const prevMonth = (): void => {
  if (currentMonth.value === 0) {
    currentMonth.value = 11;
    currentYear.value -= 1;
  } else {
    currentMonth.value -= 1;
  }

  selectedDateIso.value = null;
  selectedSlot.value = null;
};

const nextMonth = (): void => {
  if (currentMonth.value === 11) {
    currentMonth.value = 0;
    currentYear.value += 1;
  } else {
    currentMonth.value += 1;
  }

  selectedDateIso.value = null;
  selectedSlot.value = null;
};

const handleDayClick = (day: CalendarDay): void => {
  if (!day.isCurrentMonth || day.isPast || !day.hasSlots) {
    return;
  }

  selectedDateIso.value = day.dateIso;
  selectedSlot.value = null;
};

const handleSelectSlot = (slot: AvailableSlot): void => {
  if (!slot.isAvailable) {
    return;
  }

  selectedSlot.value = slot;
};

const handleContinue = (): void => {
  if (selectedSlot.value === null) {
    return;
  }

  emit("select", selectedSlot.value);
  emit("close");
};

watch(
  () => props.show,
  isShown => {
    document.body.style.overflow = isShown ? "hidden" : "";

    if (isShown) {
      const firstSlot =
        props.availableSlots.find(slot => slot.isAvailable) ??
        props.availableSlots[0] ??
        null;

      selectedDateIso.value = firstSlot?.dateIso ?? null;
      selectedSlot.value = null;

      if (firstSlot !== null) {
        const date = new Date(firstSlot.dateIso);
        currentYear.value = date.getFullYear();
        currentMonth.value = date.getMonth();
      }
    }
  },
);

onUnmounted(() => {
  document.body.style.overflow = "";
});
</script>

<template>
  <Transition
    enter-active-class="transition duration-200 ease-out"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition duration-150 ease-in"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0">
    <div
      v-if="props.show"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/40 backdrop-blur-sm"
      @click.self="emit('close')">
      <div
        class="w-full max-w-200 bg-surface-container-lowest border border-outline-variant rounded-2xl shadow-modern-lg overflow-hidden flex flex-col max-h-[90vh] md:max-h-170">
        <div
          class="px-6 py-5 border-b border-outline-variant flex justify-between items-start">
          <div>
            <h3 class="text-xl font-bold text-primary">
              Pilih Jadwal Konsultasi
            </h3>
            <p class="text-xs text-secondary mt-1">
              Menampilkan slot tersedia dan jadwal yang sudah terisi.
            </p>
          </div>

          <button
            type="button"
            class="p-1.5 rounded-lg text-secondary hover:text-primary hover:bg-surface-container transition-colors"
            @click="emit('close')">
            <Icon icon="solar:close-circle-linear" class="w-6 h-6" />
          </button>
        </div>

        <div
          class="flex-1 overflow-y-auto grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-outline-variant">
          <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
              <h4 class="text-base font-bold text-primary">
                {{ currentMonthName }} {{ currentYear }}
              </h4>

              <div class="flex items-center gap-1">
                <button
                  type="button"
                  class="p-1 rounded-lg border border-outline-variant text-secondary hover:text-primary hover:bg-surface-container transition-colors"
                  @click="prevMonth">
                  <Icon icon="solar:alt-arrow-left-linear" class="w-4 h-4" />
                </button>

                <button
                  type="button"
                  class="p-1 rounded-lg border border-outline-variant text-secondary hover:text-primary hover:bg-surface-container transition-colors"
                  @click="nextMonth">
                  <Icon icon="solar:alt-arrow-right-linear" class="w-4 h-4" />
                </button>
              </div>
            </div>

            <div class="grid grid-cols-7 gap-1 text-center">
              <span
                v-for="dayName in dayNames"
                :key="dayName"
                class="text-[10px] font-bold text-secondary py-1">
                {{ dayName }}
              </span>
            </div>

            <div class="grid grid-cols-7 gap-1">
              <button
                v-for="day in calendarDays"
                :key="`${day.dateIso}-${day.day}`"
                type="button"
                :disabled="!day.isCurrentMonth || day.isPast || !day.hasSlots"
                class="aspect-square flex flex-col items-center justify-center rounded-lg text-xs font-semibold transition-all relative"
                :class="[
                  selectedDateIso === day.dateIso
                    ? 'bg-primary text-on-primary font-bold shadow-sm'
                    : '',
                  day.isCurrentMonth &&
                  !day.isPast &&
                  day.hasSlots &&
                  selectedDateIso !== day.dateIso
                    ? 'text-on-surface hover:bg-surface-container'
                    : '',
                  !day.isCurrentMonth
                    ? 'text-outline/30 cursor-not-allowed font-normal'
                    : '',
                  day.isPast && day.isCurrentMonth
                    ? 'text-outline/40 cursor-not-allowed line-through'
                    : '',
                  day.isCurrentMonth && !day.hasSlots && !day.isPast
                    ? 'text-outline/40 cursor-not-allowed'
                    : '',
                ]"
                @click="handleDayClick(day)">
                {{ day.day }}

                <span
                  v-if="day.hasSlots"
                  class="absolute bottom-1 w-1 h-1 rounded-full"
                  :class="
                    selectedDateIso === day.dateIso
                      ? 'bg-on-primary'
                      : 'bg-primary'
                  " />
              </button>
            </div>
          </div>

          <div class="p-6 space-y-6">
            <div class="space-y-4">
              <h4 class="text-base font-bold text-primary">
                Waktu - {{ formattedSelectedDate }}
              </h4>

              <div
                v-if="selectedDateIso === null"
                class="flex flex-col items-center justify-center py-12 text-center space-y-2 text-outline">
                <Icon icon="solar:calendar-linear" class="w-8 h-8" />
                <p class="text-sm font-medium">
                  Pilih tanggal yang memiliki slot tersedia.
                </p>
              </div>

              <div
                v-else-if="slotsBySelectedDate.length === 0"
                class="flex flex-col items-center justify-center py-12 text-center space-y-2 text-outline">
                <Icon icon="solar:clock-circle-linear" class="w-8 h-8" />
                <p class="text-sm font-medium">
                  Tidak ada waktu tersedia di tanggal ini.
                </p>
              </div>

              <div v-else class="grid grid-cols-2 gap-2">
                <button
                  v-for="slot in slotsBySelectedDate"
                  :key="`${slot.dateIso}-${slot.startTime}`"
                  type="button"
                  :disabled="!slot.isAvailable"
                  class="py-2.5 rounded-lg border text-sm font-semibold text-center transition-all"
                  :class="
                    !slot.isAvailable
                      ? 'border-outline-variant bg-surface-container text-outline cursor-not-allowed opacity-70'
                      : selectedSlot?.dateIso === slot.dateIso &&
                    selectedSlot?.startTime === slot.startTime
                      ? 'border-primary bg-primary text-on-primary font-bold'
                      : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:border-primary/50'
                  "
                  @click="handleSelectSlot(slot)">
                  <span class="block">{{ slot.startTime }} - {{ slot.endTime }}</span>
                  <span
                    v-if="slot.isSoldOut"
                    class="mt-0.5 block text-[10px] font-bold uppercase tracking-wide">
                    Sold Out
                  </span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <div
          class="px-6 py-4 border-t border-outline-variant bg-surface-container-low flex justify-end gap-3 shrink-0">
          <button
            type="button"
            class="px-5 py-2.5 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm font-bold text-primary hover:bg-surface-container transition-colors"
            @click="emit('close')">
            Batal
          </button>

          <button
            type="button"
            :disabled="selectedSlot === null"
            class="px-5 py-2.5 rounded-xl bg-on-surface text-surface text-sm font-bold hover:bg-on-surface/90 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
            @click="handleContinue">
            Pilih Waktu & Lanjutkan
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>
