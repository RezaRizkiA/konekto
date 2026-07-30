<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption } from "@/types";

const props = withDefaults(
  defineProps<{
    initialSearch?: string;
    initialCategory?: string;
    initialSubcategory?: string | null;
    initialSkills?: string[];
    initialAvailable?: string | null;
    categories?: CategoryFilterOption[];
    autoFocus?: boolean;
  }>(),
  {
    initialSearch: "",
    initialCategory: "all",
    initialSubcategory: null,
    initialSkills: () => [],
    initialAvailable: null,
    categories: () => [],
    autoFocus: false,
  },
);

const emit = defineEmits<{
  (
    event: "search",
    filters: {
      search: string;
      category: string;
      subcategory: string | null;
      skills: string[];
      available: string | null;
    },
  ): void;
}>();

const dayHeaders = ["S", "M", "T", "W", "T", "F", "S"];

interface CalendarDay {
  dateStr: string;
  dayNum: number;
  isCurrentMonth: boolean;
  isPast: boolean;
}

const parseInitialDates = (
  val?: string | null,
): { start: string | null; end: string | null } => {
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
const isCategoryOpen = ref<boolean>(false);
const currentViewDate = ref<Date>(new Date());
const searchFormRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);
const isSearchFocused = ref<boolean>(false);
const isMobile = ref<boolean>(false);
const selectedSubcategory = ref<string | null>(props.initialSubcategory);
const selectedSkills = ref<string[]>(props.initialSkills);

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
  if (!selectedStartDate.value) return "Select Date";
  if (selectedStartDate.value && !selectedEndDate.value) {
    return formatShortDateLabel(selectedStartDate.value);
  }
  if (selectedStartDate.value && selectedEndDate.value) {
    const startStr = formatShortDateLabel(selectedStartDate.value);
    const endStr = formatShortDateLabel(selectedEndDate.value);
    return `${startStr} - ${endStr}`;
  }
  return "Select Date";
});

const categoryDisplayLabel = computed(() => {
  if (selectedCategory.value === 'all') return 'All Categories';

  // Jika ada skill terpilih
  if (selectedSkills.value.length > 0) {
    const allSkills = props.categories
      .flatMap(c => c.subcategories || [])
      .flatMap(s => s.skills || []);
    const firstSelectedSkill = allSkills.find(s => s.slug === selectedSkills.value[0]);
    if (firstSelectedSkill) {
      return selectedSkills.value.length > 1
        ? `${firstSelectedSkill.label} (+${selectedSkills.value.length - 1})`
        : firstSelectedSkill.label;
    }
  }

  // Jika ada subkategori terpilih
  if (selectedSubcategory.value) {
    const allSubs = props.categories.flatMap(c => c.subcategories || []);
    const currentSub = allSubs.find(s => s.slug === selectedSubcategory.value);
    if (currentSub) return currentSub.label;
  }

  // Jika hanya kategori utama terpilih
  const currentCat = props.categories.find(c => c.slug === selectedCategory.value);
  return currentCat ? currentCat.label : 'All Categories';
});

const hasSelectedDate = computed(() => Boolean(selectedStartDate.value));

// Popular search tags extracted from categories data
const popularSearchTags = computed<string[]>(() => {
  const tags = new Set<string>();

  // Add top-level category names
  if (props.categories && props.categories.length > 0) {
    props.categories.forEach(cat => {
      if (cat.label) tags.add(cat.label);
    });
  }

  // Add key skills from first 2 subcategories of each category
  props.categories?.forEach(cat => {
    cat.subcategories?.slice(0, 2).forEach(sub => {
      sub.skills?.slice(0, 3).forEach(skill => {
        if (skill.label) tags.add(skill.label);
      });
    });
  });

  return Array.from(tags).slice(0, 8); // Max 8 tags
});

// Responsive placeholder with rotating effect
const placeholders = ref<string[]>([
  "Business expertise or issues (e.g. Psychological Counseling, Business/Career Coaching, Financial, Taxes)",
  "Looking for a business consultant...",
  "Find experts for your business...",
  "What do you want to consult about?",
]);
const currentPlaceholderIndex = ref<number>(0);
const currentPlaceholder = computed(() => {
  if (isMobile.value) {
    return "Business expertise or problem";
  }
  return placeholders.value[currentPlaceholderIndex.value];
});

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
  if (
    !selectedStartDate.value ||
    (selectedStartDate.value && selectedEndDate.value)
  ) {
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
  if (!day.isCurrentMonth || !day.dateStr) {
    return "";
  }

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
  if (isDatePickerOpen.value) {
    isSearchFocused.value = false;
    isCategoryOpen.value = false;
    searchInputRef.value?.blur();
  }
};

const clearDate = (e?: Event): void => {
  if (e) {
    e.stopPropagation();
  }
  selectedStartDate.value = null;
  selectedEndDate.value = null;
  submitSearch();
};

const clearCategory = (e?: Event): void => {
  if (e) {
    e.stopPropagation();
  }
  selectedCategory.value = 'all';
  selectedSubcategory.value = null;
  selectedSkills.value = [];
  submitSearch();
};

const toggleCategory = (): void => {
  isCategoryOpen.value = !isCategoryOpen.value;
  if (isCategoryOpen.value) {
    isDatePickerOpen.value = false;
    isSearchFocused.value = false;
    searchInputRef.value?.blur();
  }
};

// Clear search input
const clearSearch = (): void => {
  searchQuery.value = "";
  submitSearch();
};

// Select quick tag and auto-submit
let submitTimeout: ReturnType<typeof setTimeout> | null = null;
const selectQuickTag = (tag: string): void => {
  searchQuery.value = tag;
  isSearchFocused.value = false;

  // Auto-submit with delay for visual feedback
  if (submitTimeout) clearTimeout(submitTimeout);
  submitTimeout = setTimeout(() => {
    submitSearch();
  }, 100);
};

// Keyboard shortcut handler (focus on "/")
const handleKeyboardShortcut = (e: KeyboardEvent): void => {
  if (
    e.key === "/" &&
    document.activeElement?.tagName !== "INPUT" &&
    document.activeElement?.tagName !== "TEXTAREA" &&
    !e.metaKey &&
    !e.ctrlKey &&
    !e.altKey
  ) {
    e.preventDefault();
    searchInputRef.value?.focus();
  }

  // Escape closes dropdowns
  if (e.key === "Escape") {
    isSearchFocused.value = false;
    isDatePickerOpen.value = false;
    isCategoryOpen.value = false;
    searchInputRef.value?.blur();
  }
};

// Focus/Blur handling with delay for tag clicks
let blurTimeout: ReturnType<typeof setTimeout> | null = null;
const handleSearchFocus = (): void => {
  if (blurTimeout) {
    clearTimeout(blurTimeout);
    blurTimeout = null;
  }
  isSearchFocused.value = true;
  isDatePickerOpen.value = false;
  isCategoryOpen.value = false;
};

const handleSearchBlur = (): void => {
  blurTimeout = setTimeout(() => {
    isSearchFocused.value = false;
  }, 200);
};

// Rotate placeholder every 5 seconds (desktop only)
let placeholderInterval: ReturnType<typeof setInterval> | null = null;
const startPlaceholderRotation = (): void => {
  if (!isMobile.value) {
    placeholderInterval = setInterval(() => {
      currentPlaceholderIndex.value =
        (currentPlaceholderIndex.value + 1) % placeholders.value.length;
    }, 5000);
  }
};

const handleClickOutside = (event: MouseEvent): void => {
  if (
    searchFormRef.value &&
    !searchFormRef.value.contains(event.target as Node)
  ) {
    isDatePickerOpen.value = false;
    isCategoryOpen.value = false;
    isSearchFocused.value = false;
  }
};

const checkMobile = (): void => {
  isMobile.value = window.innerWidth < 768;
  if (isMobile.value && placeholderInterval) {
    clearInterval(placeholderInterval);
    placeholderInterval = null;
  } else if (!isMobile.value && !placeholderInterval) {
    startPlaceholderRotation();
  }
};

onMounted(() => {
  document.addEventListener("click", handleClickOutside);
  document.addEventListener("keydown", handleKeyboardShortcut);

  checkMobile();
  window.addEventListener("resize", checkMobile);
});

watch(() => props.autoFocus, (val) => {
  if (val) {
    nextTick(() => {
      const url = new URL(window.location.href);
      url.searchParams.delete("autofocus");
      window.history.replaceState(null, "", url.pathname + url.search);

      if (!isMobile.value) {
        searchInputRef.value?.focus();
        isSearchFocused.value = true;
      }
    });
  }
}, { immediate: true });

onUnmounted(() => {
  document.removeEventListener("click", handleClickOutside);
  document.removeEventListener("keydown", handleKeyboardShortcut);
  window.removeEventListener("resize", checkMobile);

  if (placeholderInterval) {
    clearInterval(placeholderInterval);
    placeholderInterval = null;
  }

  if (blurTimeout) {
    clearTimeout(blurTimeout);
    blurTimeout = null;
  }

  if (submitTimeout) {
    clearTimeout(submitTimeout);
    submitTimeout = null;
  }
});

watch(
  () => [props.initialSearch, props.initialCategory, props.initialSubcategory, props.initialSkills, props.initialAvailable],
  ([newSearch, newCategory, newSubcategory, newSkills, newAvailable]) => {
    searchQuery.value = (newSearch as string) ?? "";
    selectedCategory.value = (newCategory as string) ?? "all";
    selectedSubcategory.value = (newSubcategory as string | null) ?? null;
    selectedSkills.value = (newSkills as string[]) ?? [];
    const dates = parseInitialDates(newAvailable as string | null);
    selectedStartDate.value = dates.start;
    selectedEndDate.value = dates.end;
  },
);

const submitSearch = (): void => {
  isDatePickerOpen.value = false;
  isSearchFocused.value = false;
  isCategoryOpen.value = false;

  let availableStr: string | null = null;

  if (selectedStartDate.value && selectedEndDate.value) {
    availableStr = `${selectedStartDate.value},${selectedEndDate.value}`;
  } else if (selectedStartDate.value) {
    const todayStr = new Date().toISOString().substring(0, 10);
    availableStr =
      selectedStartDate.value === todayStr ? "today" : selectedStartDate.value;
  }

  emit("search", {
    search: searchQuery.value.trim(),
    category: selectedCategory.value,
    subcategory: selectedSubcategory.value,
    skills: selectedSkills.value,
    available: availableStr,
  });
};
</script>

<template>
  <!-- Hero & Smart Search -->
  <section class="bg-canvas py-section border-b border-hairline">
    <div class="app-container px-6 lg:px-16">
      <div class="max-w-3xl mb-8">
        <h1 class="font-display-xl text-display-xl mb-sm leading-tight">
          Find your chosen professional. <br />
          <span class="text-ink font-medium"
            >Search, book schedules, and manage instant meeting sessions in a few
            clicks.</span
          >
        </h1>
      </div>
      <div class="relative max-w-full mb-8">
        <form
          ref="searchFormRef"
          id="hero-search-form"
          @submit.prevent="submitSearch"
          class="flex flex-col md:flex-row items-center bg-canvas rounded-lg md:rounded-full border-2 border-hairline p-0 md:h-16 gap-2 md:gap-0 relative">
          <!-- Keyword Input -->
          <div
            class="flex-1 w-full md:h-full flex items-center gap-sm px-4 md:px-lg py-2 md:py-0 group/search transition-colors duration-200 focus-within:bg-surface-soft rounded-lg md:rounded-l-full">
            <Icon
              icon="lucide:search"
              class="text-xl shrink-0 transition-colors duration-200 group-focus-within/search:text-info"
              :class="
                searchQuery.trim()
                  ? 'text-ink-active font-medium'
                  : 'text-muted'
              " />
            <input
              ref="searchInputRef"
              v-model="searchQuery"
              @focus="handleSearchFocus"
              @blur="handleSearchBlur"
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md placeholder:text-muted/60 p-0 outline-none transition-colors duration-200"
              :class="
                searchQuery.trim()
                  ? 'text-ink-active font-medium'
                  : 'text-muted/80'
              "
              :placeholder="currentPlaceholder"
              aria-label="Search by expertise or business problem"
              type="text" />

            <!-- Keyboard Shortcut Hint or Clear Button -->
            <div class="flex items-center shrink-0 ml-2">
              <button
                v-if="searchQuery.trim()"
                type="button"
                @click="clearSearch"
                class="w-6 h-6 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200"
                title="Clear search">
                <Icon icon="lucide:x" class="text-muted text-sm" />
              </button>
              <div
                v-else-if="!isMobile"
                class="hidden md:flex items-center justify-center px-2 py-0.5 border border-hairline rounded text-[10px] font-bold text-muted bg-surface-soft">
                /
              </div>
            </div>
          </div>

          <!-- Quick Tags Dropdown (Form Level Position) -->
          <div
            v-if="isSearchFocused && !searchQuery.trim()"
            class="absolute top-[calc(100%+12px)] left-0 right-0 bg-canvas rounded-lg border-2 border-hairline z-50 p-4 w-full shadow-modern-md"
            @click.stop>
            <div class="mb-3">
              <span class="text-xs font-bold text-muted uppercase"
                >Popular Searches</span
              >
            </div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="tag in popularSearchTags"
                :key="tag"
                type="button"
                @click="selectQuickTag(tag)"
                class="px-3 py-1.5 text-sm bg-surface-soft hover:bg-surface-strong text-ink rounded-full transition-colors duration-200 flex items-center gap-1.5">
                <Icon icon="lucide:trending-up" class="text-xs text-muted" />
                {{ tag }}
              </button>
            </div>
          </div>

          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>

          <button
            type="button"
            @click="toggleDatePicker"
            :class="isDatePickerOpen ? 'bg-surface-soft' : ''"
            class="w-full md:w-56 md:h-full flex items-center justify-between gap-2 px-4 md:px-lg py-2 md:py-0 cursor-pointer hover:bg-surface-soft transition-colors duration-200 group">
            <div class="flex items-center gap-sm min-w-0">
              <Icon
                icon="lucide:calendar"
                class="text-xl shrink-0 transition-colors duration-200"
                :class="
                  hasSelectedDate || isDatePickerOpen
                    ? 'text-ink-active font-medium'
                    : 'text-muted'
                " />
              <span
                class="text-sm md:text-base font-body-md truncate transition-colors duration-200"
                :class="
                  hasSelectedDate || isDatePickerOpen
                    ? 'text-ink-active font-medium'
                    : 'text-muted/80'
                ">
                {{ dateDisplayLabel }}
              </span>
            </div>

            <!-- Right Icon: Clear button if date selected -->
            <button
              v-if="hasSelectedDate"
              type="button"
              @click.stop.prevent="clearDate"
              class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 shrink-0"
              title="Clear date">
              <Icon icon="lucide:x" class="text-muted text-sm" />
            </button>
          </button>

          <!-- Full-Width Custom Dual-Month Calendar Overlay Container -->
          <div
            v-if="isDatePickerOpen"
            class="absolute top-full left-0 right-0 mt-3 bg-canvas rounded-lg border-2 border-hairline z-50 p-6 w-full cursor-default"
            @click.stop>
            <div class="flex flex-col md:flex-row gap-8 w-full">
              <!-- Month 1 Column (Left 50%) -->
              <div class="flex-1 w-full min-w-0">
                <!-- Month 1 Header -->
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

                <!-- Month 1 Days Header -->
                <div class="grid grid-cols-7 gap-1.5 text-center mb-2">
                  <span
                    v-for="h in dayHeaders"
                    :key="h"
                    class="text-xs font-bold text-muted uppercase">
                    {{ h }}
                  </span>
                </div>

                <!-- Month 1 Days Grid -->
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

              <!-- Vertical Divider for Desktop -->
              <div class="hidden md:block w-px bg-hairline shrink-0"></div>

              <!-- Month 2 Column (Right 50%) -->
              <div class="flex-1 w-full min-w-0">
                <!-- Month 2 Header -->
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
                    <Icon
                      icon="lucide:chevron-right"
                      class="text-ink text-lg" />
                  </button>
                </div>

                <!-- Month 2 Days Header -->
                <div class="grid grid-cols-7 gap-1.5 text-center mb-2">
                  <span
                    v-for="h in dayHeaders"
                    :key="h"
                    class="text-xs font-bold text-muted uppercase">
                    {{ h }}
                  </span>
                </div>

                <!-- Month 2 Days Grid -->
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

          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>

          <!-- Category Selector Dropdown -->
          <button
            type="button"
            @click="toggleCategory"
            :class="isCategoryOpen ? 'bg-surface-soft' : ''"
            class="w-full md:w-56 md:h-full flex items-center justify-between gap-2 px-4 md:px-lg py-2 md:py-0 cursor-pointer hover:bg-surface-soft transition-colors duration-200 group">
            <div class="flex items-center gap-sm min-w-0">
              <Icon
                icon="lucide:layout-grid"
                class="text-xl shrink-0 transition-colors duration-200"
                :class="
                  selectedCategory !== 'all' || isCategoryOpen
                    ? 'text-ink-active font-medium'
                    : 'text-muted'
                " />
              <span
                class="text-sm md:text-base font-body-md truncate transition-colors duration-200"
                :class="
                  selectedCategory !== 'all' || isCategoryOpen
                    ? 'text-ink-active font-medium'
                    : 'text-muted/80'
                ">
                {{ categoryDisplayLabel }}
              </span>
            </div>

            <!-- Right Icon: Clear button if category selected -->
            <div class="flex items-center shrink-0 ml-2">
              <button
                v-if="selectedCategory !== 'all'"
                type="button"
                @click.stop.prevent="clearCategory"
                class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200 shrink-0"
                title="Clear category">
                <Icon icon="lucide:x" class="text-muted text-sm" />
              </button>
              <Icon v-else icon="lucide:chevron-down" class="text-muted text-sm" />
            </div>
          </button>

          <!-- Category Overlay -->
          <div
            v-if="isCategoryOpen"
            class="absolute top-full left-0 right-0 mt-3 bg-canvas rounded-lg border-2 border-hairline z-50 p-6 w-full cursor-default shadow-modern-md"
            @click.stop>
            <div class="flex flex-wrap gap-2 mb-6">
              <template v-for="cat in props.categories" :key="cat.slug">
                <button
                  v-if="cat.slug !== 'all'"
                  type="button"
                  @click="selectedCategory = cat.slug; selectedSubcategory = null; selectedSkills = []"
                  :class="selectedCategory === cat.slug ? 'bg-ink-active text-white' : 'bg-surface-soft text-ink hover:bg-surface-strong'"
                  class="px-4 py-2 rounded-full text-sm font-medium transition-colors">
                  {{ cat.label }}
                </button>
              </template>
            </div>
            <div class="h-px bg-hairline mb-6"></div>
            <div class="flex flex-col md:flex-row gap-6">
              <!-- Left Column: Subcategory -->
              <div class="flex-1">
                <div v-if="selectedCategory === 'all'" class="text-sm text-muted italic">
                  — Select a Main Category above to view subcategories.
                </div>
                <div v-else class="max-h-55 overflow-y-auto pr-2 space-y-1">
                  <button
                    v-for="sub in (props.categories.find(c => c.slug === selectedCategory)?.subcategories || [])"
                    :key="sub.slug"
                    type="button"
                    @click="selectedSubcategory = sub.slug; selectedSkills = []"
                    :class="selectedSubcategory === sub.slug ? 'bg-surface-soft' : ''"
                    class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-surface-soft transition-colors text-left text-sm font-medium">
                    <div class="flex items-center gap-2">
                      <div
                        :class="selectedSubcategory === sub.slug ? 'border-ink-active bg-ink-active' : 'border-muted/40 bg-canvas'"
                        class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0">
                        <div v-if="selectedSubcategory === sub.slug" class="w-2 h-2 rounded-full bg-canvas"></div>
                      </div>
                      {{ sub.label }}
                    </div>
                    <Icon v-if="selectedSubcategory === sub.slug" icon="lucide:chevron-right" class="text-muted" />
                  </button>
                </div>
              </div>
              <!-- Right Column: Skills -->
              <div class="flex-1 pl-0 md:pl-6 border-l-0 md:border-l border-hairline">
                <div v-if="!selectedSubcategory" class="text-sm text-muted italic">
                  Select a Subcategory on the left to view specific skills (Optional).
                </div>
                <div v-else class="max-h-55 overflow-y-auto pr-2 space-y-1">
                   <button
                    v-for="skill in (props.categories.find(c => c.slug === selectedCategory)?.subcategories?.find(s => s.slug === selectedSubcategory)?.skills || [])"
                    :key="skill.slug"
                    type="button"
                    @click="selectedSkills.includes(skill.slug) ? selectedSkills = selectedSkills.filter(s => s !== skill.slug) : selectedSkills.push(skill.slug)"
                    class="w-full flex items-center gap-2 p-3 rounded-lg hover:bg-surface-soft transition-colors text-left text-sm">
                    <input type="checkbox" :checked="selectedSkills.includes(skill.slug)" class="rounded text-ink-active" />
                    {{ skill.label }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Search button -->
          <button
            type="submit"
            class="w-full md:w-auto bg-ink-active text-on-primary px-xl h-12 md:h-full rounded-xl md:rounded-r-full font-button text-button hover:bg-primary transition-all duration-200 active:scale-95 flex items-center justify-center shrink-0">
            Search
          </button>

          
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
