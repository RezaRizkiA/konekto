<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption } from "@/types";

const props = withDefaults(
  defineProps<{
    initialSearch?: string;
    initialCategory?: string;
    initialAvailable?: string | null;
    categories?: CategoryFilterOption[];
  }>(),
  {
    initialSearch: "",
    initialCategory: "all",
    initialAvailable: null,
    categories: () => [],
  }
);

const emit = defineEmits<{
  (event: "search", filters: { search: string; category: string; available: string | null }): void;
}>();

const dayHeaders = ["Min", "Sn", "Sl", "Rb", "Km", "Jm", "Sb"];

interface CalendarDay {
  dateStr: string;
  dayNum: number;
  isCurrentMonth: boolean;
  isPast: boolean;
}

const parseInitialDates = (val?: string | null): { start: string | null; end: string | null } => {
  if (!val) return { start: null, end: null };
  if (val === "today") {
    const todayStr = new Date().toISOString().substring(0, 10);
    return { start: todayStr, end: null };
  }
  if (val.includes(",")) {
    const [start, end] = val.split(",");
    return { start: start.trim(), end: end.trim() };
  }
  return { start: val.trim(), end: null };
};

const initialDates = parseInitialDates(props.initialAvailable);
const searchQuery = ref<string>(props.initialSearch);
const selectedCategory = ref<string>(props.initialCategory);
const selectedStartDate = ref<string | null>(initialDates.start);
const selectedEndDate = ref<string | null>(initialDates.end);
const isDatePickerOpen = ref<boolean>(false);
const currentViewDate = ref<Date>(new Date());
const searchFormRef = ref<HTMLElement | null>(null);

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
    return "Hari Ini";
  }

  return d.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: d.getFullYear() !== today.getFullYear() ? "numeric" : undefined,
  });
};

const dateDisplayLabel = computed(() => {
  if (!selectedStartDate.value) return "Pilih Tanggal";
  if (selectedStartDate.value && !selectedEndDate.value) {
    return formatShortDateLabel(selectedStartDate.value);
  }
  if (selectedStartDate.value && selectedEndDate.value) {
    const startStr = formatShortDateLabel(selectedStartDate.value);
    const endStr = formatShortDateLabel(selectedEndDate.value);
    return `${startStr} - ${endStr}`;
  }
  return "Pilih Tanggal";
});

const hasSelectedDate = computed(() => Boolean(selectedStartDate.value));

const month1Date = computed(() => new Date(currentViewDate.value.getFullYear(), currentViewDate.value.getMonth(), 1));
const month2Date = computed(() => new Date(currentViewDate.value.getFullYear(), currentViewDate.value.getMonth() + 1, 1));

const month1Title = computed(() =>
  month1Date.value.toLocaleDateString("id-ID", { month: "long", year: "numeric" })
);
const month2Title = computed(() =>
  month2Date.value.toLocaleDateString("id-ID", { month: "long", year: "numeric" })
);

const buildMonthDays = (baseDate: Date): CalendarDay[] => {
  const year = baseDate.getFullYear();
  const month = baseDate.getMonth();
  const firstDayIndex = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  const days: CalendarDay[] = [];

  for (let i = 0; i < firstDayIndex; i++) {
    days.push({
      dateStr: "",
      dayNum: 0,
      isCurrentMonth: false,
      isPast: true,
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

const prevMonth = (): void => {
  currentViewDate.value = new Date(
    currentViewDate.value.getFullYear(),
    currentViewDate.value.getMonth() - 1,
    1
  );
};

const nextMonth = (): void => {
  currentViewDate.value = new Date(
    currentViewDate.value.getFullYear(),
    currentViewDate.value.getMonth() + 1,
    1
  );
};

const handleDateClick = (dateStr: string): void => {
  if (!selectedStartDate.value || (selectedStartDate.value && selectedEndDate.value)) {
    selectedStartDate.value = dateStr;
    selectedEndDate.value = null;
  } else if (selectedStartDate.value && !selectedEndDate.value) {
    if (dateStr < selectedStartDate.value) {
      selectedStartDate.value = dateStr;
      selectedEndDate.value = null;
    } else if (dateStr === selectedStartDate.value) {
      // Keep single date
      isDatePickerOpen.value = false;
    } else {
      selectedEndDate.value = dateStr;
      isDatePickerOpen.value = false;
    }
  }
};

const getDayClasses = (day: CalendarDay): string => {
  if (day.isPast) {
    return "text-muted/30 opacity-40 cursor-not-allowed";
  }

  const isStart = day.dateStr === selectedStartDate.value;
  const isEnd = day.dateStr === selectedEndDate.value;
  const isInRange =
    selectedStartDate.value &&
    selectedEndDate.value &&
    day.dateStr > selectedStartDate.value &&
    day.dateStr < selectedEndDate.value;

  if (isStart || isEnd) {
    return "bg-ink-active text-white rounded-full font-bold shadow-sm";
  }

  if (isInRange) {
    return "bg-surface-container-high text-ink font-semibold rounded-lg";
  }

  return "text-ink hover:bg-surface-container-high rounded-full cursor-pointer";
};

const toggleDatePicker = (): void => {
  isDatePickerOpen.value = !isDatePickerOpen.value;
};

const clearDate = (e?: Event): void => {
  if (e) {
    e.stopPropagation();
  }
  selectedStartDate.value = null;
  selectedEndDate.value = null;
};

const handleClickOutside = (event: MouseEvent): void => {
  if (searchFormRef.value && !searchFormRef.value.contains(event.target as Node)) {
    isDatePickerOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener("click", handleClickOutside);
});

watch(
  () => [props.initialSearch, props.initialCategory, props.initialAvailable],
  ([newSearch, newCategory, newAvailable]) => {
    searchQuery.value = (newSearch as string) ?? "";
    selectedCategory.value = (newCategory as string) ?? "all";
    const dates = parseInitialDates(newAvailable as string | null);
    selectedStartDate.value = dates.start;
    selectedEndDate.value = dates.end;
  }
);

const submitSearch = (): void => {
  isDatePickerOpen.value = false;
  let availableStr: string | null = null;

  if (selectedStartDate.value && selectedEndDate.value) {
    availableStr = `${selectedStartDate.value},${selectedEndDate.value}`;
  } else if (selectedStartDate.value) {
    const todayStr = new Date().toISOString().substring(0, 10);
    availableStr = selectedStartDate.value === todayStr ? "today" : selectedStartDate.value;
  }

  emit("search", {
    search: searchQuery.value.trim(),
    category: selectedCategory.value,
    available: availableStr,
  });
};
</script>

<template>
  <!-- Hero & Smart Search -->
  <section class="bg-white py-section border-b border-hairline">
    <div class="app-container px-6 lg:px-16">
      <div class="max-w-3xl mb-8">
        <h1 class="font-display-xl text-display-xl mb-sm leading-tight">
          Temukan profesional pilihan Anda. <br>
          <span class="text-primary font-bold">Cari, pesan jadwal, dan kelola sesi pertemuan instan dalam beberapa klik.</span>
        </h1>
      </div>
      <div class="relative max-w-full mb-8">
        <form 
          ref="searchFormRef"
          id="hero-search-form"
          @submit.prevent="submitSearch" 
          class="flex flex-col md:flex-row items-center bg-white rounded-2xl md:rounded-full shadow-modern-md border border-hairline p-1.5 md:h-16 gap-2 md:gap-0 relative"
        >
          <!-- Keyword Input -->
          <div class="flex-1 w-full flex items-center gap-sm px-4 md:px-lg py-2 md:py-0">
            <Icon 
              icon="lucide:search" 
              class="text-xl shrink-0 transition-colors" 
              :class="searchQuery.trim() ? 'text-ink-active font-bold' : 'text-muted'" 
            />
            <input 
              v-model="searchQuery" 
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md placeholder:text-muted/60 p-0 outline-none transition-colors" 
              :class="searchQuery.trim() ? 'text-ink-active font-bold' : 'text-muted/80'"
              placeholder="Keahlian atau masalah bisnis (e.g. Scaling, Audit)" 
              type="text"
            />
          </div>
          
          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>
          
          <!-- Date Picker Trigger Button -->
          <div class="w-full md:w-56">
            <div 
              @click="toggleDatePicker"
              class="w-full flex items-center justify-between gap-2 px-4 md:px-lg py-2 md:py-0 cursor-pointer group"
            >
              <div class="flex items-center gap-sm min-w-0">
                <Icon 
                  icon="lucide:calendar" 
                  class="text-xl shrink-0 transition-colors" 
                  :class="hasSelectedDate ? 'text-ink-active font-bold' : 'text-muted'" 
                />
                <span 
                  class="text-sm md:text-base font-body-md truncate transition-colors" 
                  :class="hasSelectedDate ? 'text-ink-active font-bold' : 'text-muted/80'"
                >
                  {{ dateDisplayLabel }}
                </span>
              </div>

              <!-- Right Icon: Clear button if date selected -->
              <button 
                v-if="hasSelectedDate" 
                type="button" 
                @click.stop.prevent="clearDate" 
                class="w-6 h-6 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors shrink-0"
                title="Hapus tanggal"
              >
                <Icon icon="lucide:x" class="text-muted text-sm" />
              </button>
            </div>
          </div>
          
          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>
          
          <!-- Category Selector Dropdown -->
          <div class="w-full md:w-48 flex items-center gap-sm px-4 md:px-lg py-2 md:py-0 relative">
            <Icon 
              icon="lucide:layout-grid" 
              class="text-xl shrink-0 transition-colors" 
              :class="selectedCategory !== 'all' ? 'text-ink-active font-bold' : 'text-muted'" 
            />
            <select 
              v-model="selectedCategory" 
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md p-0 outline-none cursor-pointer appearance-none bg-none transition-colors"
              :class="selectedCategory !== 'all' ? 'text-ink-active font-bold' : 'text-muted/80'"
            >
              <option value="all">Pilih Kategori</option>
              <option 
                v-for="cat in props.categories" 
                :key="cat.slug" 
                :value="cat.slug"
              >
                {{ cat.label }}
              </option>
            </select>
          </div>
          
          <!-- Search button -->
          <button 
            type="submit" 
            class="w-full md:w-auto bg-ink-active text-on-primary px-xl h-12 md:h-full rounded-xl md:rounded-full font-button text-button hover:bg-primary transition-all active:scale-95 flex items-center justify-center shrink-0"
          >
            Cari
          </button>

          <!-- Full-Width Custom Dual-Month Calendar Overlay Container -->
          <div 
            v-if="isDatePickerOpen" 
            class="absolute top-full left-0 right-0 mt-3 bg-white rounded-2xl shadow-2xl border border-hairline z-50 p-6 w-full cursor-default"
            @click.stop
          >
            <div class="flex flex-col md:flex-row gap-8 w-full">
              <!-- Month 1 Column (Left 50%) -->
              <div class="flex-1 w-full min-w-0">
                <!-- Month 1 Header -->
                <div class="flex items-center justify-between mb-4">
                  <button 
                    type="button" 
                    @click="prevMonth"
                    class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors"
                    title="Bulan sebelumnya"
                  >
                    <Icon icon="lucide:chevron-left" class="text-ink text-lg" />
                  </button>
                  <span class="font-bold text-ink text-base md:text-lg capitalize">
                    {{ month1Title }}
                  </span>
                  <div class="w-8 md:hidden"></div>
                </div>

                <!-- Month 1 Days Header -->
                <div class="grid grid-cols-7 gap-1 text-center mb-2">
                  <span v-for="h in dayHeaders" :key="h" class="text-xs font-bold text-muted uppercase">
                    {{ h }}
                  </span>
                </div>

                <!-- Month 1 Days Grid -->
                <div class="grid grid-cols-7 gap-1 text-center">
                  <div 
                    v-for="(day, idx) in month1Days" 
                    :key="idx" 
                    class="h-9 flex items-center justify-center"
                  >
                    <button
                      v-if="day.isCurrentMonth"
                      type="button"
                      :disabled="day.isPast"
                      @click="handleDateClick(day.dateStr)"
                      class="w-8 h-8 flex items-center justify-center text-sm font-medium transition-all"
                      :class="getDayClasses(day)"
                    >
                      {{ day.dayNum }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Vertical Divider for Desktop -->
              <div class="hidden md:block w-px bg-hairline shrink-0"></div>

              <!-- Month 2 Column (Right 50%) -->
              <div class="flex-1 w-full min-w-0">
                <!-- Month 2 Header -->
                <div class="flex items-center justify-between mb-4">
                  <div class="w-8 hidden md:block"></div>
                  <span class="font-bold text-ink text-base md:text-lg capitalize">
                    {{ month2Title }}
                  </span>
                  <button 
                    type="button" 
                    @click="nextMonth"
                    class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors"
                    title="Bulan berikutnya"
                  >
                    <Icon icon="lucide:chevron-right" class="text-ink text-lg" />
                  </button>
                </div>

                <!-- Month 2 Days Header -->
                <div class="grid grid-cols-7 gap-1 text-center mb-2">
                  <span v-for="h in dayHeaders" :key="h" class="text-xs font-bold text-muted uppercase">
                    {{ h }}
                  </span>
                </div>

                <!-- Month 2 Days Grid -->
                <div class="grid grid-cols-7 gap-1 text-center">
                  <div 
                    v-for="(day, idx) in month2Days" 
                    :key="idx" 
                    class="h-9 flex items-center justify-center"
                  >
                    <button
                      v-if="day.isCurrentMonth"
                      type="button"
                      :disabled="day.isPast"
                      @click="handleDateClick(day.dateStr)"
                      class="w-8 h-8 flex items-center justify-center text-sm font-medium transition-all"
                      :class="getDayClasses(day)"
                    >
                      {{ day.dayNum }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>

<style scoped>
select::-ms-expand {
  display: none;
}
</style>
