<script setup lang="ts">
import { computed } from "vue";
import { CalendarDays, ChevronLeft, ChevronRight } from "lucide-vue-next";
import type {
  BookingCalendarRange,
  BookingCalendarViewMode,
  BookingListItem,
} from "@/types";

const props = defineProps<{
  events: BookingListItem[];
  selectedDate: string | null;
  calendarView: BookingCalendarViewMode;
  anchorDate: string;
  calendarRange: BookingCalendarRange;
}>();

const emit = defineEmits<{
  "select-date": [date: string | null];
  "change-anchor-date": [date: string];
  "change-calendar-view": [view: BookingCalendarViewMode];
}>();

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
const calendarViewOptions: Array<{ value: BookingCalendarViewMode; label: string }> = [
  { value: "month", label: "Bulan" },
  { value: "week", label: "Minggu" },
  { value: "day", label: "Hari" },
];

const dateFromKey = (dateKey: string): Date => new Date(`${dateKey}T00:00:00`);

const formatDateKey = (date: Date): string => (
  `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`
);

const todayKey = formatDateKey(new Date());

const addDays = (dateKey: string, days: number): string => {
  const date = dateFromKey(dateKey);
  date.setDate(date.getDate() + days);

  return formatDateKey(date);
};

const addMonths = (dateKey: string, months: number): string => {
  const date = dateFromKey(dateKey);
  date.setMonth(date.getMonth() + months);

  return formatDateKey(date);
};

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

const anchor = computed<Date>(() => dateFromKey(props.anchorDate));

const titleLabel = computed<string>(() => {
  if (props.calendarView === "day") {
    return anchor.value.toLocaleDateString("id-ID", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }

  if (props.calendarView === "week") {
    const start = dateFromKey(props.calendarRange.start);
    const end = dateFromKey(props.calendarRange.end);

    return `${start.toLocaleDateString("id-ID", { day: "numeric", month: "short" })} - ${end.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" })}`;
  }

  return `${MONTH_NAMES[anchor.value.getMonth()]} ${anchor.value.getFullYear()}`;
});

interface CalendarDay {
  dateKey: string;
  dayNumber: number;
  weekdayLabel: string;
  isCurrentMonth: boolean;
  isToday: boolean;
  isSelected: boolean;
  bookings: BookingListItem[];
}

const calendarMonthWeeks = computed<CalendarDay[][]>(() => {
  const year = anchor.value.getFullYear();
  const month = anchor.value.getMonth();
  const firstDayOfMonth = new Date(year, month, 1);
  const startOffset = firstDayOfMonth.getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const daysInPrevMonth = new Date(year, month, 0).getDate();
  const days: CalendarDay[] = [];

  for (let index = startOffset - 1; index >= 0; index--) {
    const date = new Date(year, month - 1, daysInPrevMonth - index);
    const key = formatDateKey(date);
    days.push({
      dateKey: key,
      dayNumber: date.getDate(),
      weekdayLabel: DAY_NAMES[date.getDay()],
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
      weekdayLabel: DAY_NAMES[date.getDay()],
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
      weekdayLabel: DAY_NAMES[date.getDay()],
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

const calendarRangeDays = computed<CalendarDay[]>(() => {
  const start = dateFromKey(props.calendarRange.start);
  const end = dateFromKey(props.calendarRange.end);
  const days: CalendarDay[] = [];
  const cursor = new Date(start);

  while (cursor <= end) {
    const key = formatDateKey(cursor);
    days.push({
      dateKey: key,
      dayNumber: cursor.getDate(),
      weekdayLabel: DAY_NAMES[cursor.getDay()],
      isCurrentMonth: cursor.getMonth() === anchor.value.getMonth(),
      isToday: key === todayKey,
      isSelected: key === props.selectedDate,
      bookings: bookingsByDate.value[key] ?? [],
    });
    cursor.setDate(cursor.getDate() + 1);
  }

  return days;
});

const visibleDayBookings = computed<BookingListItem[]>(() => {
  if (props.calendarView === "day") {
    return bookingsByDate.value[props.anchorDate] ?? [];
  }

  if (!props.selectedDate) {
    return [];
  }

  return bookingsByDate.value[props.selectedDate] ?? [];
});

const visibleDayLabel = computed<string>(() => {
  const dateKey = props.calendarView === "day" ? props.anchorDate : props.selectedDate;

  if (!dateKey) {
    return "";
  }

  return dateFromKey(dateKey).toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  });
});

const navigate = (direction: -1 | 1): void => {
  if (props.calendarView === "month") {
    emit("change-anchor-date", addMonths(props.anchorDate, direction));
    return;
  }

  if (props.calendarView === "week") {
    emit("change-anchor-date", addDays(props.anchorDate, direction * 7));
    return;
  }

  emit("change-anchor-date", addDays(props.anchorDate, direction));
};

const goToToday = (): void => {
  emit("change-anchor-date", todayKey);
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
          aria-label="Periode sebelumnya"
          @click="navigate(-1)">
          <ChevronLeft class="h-4 w-4" />
        </button>
        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
          aria-label="Periode berikutnya"
          @click="navigate(1)">
          <ChevronRight class="h-4 w-4" />
        </button>

        <h2 class="min-w-0 px-2 text-base font-semibold text-on-surface md:text-lg">
          {{ titleLabel }}
        </h2>

        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary"
          title="Ke hari ini"
          @click="goToToday">
          <CalendarDays class="h-4 w-4" />
        </button>
      </div>

      <div class="grid grid-cols-3 overflow-hidden rounded-lg border border-outline-variant text-xs font-medium sm:text-sm">
        <button
          v-for="option in calendarViewOptions"
          :key="option.value"
          type="button"
          :class="[
            'border-l border-outline-variant px-4 py-2 transition-colors first:border-l-0',
            props.calendarView === option.value
              ? 'bg-primary text-on-primary'
              : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-low',
          ]"
          @click="emit('change-calendar-view', option.value)">
          {{ option.label }}
        </button>
      </div>
    </header>

    <template v-if="props.calendarView === 'month'">
      <div class="grid grid-cols-7 border-b border-outline-variant bg-surface-container-low">
        <div
          v-for="name in DAY_NAMES"
          :key="name"
          class="py-2.5 text-center text-xs font-medium uppercase tracking-wider text-on-surface-variant">
          {{ name }}
        </div>
      </div>

      <div class="divide-y divide-outline-variant">
        <div
          v-for="(week, weekIndex) in calendarMonthWeeks"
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
                  ? 'bg-primary font-medium text-on-primary'
                  : day.isSelected
                    ? 'bg-primary/15 font-medium text-primary'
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
                    class="text-[8px] font-medium leading-none text-primary">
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
      v-else-if="props.calendarView === 'week'"
      class="grid gap-3 p-4 md:grid-cols-7">
      <button
        v-for="day in calendarRangeDays"
        :key="day.dateKey"
        type="button"
        :class="[
          'min-h-36 rounded-lg border border-outline-variant bg-surface-container-low p-3 text-left transition-colors hover:border-primary',
          day.isSelected ? 'border-primary bg-primary/5' : '',
        ]"
        @click="selectDate(day)">
        <p class="text-xs font-medium uppercase tracking-wider text-on-surface-variant">
          {{ day.weekdayLabel }}
        </p>
        <p
          :class="[
            'mt-1 flex h-8 w-8 items-center justify-center rounded-lg text-sm font-medium',
            day.isToday ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest text-on-surface',
          ]">
          {{ day.dayNumber }}
        </p>

        <div class="mt-3 space-y-1">
          <p
            v-for="booking in day.bookings.slice(0, 3)"
            :key="booking.id"
            class="truncate rounded bg-primary/10 px-2 py-1 text-xs font-medium text-primary">
            {{ booking.timeRange }}
          </p>
          <p
            v-if="day.bookings.length > 3"
            class="text-xs font-medium text-on-surface-variant">
            +{{ day.bookings.length - 3 }} booking
          </p>
        </div>
      </button>
    </div>

    <div
      v-else
      class="p-5">
      <p class="text-sm font-medium text-on-surface">{{ visibleDayLabel }}</p>

      <div
        v-if="visibleDayBookings.length > 0"
        class="mt-4 space-y-2">
        <article
          v-for="booking in visibleDayBookings"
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
              class="text-sm font-medium text-primary">
              {{ (booking.expert.name ?? "K").charAt(0).toUpperCase() }}
            </span>
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-on-surface">{{ booking.title }}</p>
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
  </section>
</template>
