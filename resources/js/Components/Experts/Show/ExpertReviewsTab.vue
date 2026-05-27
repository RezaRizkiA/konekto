<script setup lang="ts">
import { computed } from 'vue';
import { Icon } from '@iconify/vue';
import type { ExpertReview } from '@/types';

interface Props {
    reviews: ExpertReview[];
}

const props = defineProps<Props>();

const stars = computed<number[]>(() => [1, 2, 3, 4, 5]);
</script>

<template>
    <div class="space-y-5">
        <div
            v-if="props.reviews.length === 0"
            class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
        >
            <Icon
                icon="solar:chat-square-star-bold-duotone"
                class="w-10 h-10 text-outline mb-2"
            />
            <p class="text-on-surface-variant text-sm font-medium">
                Belum ada ulasan
            </p>
            <p class="text-outline text-xs mt-0.5">
                Expert ini belum menerima ulasan.
            </p>
        </div>

        <template v-else>
            <h2 class="text-2xl font-semibold text-primary mb-6">
                Testimoni Klien
            </h2>

            <div class="space-y-4">
                <div
                    v-for="review in props.reviews"
                    :key="review.id"
                    class="p-6 rounded-xl border border-outline-variant bg-surface-container-lowest space-y-4"
                >
                    <div class="flex gap-0.5 text-on-tertiary-container">
                        <Icon
                            v-for="star in stars"
                            :key="star"
                            icon="solar:star-bold"
                            class="w-4 h-4"
                            :class="
                                star <= review.rating
                                    ? 'text-on-tertiary-container'
                                    : 'text-outline-variant'
                            "
                        />
                    </div>

                    <p class="text-base text-on-surface italic leading-relaxed">
                        "{{ review.comment }}"
                    </p>

                    <div class="flex items-center gap-3">
                        <img
                            v-if="review.avatar"
                            :src="review.avatar"
                            :alt="review.user"
                            class="w-8 h-8 rounded-full object-cover"
                        />

                        <div
                            v-else
                            class="w-8 h-8 rounded-full bg-surface-container flex-center text-xs font-bold text-on-surface-variant"
                        >
                            {{ review.user.charAt(0) }}
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-primary">
                                {{ review.user }}
                            </p>

                            <p
                                v-if="review.date"
                                class="text-xs text-outline mt-0.5"
                            >
                                {{ review.date }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>