<script setup lang="ts">
import { ref, computed } from "vue";
import { Icon } from "@iconify/vue";
import FilterModal from "./FilterModal.vue";

const emit = defineEmits<{
    "update:category": [value: string];
    "update:subcategory": [value: string];
    "update:subsubcategory": [value: string[]];
    "update:sort": [value: string];
}>();

const props = defineProps<{
    categoriesData?: Record<string, Record<string, string[]> | null>;
    initialCategory?: string;
    initialSubcategory?: string;
    initialSubsubcategory?: string[];
    initialSort?: string;
}>();

const showFilterModal = ref(false);

const resolvedCategoriesData = computed(() => {
    return (
        props.categoriesData || {
            "All Expert": null,
        }
    );
});

const primaryCategories = computed(() =>
    Object.keys(resolvedCategoriesData.value),
);

const activeCategory = ref(props.initialCategory || "All Expert");
const activeSubcategory = ref(props.initialSubcategory || "");
const selectedSubSubcategories = ref<string[]>(
    props.initialSubsubcategory || [],
);

const selectCategory = (cat: string) => {
    activeCategory.value = cat;
    activeSubcategory.value = "";
    selectedSubSubcategories.value = [];
    emit("update:category", cat);
    emit("update:subcategory", "");
    emit("update:subsubcategory", []);
};

const selectSubcategory = (sub: string) => {
    activeSubcategory.value = sub;
    selectedSubSubcategories.value = [];
    emit("update:subcategory", sub);
    emit("update:subsubcategory", []);
};

const toggleSubSubcategory = (subsub: string) => {
    if (selectedSubSubcategories.value.includes(subsub)) {
        selectedSubSubcategories.value = selectedSubSubcategories.value.filter(
            (s) => s !== subsub,
        );
    } else {
        selectedSubSubcategories.value.push(subsub);
    }
    emit("update:subsubcategory", selectedSubSubcategories.value);
};

const sortedSubSubcategories = computed(() => {
    const data = resolvedCategoriesData.value;
    if (
        !activeCategory.value ||
        !activeSubcategory.value ||
        !data[activeCategory.value]
    )
        return [];
    const allSubSubs =
        data[activeCategory.value]![activeSubcategory.value] || [];

    // Sort: Selected first, unselected later
    const selected = allSubSubs.filter((s) =>
        selectedSubSubcategories.value.includes(s),
    );
    const unselected = allSubSubs.filter(
        (s) => !selectedSubSubcategories.value.includes(s),
    );

    return [...selected, ...unselected];
});
</script>

<template>
    <div class="app-container py-16">
        <!-- Header Text -->
        <div class="mb-10">
            <h1
                class="text-3xl md:text-5xl font-bold tracking-tight text-on-surface mb-4"
            >
                Connect with Top Experts
            </h1>
            <p
                class="text-base md:text-lg text-gray-500 dark:text-gray-400 max-w-2xl leading-relaxed"
            >
                Discover industry leaders and seasoned professionals. Book a
                consultation, get tailored advice, and take the next step in
                your journey.
            </p>
        </div>

        <div class="flex flex-col gap-6 mb-10">
            <!-- Primary Categories & Filters -->
            <div
                class="flex items-center justify-between gap-4 w-full pb-2 relative"
            >
                <!-- Categories Scroll -->
                <div
                    class="flex items-center gap-3 overflow-x-auto scrollbar-hide flex-1 pr-4"
                >
                    <button
                        v-for="cat in primaryCategories"
                        :key="cat"
                        @click="selectCategory(cat)"
                        class="px-5 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap transition-all duration-300"
                        :class="
                            activeCategory === cat
                                ? 'bg-primary text-on-primary shadow-glow-primary'
                                : 'bg-surface-container text-on-surface-variant hover:text-primary'
                        "
                    >
                        {{ cat }}
                    </button>
                </div>

                <!-- Vertical Divider -->
                <div
                    class="hidden sm:block w-px h-8 bg-border-bg shrink-0"
                ></div>

                <!-- Filters Button -->
                <button
                    @click="showFilterModal = true"
                    class="flex items-center gap-2 px-5 py-2 border border-outline rounded-full text-sm font-medium text-on-surface-variant hover:text-primary transition-colors whitespace-nowrap shadow-sm shrink-0"
                >
                    <Icon icon="lucide:sliders-horizontal" class="w-4 h-4" />
                    Filters
                </button>
            </div>

            <!-- Secondary Categories -->
            <div
                v-if="
                    resolvedCategoriesData[activeCategory] &&
                    Object.keys(resolvedCategoriesData[activeCategory]!)
                        .length > 0
                "
                class="flex items-center gap-3 overflow-x-auto pb-2 scrollbar-hide"
            >
                <button
                    v-for="sub in Object.keys(
                        resolvedCategoriesData[activeCategory]!,
                    )"
                    :key="sub"
                    @click="selectSubcategory(sub)"
                    class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition-all duration-300"
                    :class="
                        activeSubcategory === sub
                            ? 'bg-primary-container text-on-primary-container shadow-md'
                            : 'bg-bg-tertiary border border-border-bg text-text-secondary hover:text-text-primary hover:border-text-tertiary'
                    "
                >
                    {{ sub }}
                </button>
            </div>

            <!-- Sub Sub Categories (Multi-select) -->
            <div
                v-if="
                    activeSubcategory &&
                    resolvedCategoriesData[activeCategory]?.[activeSubcategory]
                "
                class="overflow-hidden"
            >
                <TransitionGroup
                    name="list"
                    tag="div"
                    class="flex flex-wrap gap-3"
                >
                    <button
                        v-for="subsub in sortedSubSubcategories"
                        :key="subsub"
                        @click="toggleSubSubcategory(subsub)"
                        class="group flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-medium whitespace-nowrap transition-all duration-300"
                        :class="
                            selectedSubSubcategories.includes(subsub)
                                ? 'border-2 border-outline text-on-surface-variant bg-brand-blue/5 shadow-sm scale-100'
                                : 'border border-border-bg bg-white text-text-secondary hover:border-brand-blue/50 hover:text-text-primary scale-100'
                        "
                    >
                        {{ subsub }}
                        <Icon
                            v-if="selectedSubSubcategories.includes(subsub)"
                            icon="lucide:x"
                            class="w-3.5 h-3.5 opacity-70 hover:opacity-100 transition-opacity"
                        />
                    </button>
                </TransitionGroup>
            </div>
        </div>

        <div class="border-b border-outline"></div>

        <!-- Filter Modal -->
        <FilterModal
            :show="showFilterModal"
            :active-sort="props.initialSort"
            @close="showFilterModal = false"
            @apply="emit('update:sort', $event)"
        />
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

/* Transitions for multi-select categories */
.list-move,
.list-enter-active,
.list-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.list-enter-from,
.list-leave-to {
    opacity: 0;
    transform: scale(0.9);
}
</style>
