<script setup lang="ts">
import { computed, watch, ref } from "vue";
import { CalendarDays, ChevronLeft, ChevronRight } from "lucide-vue-next";
import type { BookingListItem } from "@/types";

const props = defineProps<{
  events: BookingListItem[];
  selectedDate: string | null;
  calendarMonth: string;
}>();

const emit = defineEmits<{
  "select-date": [date: string | null];
  "change-month": [month: string];
}>();

const today = new Date();
const viewMode = ref<"month" | "day">("month");
const currentMonth = ref<number>(today.getMonth());
const currentYear = ref<number>(today.getFullYear());

const MONTH_NAMES = [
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
];

const DAY_NAMES = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

const formatDateKey = (date: Date): string => (
  `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`
);

const formatMonthKey = (year: number, month: number): string => (
  `${year}-${String(month + 1).padStart(2, "0")}`
);

const syncMonthFromProp = (): void => {
  const [year, month] = props.calendarMonth.split("-").map(Number);

  if (!year || !month) {
    return;
  }

  currentYear.value = year;
  currentMonth.value = month - 1;
};

watch(() => props.calendarMonth, syncMonthFromProp, { immediate: true });

const todayKey = formatDateKey(today);

const currentMonthLabel = computed<string>(() => (
  `${MONTH_NAMES[currentMonth.value]} ${currentYear.value}`
));

const bookingsByDate = computed<Record<string, BookingListItem[]>>(() => {
  const map: Record<string, BookingListItem[]> = {};

  for (const booking of props.events) {
    if (!booking.appointmentDate) {
      continue;
    }

    if (!map[booking.appointmentDate]) {
      map[booking.appointmentDate] = [];
    }

    map[booking.appointmentDate].push(booking);
  }

  return map;
});

interface CalendarDay {
  dateKey: string;
  dayNumber: number;
  isCurrentMonth: boolean;
  isToday: boolean;
  isSelected: boolean;
  bookings: BookingListItem[];
}

const calendarWeeks = computed<CalendarDay[][]>(() => {
  const year = currentYear.value;
  const month = currentMonth.value;
  const firstDayOfMonth = new Date(year, month, 1);
  const startOffset = firstDayOfMonth.getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const daysInPrevMonth = new Date(year, month, 0).getDate();
  const days: CalendarDay[] = [];

  for (let i = startOffset - 1; i >= 0; i--) {
    const date = new Date(year, month - 1, daysInPrevMonth - i);
    const key = formatDateKey(date);
    days.push({
      dateKey: key,
      dayNumber: date.getDate(),
      isCurrentMonth: false,
      isToday: key === todayKey,
      isSelected: key === props.selectedDate,
      bookings: bookingsByDate.value[key] ?? [],
    });
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const date = new Date(year, month, day);
    const key = formatDateKey(date);
    days.push({
      dateKey: key,
      dayNumber: day,
      isCurrentMonth: true,
      isToday: key === todayKey,
      isSelected: key === props.selectedDate,
      bookings: bookingsByDate.value[key] ?? [],
    });
  }

  const remaining = 42 - days.length;
  for (let day = 1; day <= remaining; day++) {
    const date = new Date(year, month + 1, day);
    const key = formatDateKey(date);
    days.push({
      dateKey: key,
      dayNumber: day,
      isCurrentMonth: false,
      isToday: key === todayKey,
      isSelected: key === props.selectedDate,
      bookings: bookingsByDate.value[key] ?? [],
    });
  }

  const weeks: CalendarDay[][] = [];
  for (let index = 0; index < days.length; index += 7) {
    weeks.push(days.slice(index, index + 7));
  }

  return weeks;
});

const selectedDateLabel = computed<string>(() => {
  if (!props.selectedDate) {
    return "";
  }

  return new Date(`${props.selectedDate}T00:00:00`).toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  });
});

const selectedDateBookings = computed<BookingListItem[]>(() => (
  props.selectedDate ? bookingsByDate.value[props.selectedDate] ?? [] : []
));

const emitMonth = (year: number, month: number): void => {
  currentYear.value = year;
  currentMonth.value = month;
  emit("change-month", formatMonthKey(year, month));
};

const prevMonth = (): void => {
  if (currentMonth.value === 0) {
    emitMonth(currentYear.value - 1, 11);
    return;
  }

  emitMonth(currentYear.value, currentMonth.value - 1);
};

const nextMonth = (): void => {
  if (currentMonth.value === 11) {
    emitMonth(currentYear.value + 1, 0);
    return;
  }

  emitMonth(currentYear.value, currentMonth.value + 1);
};

const goToToday = (): void => {
  emitMonth(today.getFullYear(), today.getMonth());
  emit("select-date", todayKey);
};

const selectDate = (day: CalendarDay): void => {
  emit("select-date", props.selectedDate === day.dateKey ? null : day.dateKey);
};
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <header class="flex flex-col gap-3 border-b border-outline-variant px-5 py-4 md:flex-row md:items-center md:justify-between">
      <div class="flex min-w-0 items-center gap-2">
        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
          aria-label="Bulan sebelumnya"
          @click="prevMonth">
          <ChevronLeft class="h-4 w-4" />
        </button>
        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
          aria-label="Bulan berikutnya"
          @click="nextMonth">
          <ChevronRight class="h-4 w-4" />
        </button>

        <h2 class="min-w-0 px-2 text-lg font-semibold text-on-surface">
          {{ currentMonthLabel }}
        </h2>

        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
          title="Ke hari ini"
          @click="goToToday">
          <CalendarDays class="h-4 w-4" />
        </button>
      </div>

      <div class="grid grid-cols-2 overflow-hidden rounded-lg border border-outline-variant text-sm font-medium">
        <button
          type="button"
          :class="[
            'px-4 py-2 transition-colors',
            viewMode === 'day'
              ? 'bg-primary text-on-primary'
              : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-low',
          ]"
          @click="viewMode = 'day'">
          Hari
        </button>
        <button
          type="button"
          :class="[
            'border-l border-outline-variant px-4 py-2 transition-colors',
            viewMode === 'month'
              ? 'bg-primary text-on-primary'
              : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-low',
          ]"
          @click="viewMode = 'month'">
          Bulan
        </button>
      </div>
    </header>

    <template v-if="viewMode === 'month'">
      <div class="grid grid-cols-7 border-b border-outline-variant bg-surface-container-low">
        <div
          v-for="name in DAY_NAMES"
          :key="name"
          class="py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          {{ name }}
        </div>
      </div>

      <div class="divide-y divide-outline-variant">
        <div
          v-for="(week, weekIndex) in calendarWeeks"
          :key="weekIndex"
          class="grid grid-cols-7 divide-x divide-outline-variant">
          <button
            v-for="day in week"
            :key="day.dateKey"
            type="button"
            :class="[
              'min-h-[6rem] p-2 text-left transition-colors hover:bg-surface-container-low',
              day.isSelected && day.isCurrentMonth ? 'bg-primary/5' : '',
              !day.isCurrentMonth ? 'text-on-surface-variant opacity-60' : 'text-on-surface',
            ]"
            @click="selectDate(day)">
            <span
              :class="[
                'flex h-6 w-6 items-center justify-center rounded-full text-xs',
                day.isToday
                  ? 'bg-primary font-semibold text-on-primary'
                  : day.isSelected
                    ? 'bg-primary/15 font-semibold text-primary'
                    : 'font-medium',
              ]">
              {{ day.dayNumber }}
            </span>

            <div class="mt-2 space-y-1">
              <div
                v-for="booking in day.bookings.slice(0, 2)"
                :key="booking.id"
                class="flex min-w-0 items-center gap-1 rounded bg-primary/10 px-1.5 py-1 text-primary">
                <div class="flex h-4 w-4 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/20">
                  <img
                    v-if="booking.expert.avatar"
                    :src="booking.expert.avatar"
                    :alt="booking.expert.name ?? ''"
                    class="h-full w-full object-cover" />
                  <span
                    v-else
                    class="text-[8px] font-semibold leading-none text-primary">
                    {{ (booking.expert.name ?? "K").charAt(0).toUpperCase() }}
                  </span>
                </div>
                <span class="truncate text-[10px] font-medium">{{ booking.timeRange }}</span>
              </div>

              <div
                v-if="day.bookings.length > 2"
                class="rounded bg-primary/10 px-1.5 py-1 text-center text-[10px] font-medium text-primary">
                +{{ day.bookings.length - 2 }} booking
              </div>
            </div>
          </button>
        </div>
      </div>
    </template>

    <div
      v-else
      class="p-5">
      <div v-if="props.selectedDate">
        <p class="text-sm font-semibold text-on-surface">{{ selectedDateLabel }}</p>

        <div
          v-if="selectedDateBookings.length > 0"
          class="mt-4 space-y-2">
          <article
            v-for="booking in selectedDateBookings"
            :key="booking.id"
            class="flex items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full border border-outline-variant bg-surface-container">
              <img
                v-if="booking.expert.avatar"
                :src="booking.expert.avatar"
                :alt="booking.expert.name ?? ''"
                class="h-full w-full object-cover" />
              <span
                v-else
                class="text-sm font-semibold text-primary">
                {{ (booking.expert.name ?? "K").charAt(0).toUpperCase() }}
              </span>
            </div>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold text-on-surface">{{ booking.title }}</p>
              <p class="text-xs text-on-surface-variant">{{ booking.timeRange }} - {{ booking.expert.name }}</p>
            </div>
          </article>
        </div>

        <p
          v-else
          class="py-8 text-center text-sm text-on-surface-variant">
          Tidak ada booking pada tanggal ini.
        </p>
      </div>

      <div
        v-else
        class="py-10 text-center">
        <CalendarDays class="mx-auto mb-3 h-8 w-8 text-on-surface-variant opacity-40" />
        <p class="text-sm text-on-surface-variant">
          Pilih tanggal pada tampilan bulan untuk melihat booking harian.
        </p>
      </div>
    </div>
  </section>
</template>
