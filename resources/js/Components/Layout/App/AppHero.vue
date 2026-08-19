<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption, PopularSearchesData } from "@/types";
import HeroPopularSearches from "./Hero/HeroPopularSearches.vue";
import HeroDatePicker from "./Hero/HeroDatePicker.vue";
import HeroCategoryPicker from "./Hero/HeroCategoryPicker.vue";

const props = withDefaults(
    defineProps<{
        initialSearch?: string;
        initialCategory?: string;
        initialSubcategory?: string | null;
        initialSkills?: string[];
        initialAvailable?: string | null;
        categories?: CategoryFilterOption[];
        popularSearches?: PopularSearchesData;
        autoFocus?: boolean;
    }>(),
    {
        initialSearch: "",
        initialCategory: "all",
        initialSubcategory: null,
        initialSkills: () => [],
        initialAvailable: null,
        categories: () => [],
        popularSearches: () => ({ categories: [], skills: [] }),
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
const searchFormRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);
const isSearchFocused = ref<boolean>(false);
const isMobile = ref<boolean>(false);
const selectedSubcategory = ref<string | null>(
    props.initialSubcategory || null,
);
const selectedSkills = ref<string[]>(props.initialSkills);

const placeholders = ref<string[]>([
    "Business expertise or issues (e.g. Psychological Counseling, Business/Career Coaching, Financial, Taxes)",
    "Looking for a business consultant...",
    "Find experts for your business...",
    "What do you want to consult about?",
]);
const currentPlaceholderIndex = ref<number>(0);
const currentPlaceholder = computed(
    () => placeholders.value[currentPlaceholderIndex.value],
);

let placeholderInterval: ReturnType<typeof setInterval> | null = null;
let blurTimeout: ReturnType<typeof setTimeout> | null = null;
let submitTimeout: ReturnType<typeof setTimeout> | null = null;

const startPlaceholderRotation = (): void => {
    if (placeholderInterval) clearInterval(placeholderInterval);
    placeholderInterval = setInterval(() => {
        currentPlaceholderIndex.value =
            (currentPlaceholderIndex.value + 1) % placeholders.value.length;
    }, 5000);
};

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
        blurTimeout = null;
    }, 200);
};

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

    if (e.key === "Escape") {
        isSearchFocused.value = false;
        isDatePickerOpen.value = false;
        isCategoryOpen.value = false;
        searchInputRef.value?.blur();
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
};

const handleDatePickerToggle = (): void => {
    isDatePickerOpen.value = !isDatePickerOpen.value;
    if (isDatePickerOpen.value) {
        isCategoryOpen.value = false;
        isSearchFocused.value = false;
        searchInputRef.value?.blur();
    }
};

const handleCategoryToggle = (): void => {
    isCategoryOpen.value = !isCategoryOpen.value;
    if (isCategoryOpen.value) {
        isDatePickerOpen.value = false;
        isSearchFocused.value = false;
        searchInputRef.value?.blur();
    }
};

const handleQuickTagSelect = (tag: string): void => {
    searchQuery.value = tag;
    if (submitTimeout) {
        clearTimeout(submitTimeout);
        submitTimeout = null;
    }
    if (blurTimeout) {
        clearTimeout(blurTimeout);
        blurTimeout = null;
    }
    searchInputRef.value?.blur();
    submitSearch();
};

const handleCategoryClear = (): void => {
    submitSearch();
};

const handleDateClear = (): void => {
    submitSearch();
};

const clearSearch = (): void => {
    searchQuery.value = "";
    submitSearch();
};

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
            selectedStartDate.value === todayStr
                ? "today"
                : selectedStartDate.value;
    }

    emit("search", {
        search: searchQuery.value.trim(),
        category: selectedCategory.value,
        subcategory: selectedSubcategory.value,
        skills: selectedSkills.value,
        available: availableStr,
    });
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
    document.addEventListener("keydown", handleKeyboardShortcut);

    checkMobile();
    window.addEventListener("resize", checkMobile);

    if (props.autoFocus) {
        nextTick(() => searchInputRef.value?.focus());
    }

    if (!isMobile.value) {
        startPlaceholderRotation();
    }
});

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
    () => [
        props.initialSearch,
        props.initialCategory,
        props.initialSubcategory,
        props.initialSkills,
        props.initialAvailable,
    ],
    ([newSearch, newCategory, newSubcategory, newSkills, newAvailable]) => {
        searchQuery.value = (newSearch as string) ?? "";
        selectedCategory.value = (newCategory as string) ?? "all";
        selectedSubcategory.value = (newSubcategory as string | null) || null;
        selectedSkills.value = (newSkills as string[]) ?? [];
        const dates = parseInitialDates(newAvailable as string | null);
        selectedStartDate.value = dates.start;
        selectedEndDate.value = dates.end;
    },
);
</script>

<template>
    <section class="bg-canvas py-24 border-b border-hairline">
        <div class="app-container px-6 lg:px-16">
            <div class="max-w-3xl mb-8">
                <h1 class="font-display-xl text-display-xl mb-3 leading-tight">
                    Find your chosen professional. <br />
                    <span class="text-ink font-medium"
                        >Search, book schedules, and manage instant meeting
                        sessions in a few clicks.</span
                    >
                </h1>
            </div>
            <div class="relative max-w-full mb-8">
                <form
                    ref="searchFormRef"
                    id="hero-search-form"
                    @submit.prevent="submitSearch"
                    class="flex flex-col md:flex-row items-center bg-canvas rounded-lg md:rounded-full border-2 border-hairline p-0 md:h-16 gap-2 md:gap-0 relative"
                >
                    <!-- Keyword Input -->
                    <div
                        class="flex-1 w-full md:h-full flex items-center gap-3 px-4 md:px-6 py-2 md:py-0 group/search transition-colors duration-200 focus-within:bg-surface-soft rounded-lg md:rounded-l-full"
                    >
                        <Icon
                            icon="lucide:search"
                            class="text-xl shrink-0 transition-colors duration-200 group-focus-within/search:text-info"
                            :class="
                                searchQuery.trim()
                                    ? 'text-ink-active font-medium'
                                    : 'text-muted'
                            "
                        />
                        <input
                            ref="searchInputRef"
                            v-model="searchQuery"
                            @focus="handleSearchFocus"
                            @blur="handleSearchBlur"
                            class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md placeholder:text-muted/60 p-0 outline-none"
                            :placeholder="currentPlaceholder"
                            aria-label="Search by expertise or business problem"
                            type="text"
                        />

                        <div class="flex items-center shrink-0 ml-2">
                            <button
                                v-if="searchQuery.trim()"
                                type="button"
                                @click="clearSearch"
                                class="w-6 h-6 flex items-center justify-center rounded-full hover:bg-surface-container-high transition-colors duration-200"
                                title="Clear search"
                            >
                                <Icon
                                    icon="lucide:x"
                                    class="text-muted text-sm"
                                />
                            </button>
                            <div
                                v-else-if="!isMobile"
                                class="hidden md:flex items-center justify-center px-2 py-0.5 border border-hairline rounded text-[10px] font-bold text-muted bg-surface-soft"
                            >
                                /
                            </div>
                        </div>
                    </div>

                    <!-- Popular Searches -->
                    <HeroPopularSearches
                        :categories="props.categories"
                        :popular-searches="props.popularSearches"
                        :show="isSearchFocused && !searchQuery.trim()"
                        @select="handleQuickTagSelect"
                    />

                    <div
                        class="hidden md:block h-8 w-px bg-hairline shrink-0"
                    ></div>

                    <!-- Date Picker -->
                    <HeroDatePicker
                        :start-date="selectedStartDate"
                        :end-date="selectedEndDate"
                        :is-open="isDatePickerOpen"
                        @update:start-date="selectedStartDate = $event"
                        @update:end-date="selectedEndDate = $event"
                        @toggle="handleDatePickerToggle"
                        @clear="handleDateClear"
                    />

                    <div
                        class="hidden md:block h-8 w-px bg-hairline shrink-0"
                    ></div>

                    <!-- Category Picker -->
                    <HeroCategoryPicker
                        :categories="props.categories"
                        :selected-category="selectedCategory"
                        :selected-subcategory="selectedSubcategory"
                        :selected-skills="selectedSkills"
                        :is-open="isCategoryOpen"
                        @toggle="handleCategoryToggle"
                        @clear="handleCategoryClear"
                        @update:selected-category="selectedCategory = $event"
                        @update:selected-subcategory="
                            selectedSubcategory = $event
                        "
                        @update:selected-skills="selectedSkills = $event"
                    />

                    <!-- Search button -->
                    <button
                        type="submit"
                        class="w-full md:w-auto bg-ink-active text-on-primary px-8 h-12 md:h-full rounded-xl md:rounded-r-full font-button text-button hover:bg-primary transition-all duration-200 active:scale-95 flex items-center justify-center shrink-0"
                    >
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
