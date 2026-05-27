<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue';
import axios from 'axios';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import BaseButton from '@/Components/UI/BaseButton.vue';
import ExpertCard from '@/Components/Experts/ExpertCard.vue';
import { useScrollReveal } from '@/Composables/useScrollReveal';
import type { GuestCategoryItem, GuestExpertItem } from '@/types';

interface Props {
    experts: GuestExpertItem[];
    categories: GuestCategoryItem[];
}

const props = defineProps<Props>();

const { reveal, animate } = useScrollReveal();

const activeCategory = ref<string | null>(props.categories[0]?.slug ?? null);
const displayedExperts = ref<GuestExpertItem[]>(props.experts);
const isLoading = ref<boolean>(false);
const categoryScrollRef = ref<HTMLElement | null>(null);

const canScrollLeft = ref<boolean>(false);
const canScrollRight = ref<boolean>(false);

const updateScrollIndicators = (): void => {
    const element = categoryScrollRef.value;

    if (element === null) {
        return;
    }

    canScrollLeft.value = element.scrollLeft > 4;
    canScrollRight.value =
        element.scrollLeft < element.scrollWidth - element.clientWidth - 4;
};

const scrollCategories = (direction: 'left' | 'right'): void => {
    const element = categoryScrollRef.value;

    if (element === null) {
        return;
    }

    const scrollAmount = 200;

    element.scrollBy({
        left: direction === 'left' ? -scrollAmount : scrollAmount,
        behavior: 'smooth',
    });

    window.setTimeout(updateScrollIndicators, 350);
};

const selectCategory = async (category: GuestCategoryItem): Promise<void> => {
    if (category.slug === activeCategory.value) {
        return;
    }

    activeCategory.value = category.slug;
    isLoading.value = true;

    try {
        const response = await axios.get<GuestExpertItem[]>(
            route('api.experts-by-category'),
            {
                params: {
                    category: category.slug,
                },
            },
        );

        displayedExperts.value = response.data;
    } catch {
        displayedExperts.value = [];
    } finally {
        isLoading.value = false;

        await nextTick();

        animate('.gc-cards .expert-card-wrapper', {
            y: 24,
            duration: 0.5,
            stagger: 0.06,
        });
    }
};

onMounted(() => {
    reveal('.gc-heading', { y: 30 });
    reveal('.gc-subtext', { y: 20, delay: 0.1 });
    reveal('.gc-categories', { y: 16, delay: 0.2 });
    reveal('.gc-cards', { y: 0, x: 40, delay: 0.15 });
    reveal('.gc-cta-bottom', { y: 16, delay: 0.1 });

    updateScrollIndicators();
});
</script>

<template>
    <section
        id="experts"
        class="relative overflow-hidden flex flex-col justify-center py-16 lg:py-20 bg-background"
    >
        <div class="app-container relative z-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8 lg:mb-10">
                <div class="text-left max-w-3xl">
                    <h2
                        class="gc-heading mb-3 sm:mb-4 font-sans text-2xl sm:text-3xl md:text-4xl lg:text-5xl 2xl:text-6xl font-semibold leading-tight text-on-surface"
                    >
                        Verified Specialists
                    </h2>

                    <p
                        class="gc-subtext text-xs sm:text-sm lg:text-base xl:text-lg text-on-surface-variant leading-relaxed"
                    >
                        Connect with trusted experts to solve your people challenges—from hiring to leadership—through seamless scheduling and real-time collaboration.
                    </p>
                </div>

                <div class="gc-cta-bottom shrink-0 flex items-center md:mb-1">
                    <BaseButton
                        :href="route('experts.index')"
                        variant="outlined"
                    >
                        View All Experts
                    </BaseButton>
                </div>
            </div>

            <div
                v-if="props.categories.length > 0"
                class="flex justify-center mb-10 lg:mb-14"
            >
                <div class="gc-categories relative w-full max-w-4xl">
                    <div
                        class="category-edge category-edge--left"
                        :class="{ 'is-visible': canScrollLeft }"
                    >
                        <button
                            type="button"
                            class="category-arrow"
                            aria-label="Scroll categories left"
                            @click="scrollCategories('left')"
                        >
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                    </div>

                    <div
                        ref="categoryScrollRef"
                        class="category-scroll flex items-center gap-2 overflow-x-auto px-10 py-1.5 scrollbar-hide scroll-smooth"
                        @scroll="updateScrollIndicators"
                    >
                        <button
                            v-for="category in props.categories"
                            :key="category.id"
                            type="button"
                            class="category-chip"
                            :class="{
                                'category-chip--active':
                                    activeCategory === category.slug,
                            }"
                            @click="selectCategory(category)"
                        >
                            {{ category.name }}
                        </button>
                    </div>

                    <div
                        class="category-edge category-edge--right"
                        :class="{ 'is-visible': canScrollRight }"
                    >
                        <button
                            type="button"
                            class="category-arrow"
                            aria-label="Scroll categories right"
                            @click="scrollCategories('right')"
                        >
                            <ChevronRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="isLoading"
                class="gc-cards flex overflow-x-auto gap-4 sm:gap-5 lg:gap-6 pb-4 px-2 scrollbar-hide snap-x snap-mandatory scroll-smooth"
            >
                <div
                    v-for="item in 5"
                    :key="`skeleton-${item}`"
                    class="w-[75%] sm:w-[45%] md:w-[33%] lg:w-[28%] xl:w-[23%] 2xl:w-[20%] shrink-0 snap-start"
                >
                    <div class="skeleton-card glass-box overflow-hidden flex flex-col h-full">
                        <div class="relative w-full aspect-4/3 sm:aspect-square skeleton-shimmer" />

                        <div class="p-3 sm:p-4 lg:p-5 flex flex-col flex-1 gap-3">
                            <div class="flex justify-between items-center">
                                <div class="skeleton-line w-3/5 h-4 rounded" />
                                <div class="skeleton-line w-10 h-4 rounded" />
                            </div>

                            <div class="skeleton-line w-4/5 h-3 rounded" />

                            <div class="mt-auto pt-3 border-t border-border-bg">
                                <div class="skeleton-line w-full h-3 rounded mb-2" />
                                <div class="skeleton-line w-2/3 h-3 rounded mb-3" />
                                <div class="skeleton-line w-full h-9 rounded" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="displayedExperts.length > 0"
                class="gc-cards flex overflow-x-auto gap-4 sm:gap-5 lg:gap-6 pb-4 px-2 scrollbar-hide snap-x snap-mandatory scroll-smooth"
            >
                <div
                    v-for="expert in displayedExperts"
                    :key="expert.id"
                    class="expert-card-wrapper w-[75%] sm:w-[45%] md:w-[33%] lg:w-[28%] xl:w-[23%] 2xl:w-[20%] shrink-0 snap-start"
                >
                    <ExpertCard
                        :expert="expert"
                        class="h-full"
                    />
                </div>
            </div>

            <div
                v-else
                class="gc-cards flex items-center justify-center py-16"
            >
                <p class="text-on-surface-variant text-sm sm:text-base">
                    No experts found in this category.
                </p>
            </div>
        </div>
    </section>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}

.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.gc-categories {
    display: flex;
    align-items: center;
}

.category-scroll {
    flex: 1;
    min-width: 0;
}

.category-chip {
    white-space: nowrap;
    padding: 0.5rem 1.25rem;
    border-radius: 9999px;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--color-on-surface-variant);
    background: transparent;
    border: 1px solid var(--color-outline-variant);
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    flex-shrink: 0;
}

.category-chip:hover {
    border-color: var(--color-on-surface);
    color: var(--color-on-surface);
    background: var(--color-surface-container);
}

.category-chip--active {
    background: var(--color-on-surface);
    color: var(--color-surface);
    border-color: var(--color-on-surface);
    font-weight: 600;
}

.category-chip--active:hover {
    background: var(--color-on-surface);
    color: var(--color-surface);
    border-color: var(--color-on-surface);
    opacity: 0.9;
}

.category-edge {
    position: absolute;
    top: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    z-index: 3;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.category-edge.is-visible {
    opacity: 1;
    pointer-events: auto;
}

.category-edge--left {
    left: 0;
    padding-right: 0.25rem;
    background: linear-gradient(to right, var(--color-surface, #fff) 60%, transparent);
    padding-left: 0.125rem;
}

.category-edge--right {
    right: 0;
    padding-left: 0.25rem;
    background: linear-gradient(to left, var(--color-surface, #fff) 60%, transparent);
    padding-right: 0.125rem;
}

.category-arrow {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 9999px;
    border: 1px solid var(--color-outline-variant);
    background: var(--color-surface);
    color: var(--color-on-surface-variant);
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgb(0 0 0 / 8%);
}

.category-arrow:hover {
    background: var(--color-on-surface);
    color: var(--color-surface);
    border-color: var(--color-on-surface);
    box-shadow: 0 2px 8px rgb(0 0 0 / 15%);
    transform: scale(1.08);
}

.category-arrow:active {
    transform: scale(0.95);
    transition-duration: 0.1s;
}

.skeleton-shimmer {
    background: linear-gradient(
        110deg,
        var(--color-surface-container, #e5e5e5) 8%,
        var(--color-surface-container-high, #f0f0f0) 18%,
        var(--color-surface-container, #e5e5e5) 33%
    );
    background-size: 200% 100%;
    animation: shimmer 1.5s ease-in-out infinite;
}

.skeleton-line {
    background: linear-gradient(
        110deg,
        var(--color-surface-container, #e5e5e5) 8%,
        var(--color-surface-container-high, #f0f0f0) 18%,
        var(--color-surface-container, #e5e5e5) 33%
    );
    background-size: 200% 100%;
    animation: shimmer 1.5s ease-in-out infinite;
}

.skeleton-card {
    border-radius: var(--radius-lg, 12px);
}

@keyframes shimmer {
    0% {
        background-position: 200% 0;
    }

    100% {
        background-position: -200% 0;
    }
}
</style>