<script setup lang="ts">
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
            class="bg-white rounded-lg border border-gray-100 p-4"
        >
            <div class="flex items-start gap-3">
                <!-- Avatar -->
                <div
                    class="w-10 h-10 rounded-full bg-gray-100 overflow-hidden shrink-0"
                >
                    <img
                        v-if="review.user_avatar"
                        :src="review.user_avatar"
                        :alt="review.user_name"
                        class="w-full h-full object-cover"
                    />
                    <div
                        v-else
                        class="w-full h-full flex items-center justify-center text-gray-400"
                    >
                        <svg
                            class="w-6 h-6"
                            fill="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                            />
                        </svg>
                    </div>
                </div>

                <div class="flex-1 min-w-0">
                    <!-- Header -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-gray-900">{{
                            review.user_name
                        }}</span>
                        <span class="text-xs text-gray-500">{{
                            review.created_at
                        }}</span>
                    </div>

                    <!-- Rating -->
                    <div class="flex items-center gap-0.5 mt-1">
                        <svg
                            v-for="(filled, index) in getRatingStars(
                                review.rating,
                            )"
                            :key="index"
                            class="w-4 h-4"
                            :class="
                                filled ? 'text-yellow-400' : 'text-gray-200'
                            "
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                            />
                        </svg>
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
            class="text-center text-gray-500 text-sm py-8"
        >
            Belum ada review
        </p>
    </div>
</template>
