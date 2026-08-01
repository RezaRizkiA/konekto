<script setup lang="ts">
import { computed, ref } from "vue";
import { Icon } from "@iconify/vue";

const props = defineProps<{
  startDate: string | null;
  endDate: string | null;
  isOpen: boolean;
}>();

const emit = defineEmits<{
  "update:startDate": [value: string | null];
  "update:endDate": [value: string | null];
  toggle: [];
  clear: [];
}>();

const dayHeaders = ["S", "M", "T", "W", "T", "F", "S"];

interface CalendarDay {
  dateStr: string;
  dayNum: number;
  isCurrentMonth: boolean;
  isPast: boolean;
}

const currentViewDate = ref<Date>(new Date());

const month1Date = computed(
  () =>
    new Date(
      currentViewDate.value.getFullYear(),
      currentViewDate.value.getMonth(),
      1,
    ),
);
const month2Date = computed(
  () =>
    new Date(
      currentViewDate.value.getFullYear(),
      currentViewDate.value.getMonth() + 1,
      1,
    ),
);

const month1Title = computed(() =>
  month1Date.value.toLocaleDateString("id-ID", {
    month: "long",
    year: "numeric",
  }),
);
const month2Title = computed(() =>
  month2Date.value.toLocaleDateString("id-ID", {
    month: "long",
    year: "numeric",
  }),
);

const isPrevMonthDisabled = computed(() => {
  const today = new Date();
  return (
    currentViewDate.value.getFullYear() < today.getFullYear() ||
    (currentViewDate.value.getFullYear() === today.getFullYear() &&
      currentViewDate.value.getMonth() <= today.getMonth())
  );
});

const buildMonthDays = (date: Date): CalendarDay[] => {
  const year = date.getFullYear();
  const month = date.getMonth();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const firstDayOfWeek = new Date(year, month, 1).getDay();
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  const days: CalendarDay[] = [];

  for (let i = 0; i < firstDayOfWeek; i++) {
    days.push({
      dateStr: "",
      dayNum: 0,
      isCurrentMonth: false,
      isPast: false,
    });
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const mStr = String(month + 1).padStart(2, "0");
    const dStr = String(d).padStart(2, "0");
    const dateStr = `${year}-${mStr}-${dStr}`;

    const dateObj = new Date(year, month, d);
    dateObj.setHours(0, 0, 0, 0);

    days.push({
      dateStr,
      dayNum: d,
      isCurrentMonth: true,
      isPast: dateObj < today,
    });
  }

  return days;
};

const month1Days = computed(() => buildMonthDays(month1Date.value));
const month2Days = computed(() => buildMonthDays(month2Date.value));

const hasSelectedDate = computed(() => Boolean(props.startDate));

const formatShortDateLabel = (dateStr: string): string => {
  const parts = dateStr.split("-");
  if (parts.length !== 3) return dateStr;
  const year = parseInt(parts[0], 10);
  const month = parseInt(parts[1], 10) - 1;
  const day = parseInt(parts[2], 10);
  const d = new Date(year, month, day);

  const today = new Date();
  if (
    d.getFullYear() === today.getFullYear() &&
    d.getMonth() === today.getMonth() &&
    d.getDate() === today.getDate()
  ) {
    return "Today";
  }

  return d.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: d.getFullYear() !== today.getFullYear() ? "numeric" : undefined,
  });
};

const dateDisplayLabel = computed(() => {
  if (!props.startDate) return "Select Date";
  if (props.startDate && !props.endDate) {
    return formatShortDateLabel(props.startDate);
  }
  if (props.startDate && props.endDate) {
    const startStr = formatShortDateLabel(props.startDate);
    const endStr = formatShortDateLabel(props.endDate);
    return `${startStr} - ${endStr}`;
  }
  return "Select Date";
});

const prevMonth = (): void => {
  currentViewDate.value = new Date(
    currentViewDate.value.getFullYear(),
    currentViewDate.value.getMonth() - 1,
    1,
  );
};

const nextMonth = (): void => {
  currentViewDate.value = new Date(
    currentViewDate.value.getFullYear(),
    currentViewDate.value.getMonth() + 1,
    1,
  );
};

const handleDateClick = (dateStr: string): void => {
  if (!props.startDate || (props.startDate && props.endDate)) {
    emit("update:startDate", dateStr);
    emit("update:endDate", null);
  } else {
    if (dateStr < props.startDate) {
      emit("update:endDate", props.startDate);
      emit("update:startDate", dateStr);
    } else {
      emit("update:endDate", dateStr);
    }
  }
};

const getDayClasses = (day: CalendarDay): string => {
  if (!day.isCurrentMonth || !day.dateStr) {
    return "";
  }

  if (day.isPast) {
    return "text-muted/30 opacity-40 cursor-not-allowed";
  }

  const isStart = day.dateStr === props.startDate;
  const isEnd = day.dateStr === props.endDate;
  const isInRange =
    props.startDate &&
    props.endDate &&
    day.dateStr > props.startDate &&
    day.dateStr < props.endDate;

  if (isStart || isEnd) {
    return "bg-ink-active text-canvas rounded-full font-bold shadow-sm";
  }

  if (isInRange) {
    return "bg-surface-container-high text-ink font-semibold rounded-lg";
  }

  return "text-ink hover:bg-surface-container-high rounded-full cursor-pointer";
};

const handleClear = (e: Event): void => {
  e.stopPropagation();
  emit("update:startDate", null);
  emit("update:endDate", null);
  emit("clear");
};
</script>

<template>
  <button
    type="button"
    @click="emit('toggle')"
    :class="isOpen ? 'bg-surface-soft' : ''"
    class="w-full md:w-56 md:h-full flex items-center justify-between gap-2 px-4 md:px-lg py-2 md:py-0 cursor-pointer hover:bg-surface-soft transition-colors duration-200 group">
    <div class="flex items-center gap-sm min-w-0">
      <Icon
        icon="lucide:calendar"
        class="text-xl shrink-0 transition-colors duration-200"
        :class="
          hasSelectedDate || isOpen
            ? 'text-ink-active font-medium'
            : 'text-muted'
        " />
      <span
        class="text-sm md:text-base font-body-md truncate transition-colors duration-200"
        :class="
          hasSelectedDate || isOpen
            ? 'text-ink-active font-medium'
            : 'text-muted/80'
        ">
        {{ dateDisplayLabel }}
      </span>
    </div>

    <div class="flex items-center shrink-0 ml-2">
      <button
        v-if="hasSelectedDate"
        type="button"
        @click.stop="handleClear"
        class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 shrink-0"
        title="Clear date">
        <Icon icon="lucide:x" class="text-muted text-sm" />
      </button>
      <Icon v-else icon="lucide:chevron-down" class="text-muted text-sm" />
    </div>
  </button>

  <div
    v-if="isOpen"
    class="absolute top-full left-0 right-0 mt-3 bg-canvas rounded-lg border-2 border-hairline z-50 p-6 w-full cursor-default"
    @click.stop>
    <div class="flex flex-col md:flex-row gap-8 w-full">
      <div class="flex-1 w-full min-w-0">
        <div class="flex items-center justify-between mb-4">
          <button
            type="button"
            @click="prevMonth"
            :disabled="isPrevMonthDisabled"
            class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 border border-hairline disabled:opacity-50 disabled:cursor-not-allowed"
            title="Previous month">
            <Icon icon="lucide:chevron-left" class="text-ink text-lg" />
          </button>
          <span
            class="font-medium text-ink text-base md:text-lg capitalize">
            {{ month1Title }}
          </span>
          <div class="w-10"></div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 text-center mb-2">
          <span
            v-for="h in dayHeaders"
            :key="h"
            class="text-xs font-bold text-muted uppercase">
            {{ h }}
          </span>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center">
          <div
            v-for="(day, idx) in month1Days"
            :key="idx"
            class="h-9 flex items-center justify-center">
            <button
              v-if="day.isCurrentMonth"
              type="button"
              :disabled="day.isPast"
              @click="handleDateClick(day.dateStr)"
              class="w-8 h-8 flex items-center justify-center text-sm font-medium transition-all"
              :class="getDayClasses(day)">
              {{ day.dayNum }}
            </button>
          </div>
        </div>
      </div>

      <div class="flex-1 w-full min-w-0">
        <div class="flex items-center justify-between mb-4">
          <div class="w-8 hidden md:block"></div>
          <span
            class="font-medium text-ink text-base md:text-lg capitalize">
            {{ month2Title }}
          </span>
          <button
            type="button"
            @click="nextMonth"
            class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 border border-hairline"
            title="Next month">
            <Icon icon="lucide:chevron-right" class="text-ink text-lg" />
          </button>
        </div>

        <div class="grid grid-cols-7 gap-1.5 text-center mb-2">
          <span
            v-for="h in dayHeaders"
            :key="h"
            class="text-xs font-bold text-muted uppercase">
            {{ h }}
          </span>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center">
          <div
            v-for="(day, idx) in month2Days"
            :key="idx"
            class="h-9 flex items-center justify-center">
            <button
              v-if="day.isCurrentMonth"
              type="button"
              :disabled="day.isPast"
              @click="handleDateClick(day.dateStr)"
              class="w-8 h-8 flex items-center justify-center text-sm font-medium transition-all"
              :class="getDayClasses(day)">
              {{ day.dayNum }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
