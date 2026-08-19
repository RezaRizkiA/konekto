<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import AppHero from "@/Components/Layout/App/AppHero.vue";
import ExpertCardItem from "@/Components/Experts/ExpertCard.vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";
import type {
    CategoryFilterOption,
    ExpertCard,
    ExpertIndexPageProps,
    ExpertIndexQuery,
} from "@/types";

defineOptions({ layout: MarketingLayout });

const props = defineProps<ExpertIndexPageProps>();

type DiscoveryOverrides = {
    search?: string | null;
    category?: string | null;
    subcategory?: string | null;
    skills?: string[];
    sort?: string | null;
    min_rating?: number | null;
    price?: string | null;
    available?: string | null;
};

const sortOptions = [
    { value: "recommended", label: "Recommended" },
    { value: "price_high_low", label: "Price High - Low" },
    { value: "price_low_high", label: "Price Low - High" },
    { value: "highest_ratings", label: "Highest Ratings" },
    { value: "most_reviewed", label: "Most Reviewed" },
];

const visibleLimit = ref<number>(12);
const showScrollTop = ref<boolean>(false);
const shouldAutoFocus = ref<boolean>(
    typeof window !== "undefined"
        ? new URLSearchParams(window.location.search).has("autofocus")
        : false,
);

const categories = computed<CategoryFilterOption[]>(
    () => props.categoriesData.categories,
);
const activeCategorySlug = computed<string>(
    () => props.filters.category ?? "all",
);
const activeSubcategorySlug = computed<string>(
    () => props.filters.subcategory ?? "",
);
const activeSkillSlugs = computed<string[]>(() => props.filters.skills);
const activeSort = computed<string>(() => props.filters.sort || "recommended");
const activeSearch = computed<string>(() => props.filters.search?.trim() ?? "");
const activeMinRating = computed<number | null>(() => props.filters.min_rating);
const activePrice = computed<string>(() => props.filters.price ?? "");
const isAvailableTodayActive = computed<boolean>(() =>
    Boolean(props.filters.available),
);

// Mobile filter count is no longer needed as filters are in AppHero

const activeCategoryOption = computed<CategoryFilterOption | undefined>(() => {
    return categories.value.find(
        (category) => category.slug === activeCategorySlug.value,
    );
});

const activeSubcategoryOption = computed(() => {
    return activeCategoryOption.value?.subcategories?.find(
        (subcategory) => subcategory.slug === activeSubcategorySlug.value,
    );
});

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

const filterDescription = computed(() => {
    const parts: string[] = [];

    if (isSearchActive.value) {
        parts.push(`search "${activeSearch.value}"`);
    }

    if (activeCategorySlug.value !== "all") {
        if (activeSubcategorySlug.value !== "") {
            const subLabel =
                activeSubcategoryOption.value?.label ??
                activeSubcategorySlug.value;
            parts.push(`category ${subLabel}`);
        } else {
            const catLabel =
                activeCategoryOption.value?.label ?? activeCategorySlug.value;
            parts.push(`category ${catLabel}`);
        }
    }

    if (props.filters.available) {
        if (props.filters.available === "today") {
            parts.push("schedule today");
        } else if (props.filters.available.includes(",")) {
            const [start, end] = props.filters.available.split(",");
            parts.push(
                `schedule ${formatShortDateLabel(start)} - ${formatShortDateLabel(end)}`,
            );
        } else {
            parts.push(
                `schedule ${formatShortDateLabel(props.filters.available)}`,
            );
        }
    }

    if (parts.length === 0) {
        return "Showing all expert consultants";
    }

    return `Showing results ${parts.join(", ").replace(/,([^,]*)$/, " dan$1")}`;
});

const allExperts = computed<ExpertCard[]>(() => {
    const experts = new Map<number, ExpertCard>();

    props.experts.forEach((group) => {
        group.experts.forEach((expert) => {
            experts.set(expert.id, expert);
        });
    });

    return Array.from(experts.values());
});

const visibleExperts = computed<ExpertCard[]>(() => {
    return allExperts.value.slice(0, visibleLimit.value);
});

const hasExperts = computed<boolean>(() => allExperts.value.length > 0);
const isSearchActive = computed<boolean>(() => activeSearch.value !== "");
const hasActiveFilters = computed<boolean>(() => {
    return (
        activeCategorySlug.value !== "all" ||
        activeSubcategorySlug.value !== "" ||
        activeSkillSlugs.value.length > 0 ||
        activeSort.value !== "recommended" ||
        activeMinRating.value !== null ||
        activePrice.value !== "" ||
        isAvailableTodayActive.value
    );
});

const hasActiveDiscoveryState = computed<boolean>(() => {
    return isSearchActive.value || hasActiveFilters.value;
});

const resultCountLabel = computed<string>(() => {
    return new Intl.NumberFormat("id-ID").format(allExperts.value.length);
});

const emptyStateTitle = computed<string>(() => {
    if (isSearchActive.value) {
        return `There is no expert for "${activeSearch.value}"`;
    }

    if (hasActiveFilters.value) {
        return "No suitable expert";
    }

    return "No experts available yet";
});

const emptyStateMessage = computed<string>(() => {
    if (isSearchActive.value) {
        return "Try different keywords, remove some filters, or go back to all experts.";
    }

    if (hasActiveFilters.value) {
        return "Clear filters to see more experts.";
    }

    return "Please check back later for new experts.";
});

const buildQuery = (overrides: DiscoveryOverrides = {}): ExpertIndexQuery => {
    const hasOverride = (key: keyof DiscoveryOverrides): boolean => {
        return Object.prototype.hasOwnProperty.call(overrides, key);
    };

    const search = hasOverride("search")
        ? overrides.search
        : props.filters.search;
    const category = hasOverride("category")
        ? overrides.category
        : props.filters.category;
    const subcategory = hasOverride("subcategory")
        ? overrides.subcategory
        : props.filters.subcategory;
    const skills = hasOverride("skills")
        ? (overrides.skills ?? [])
        : props.filters.skills;
    const sort = hasOverride("sort") ? overrides.sort : props.filters.sort;
    const minRating = hasOverride("min_rating")
        ? overrides.min_rating
        : props.filters.min_rating;
    const price = hasOverride("price") ? overrides.price : props.filters.price;
    const available = hasOverride("available")
        ? overrides.available
        : props.filters.available;
    const searchValue = search ?? null;
    const categoryValue = category ?? null;
    const subcategoryValue = subcategory ?? null;
    const sortValue = sort ?? "recommended";
    const minRatingValue = minRating ?? null;
    const priceValue = price ?? null;
    const availableValue = available ?? null;
    const query: ExpertIndexQuery = {};

    if (searchValue !== null && searchValue.trim() !== "") {
        query.search = searchValue.trim();
    }

    if (
        categoryValue !== null &&
        categoryValue !== "" &&
        categoryValue !== "all"
    ) {
        query.category = categoryValue;
    }

    if (subcategoryValue !== null && subcategoryValue !== "") {
        query.subcategory = subcategoryValue;
    }

    if (skills.length > 0) {
        query.skills = skills.join(",");
    }

    if (sortValue !== "" && sortValue !== "recommended") {
        query.sort = sortValue;
    }

    if (minRatingValue !== null) {
        query.min_rating = minRatingValue;
    }

    if (priceValue !== null && priceValue !== "") {
        query.price = priceValue;
    }

    if (availableValue !== null && availableValue !== "") {
        query.available = availableValue;
    }

    return query;
};

const navigateDiscovery = (overrides: DiscoveryOverrides = {}): void => {
    router.get(route("experts.index", buildQuery(overrides) as Record<string, unknown>), {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

const resetDiscovery = (): void => {
    router.get(route("experts.index"), {}, { replace: true });
};

const handleSearch = (filters: {
    search: string;
    category: string;
    subcategory: string | null;
    skills: string[];
    available: string | null;
}): void => {
    navigateDiscovery({
        search: filters.search,
        category: filters.category === "all" ? null : filters.category,
        subcategory: filters.subcategory,
        skills: filters.skills,
        available: filters.available,
    });
};

const updateSort = (event: Event): void => {
    const select = event.target as HTMLSelectElement;

    navigateDiscovery({ sort: select.value });
};

const buildExpertShowParams = (expert: ExpertCard): Record<string, string> => {
    const params: Record<string, string> = { expert: expert.slug };
    if (activeCategorySlug.value && activeCategorySlug.value !== "all") {
        params.category = activeCategorySlug.value;
    }
    if (activeSubcategorySlug.value) {
        params.subcategory = activeSubcategorySlug.value;
    }
    if (activeSkillSlugs.value && activeSkillSlugs.value.length > 0) {
        params.skills = activeSkillSlugs.value.join(",");
    }

    return params;
};

const expertProfileHref = (expert: ExpertCard): string => {
    return route("experts.show", buildExpertShowParams(expert));
};

const handleExpertClick = (expert: ExpertCard): void => {
    router.visit(expertProfileHref(expert));
};

const handleScroll = (): void => {
    showScrollTop.value = window.scrollY > 300;
};

const scrollToTop = (): void => {
    window.scrollTo({ top: 0, behavior: "smooth" });
};

const loadMore = (): void => {
    visibleLimit.value += 12;
};

watch(
    () => [props.filters, props.experts],
    () => {
        visibleLimit.value = 12;
    },
    { deep: true },
);

onMounted(() => {
    window.addEventListener("scroll", handleScroll);
});

onUnmounted(() => {
    window.removeEventListener("scroll", handleScroll);
});
</script>

<template>
    <div>
        <Head title="Discover" />

        <AppHero
            :initial-search="activeSearch"
            :initial-category="activeCategorySlug"
            :initial-subcategory="activeSubcategorySlug"
            :initial-skills="activeSkillSlugs"
            :initial-available="filters.available"
            :categories="categories"
            :popular-searches="props.popularSearches"
            :auto-focus="shouldAutoFocus"
            @search="handleSearch"
        />

        <main class="app-container pt-8 pb-28 md:pt-10 md:pb-32 lg:py-10">
            <div class="flex flex-col gap-8 w-full">
                <section class="min-w-0 w-full">
                    <div
                        class="mb-5 flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
                    >
                        <div>
                            <h2 class="text-xl font-bold text-on-surface">
                                Expert Consultant Directory ({{
                                    resultCountLabel
                                }})
                            </h2>
                            <p class="text-sm text-on-surface-variant mt-1">
                                {{ filterDescription }}
                            </p>
                        </div>

                        <!-- sorting -->
                        <div class="flex shrink-0 items-center gap-3">
                            <select
                                class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary"
                                :value="activeSort"
                                @change="updateSort"
                            >
                                <option
                                    v-for="option in sortOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div
                        v-if="hasExperts"
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8"
                    >
                        <ExpertCardItem
                            v-for="expert in visibleExperts"
                            :key="expert.id"
                            :expert="expert"
                            :profile-href="expertProfileHref(expert)"
                            class="h-full"
                            @click="handleExpertClick(expert)"
                        />
                    </div>

                    <!-- empty State -->
                    <div
                        v-else
                        class="flex h-full flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest px-6 py-14 text-center"
                    >
                        <div
                            class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-surface-container text-on-surface-variant"
                        >
                            <Icon icon="lucide:search-x" class="h-8 w-8" />
                        </div>

                        <h2
                            class="text-2xl font-bold tracking-normal text-text-primary md:text-3xl"
                        >
                            {{ emptyStateTitle }}
                        </h2>

                        <p
                            class="mt-3 text-sm leading-6 text-text-secondary md:text-base"
                        >
                            {{ emptyStateMessage }}
                        </p>

                        <button
                            v-if="hasActiveDiscoveryState"
                            type="button"
                            class="mt-8 inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-secondary"
                            @click="resetDiscovery"
                        >
                            <Icon icon="lucide:rotate-ccw" class="h-4 w-4" />
                            Reset search and filters
                        </button>
                    </div>

                    <div
                        v-if="visibleExperts.length < allExperts.length"
                        class="mt-10 border-t border-outline-variant pt-8 text-center"
                    >
                        <p class="mb-4 text-sm text-on-surface-variant">
                            Showing {{ visibleExperts.length }} of
                            {{ resultCountLabel }} Experts
                        </p>

                        <button
                            type="button"
                            class="inline-flex min-w-64 items-center justify-center rounded-lg bg-surface-container px-6 py-3 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
                            @click="loadMore"
                        >
                            Load More Experts
                        </button>
                    </div>
                </section>
            </div>
        </main>

        <!-- scroll up button -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 translate-y-10"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-300"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-10"
        >
            <button
                v-show="showScrollTop"
                type="button"
                class="fixed bottom-24 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full border border-border-bg bg-bg-primary text-text-primary shadow-modern-md transition-all duration-300 hover:-translate-y-1 hover:text-brand-blue hover:shadow-modern-lg lg:bottom-6"
                aria-label="Scroll to top"
                @click="scrollToTop"
            >
                <Icon icon="solar:alt-arrow-up-linear" class="h-6 w-6" />
            </button>
        </Transition>
    </div>
</template>
