<script setup lang="ts">
import { Icon } from "@iconify/vue";

interface Props {
    reviews: {
        id: number;
        rating: number;
        comment: string;
        is_anonymous: boolean;
        user_name: string;
        user_avatar: string | null;
        expert_response: string | null;
        created_at: string;
    }[];
}

defineProps<Props>();

const getRatingStars = (rating: number) => {
    return Array.from({ length: 5 }, (_, i) => i < rating);
};
</script>

<template>
    <div class="space-y-4">
        <div
            v-for="review in reviews"
            :key="review.id"
            class="bg-canvas dark:bg-surface-dark rounded-lg border border-hairline p-4"
        >
            <div class="flex items-start gap-3">
                <!-- Avatar -->
                <div
                    class="w-10 h-10 rounded-full bg-surface dark:bg-surface-bright overflow-hidden shrink-0"
                >
                    <img
                        v-if="review.user_avatar"
                        :src="review.user_avatar"
                        :alt="review.user_name"
                        class="w-full h-full object-cover"
                    />
                    <div
                        v-else
                        class="w-full h-full flex items-center justify-center text-muted/60"
                    >
                        <Icon icon="lucide:user" class="w-6 h-6" />
                    </div>
                </div>

                <div class="flex-1 min-w-0">
                    <!-- Header -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-ink dark:text-canvas">{{
                            review.user_name
                        }}</span>
                        <span class="text-xs text-muted">{{
                            review.created_at
                        }}</span>
                    </div>

                    <!-- Rating -->
                    <div class="flex items-center gap-0.5 mt-1">
                        <Icon
                            v-for="(filled, index) in getRatingStars(
                                review.rating,
                            )"
                            :key="index"
                            icon="solar:star-bold"
                            class="w-4 h-4"
                            :class="
                                filled ? 'text-yellow-400' : 'text-gray-200'
                            "
                        />
                    </div>

                    <!-- Comment -->
                    <p class="text-sm text-gray-600 mt-2">
                        {{ review.comment }}
                    </p>

                    <!-- Expert Response -->
                    <div
                        v-if="review.expert_response"
                        class="mt-3 pl-3 border-l-2 border-indigo-200"
                    >
                        <p class="text-xs text-indigo-600 font-medium mb-1">
                            Balasan Expert
                        </p>
                        <p class="text-sm text-gray-600">
                            {{ review.expert_response }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <p
            v-if="reviews.length === 0"
            class="text-center text-muted text-sm py-8"
        >
            Belum ada review
        </p>
    </div>
</template>
