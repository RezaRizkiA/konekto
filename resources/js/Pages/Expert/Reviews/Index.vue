<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

interface Review {
    id: number;
    user_name: string;
    user_avatar: string | null;
    rating: number;
    comment: string | null;
    service_title: string | null;
    skill_name: string | null;
    created_at: string;
    created_at_human: string;
}

interface RatingDistribution {
    [key: number]: {
        count: number;
        percentage: number;
    };
}

interface Stats {
    total: number;
    average: number;
    distribution: RatingDistribution;
}

interface PaginatedReviews {
    data: Review[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
}

const props = defineProps<{
    reviews: PaginatedReviews;
    stats: Stats;
}>();

const renderStars = (rating: number): string => {
    return "★".repeat(rating) + "☆".repeat(5 - rating);
};
</script>

<template>
    <Head title="Review Saya" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Review Saya
                </h2>
                <p class="text-sm text-gray-500">
                    Lihat feedback dari klien yang telah berkonsultasi
                </p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Stats Card -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Average Rating -->
                        <div class="text-center md:text-left">
                            <div
                                class="flex items-center justify-center md:justify-start gap-3"
                            >
                                <span class="text-5xl font-bold text-gray-900">
                                    {{ stats.average }}
                                </span>
                                <div>
                                    <div class="text-2xl text-yellow-400">
                                        {{
                                            renderStars(
                                                Math.round(stats.average),
                                            )
                                        }}
                                    </div>
                                    <p class="text-sm text-gray-500">
                                        {{ stats.total }} review
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Rating Distribution -->
                        <div class="space-y-2">
                            <div
                                v-for="star in [5, 4, 3, 2, 1]"
                                :key="star"
                                class="flex items-center gap-2"
                            >
                                <span class="text-sm text-gray-600 w-8"
                                    >{{ star }} ★</span
                                >
                                <div
                                    class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden"
                                >
                                    <div
                                        class="h-full bg-yellow-400 rounded-full"
                                        :style="{
                                            width: `${stats.distribution[star]?.percentage || 0}%`,
                                        }"
                                    />
                                </div>
                                <span
                                    class="text-sm text-gray-500 w-12 text-right"
                                >
                                    {{ stats.distribution[star]?.count || 0 }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews List -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b">
                        <h3 class="font-semibold text-gray-900">
                            Semua Review
                        </h3>
                    </div>

                    <div v-if="reviews.data.length > 0" class="divide-y">
                        <div
                            v-for="review in reviews.data"
                            :key="review.id"
                            class="px-6 py-5"
                        >
                            <div class="flex items-start gap-4">
                                <!-- Avatar -->
                                <div
                                    class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden shrink-0"
                                >
                                    <img
                                        v-if="review.user_avatar"
                                        :src="review.user_avatar"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else class="text-gray-400 text-sm">
                                        {{ review.user_name.charAt(0) }}
                                    </span>
                                </div>

                                <!-- Content -->
                                <div class="flex-1 min-w-0">
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <div>
                                            <p
                                                class="font-medium text-gray-900"
                                            >
                                                {{ review.user_name }}
                                            </p>
                                            <p
                                                v-if="review.skill_name"
                                                class="text-xs text-gray-500"
                                            >
                                                {{
                                                    review.service_title ||
                                                    review.skill_name
                                                }}
                                            </p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-yellow-400">
                                                {{ renderStars(review.rating) }}
                                            </div>
                                            <p class="text-xs text-gray-400">
                                                {{ review.created_at }}
                                            </p>
                                        </div>
                                    </div>

                                    <p
                                        v-if="review.comment"
                                        class="mt-2 text-gray-600 text-sm"
                                    >
                                        {{ review.comment }}
                                    </p>
                                    <p
                                        v-else
                                        class="mt-2 text-gray-400 text-sm italic"
                                    >
                                        Tidak ada komentar
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-12 text-center text-gray-400">
                        <svg
                            class="w-12 h-12 mx-auto mb-3 text-gray-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"
                            />
                        </svg>
                        <p>Belum ada review</p>
                        <p class="text-sm mt-1">
                            Review akan muncul setelah klien menyelesaikan
                            konsultasi
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="reviews.last_page > 1"
                        class="px-6 py-4 border-t flex justify-center gap-1"
                    >
                        <Link
                            v-for="link in reviews.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1 rounded text-sm',
                                link.active
                                    ? 'bg-purple-600 text-white'
                                    : link.url
                                      ? 'text-gray-600 hover:bg-gray-100'
                                      : 'text-gray-300 cursor-not-allowed',
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
