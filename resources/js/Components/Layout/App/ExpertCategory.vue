<script setup lang="ts">
import { computed, ref } from 'vue';
import { ChevronRight } from 'lucide-vue-next';
import ExpertCardItem from '@/Components/Experts/ExpertCard.vue';
import type { ExpertCard } from '@/types';

interface Props {
    category: string;
    experts: ExpertCard[];
    isSingleCategory?: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (event: 'expert-click', expert: ExpertCard): void;
    (event: 'view-all'): void;
}>();

const limit = ref<number>(25);

const visibleExperts = computed<ExpertCard[]>(() => {
    if (props.isSingleCategory === true) {
        return props.experts.slice(0, limit.value);
    }

    return props.experts;
});

const loadMore = (): void => {
    limit.value += 25;
};
</script>

<template>
    <div class="flex flex-col gap-6">
        <div class="flex items-end justify-between px-2">
            <h2 class="text-2xl md:text-3xl font-bold tracking-tight text-text-primary font-jakarta">
                {{ props.category }}
            </h2>

            <button
                v-if="props.isSingleCategory !== true"
                type="button"
                class="hidden sm:flex items-center gap-1 text-sm font-medium text-brand-blue hover:text-primary-dark transition-colors group/link"
                @click="emit('view-all')"
            >
                View All
                <ChevronRight class="w-4 h-4 group-hover/link:translate-x-1 transition-transform" />
            </button>
        </div>

        <div
            v-if="props.isSingleCategory !== true"
            class="flex overflow-x-auto gap-6 pb-4 px-2 scrollbar-hide snap-x"
        >
            <div
                v-for="expert in visibleExperts"
                :key="expert.id"
                class="min-w-[280px] w-[280px] sm:min-w-[300px] sm:w-[300px] shrink-0 snap-start h-full"
            >
                <ExpertCardItem
                    :expert="expert"
                    @click="emit('expert-click', expert)"
                />
            </div>
        </div>

        <div
            v-else
            class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6 px-2"
        >
            <ExpertCardItem
                v-for="expert in visibleExperts"
                :key="expert.id"
                :expert="expert"
                class="h-full"
                @click="emit('expert-click', expert)"
            />
        </div>

        <div
            v-if="props.isSingleCategory === true && visibleExperts.length < props.experts.length"
            class="flex justify-center mt-4"
        >
            <button
                type="button"
                class="px-6 py-2.5 rounded-full border border-border-bg text-sm font-medium text-text-primary hover:bg-bg-secondary hover:text-brand-blue transition-colors flex items-center gap-2"
                @click="loadMore"
            >
                Load More Experts
            </button>
        </div>

        <button
            v-if="props.isSingleCategory !== true"
            type="button"
            class="sm:hidden w-full py-3 rounded-full border border-border-bg text-sm font-medium text-text-primary hover:bg-bg-secondary transition-colors flex items-center justify-center gap-2 mt-2"
            @click="emit('view-all')"
        >
            View All {{ props.category }}
            <ChevronRight class="w-4 h-4" />
        </button>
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
</style>