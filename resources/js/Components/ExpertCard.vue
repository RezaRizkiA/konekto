<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

interface Props {
    id: number;
    slug: string;
    name: string;
    avatar: string | null;
    bio: string;
    hourlyRate: number;
    rating: number;
    totalReviews: number;
    yearsOfExperience: number;
    isAvailable: boolean;
    isVerified: boolean;
    skills: string[];
}

const props = defineProps<Props>();

const formatPrice = (price: number) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(price);
};
</script>

<template>
    <div
        class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-lg transition-all duration-300 group"
    >
        <!-- Expert Header -->
        <div class="p-4">
            <div class="flex items-start gap-3">
                <!-- Avatar -->
                <div class="relative flex-shrink-0">
                    <div
                        class="w-14 h-14 rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 overflow-hidden"
                    >
                        <img
                            v-if="avatar"
                            :src="avatar"
                            :alt="name"
                            class="w-full h-full object-cover"
                        />
                        <div
                            v-else
                            class="w-full h-full flex items-center justify-center text-xl font-bold text-indigo-600"
                        >
                            {{ name.charAt(0).toUpperCase() }}
                        </div>
                    </div>
                    <!-- Verified Badge -->
                    <div
                        v-if="isVerified"
                        class="absolute -bottom-0.5 -right-0.5 w-5 h-5 bg-green-500 rounded-full flex items-center justify-center border-2 border-white"
                    >
                        <svg
                            class="w-3 h-3 text-white"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <h3
                            class="font-semibold text-gray-900 truncate group-hover:text-indigo-600 transition-colors"
                        >
                            {{ name }}
                        </h3>
                        <!-- Availability -->
                        <span
                            v-if="isAvailable"
                            class="flex-shrink-0 w-2 h-2 rounded-full bg-green-400"
                            title="Available"
                        ></span>
                    </div>

                    <!-- Rating -->
                    <div class="flex items-center gap-1 mt-0.5">
                        <svg
                            class="w-4 h-4 text-yellow-400"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                            />
                        </svg>
                        <span class="text-sm font-medium text-gray-700">{{
                            rating.toFixed(1)
                        }}</span>
                        <span class="text-xs text-gray-500"
                            >({{ totalReviews }} review)</span
                        >
                    </div>

                    <!-- Experience -->
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ yearsOfExperience }} tahun pengalaman
                    </p>
                </div>
            </div>

            <!-- Bio -->
            <p class="text-sm text-gray-600 mt-3 line-clamp-2">
                {{ bio }}
            </p>

            <!-- Skills -->
            <div class="flex flex-wrap gap-1.5 mt-3">
                <span
                    v-for="skill in skills"
                    :key="skill"
                    class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs rounded-full"
                >
                    {{ skill }}
                </span>
            </div>
        </div>

        <!-- Footer -->
        <div
            class="px-4 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between"
        >
            <div>
                <span class="text-xs text-gray-500">Mulai dari</span>
                <p class="font-bold text-indigo-600">
                    {{ formatPrice(hourlyRate) }}
                    <span class="text-xs font-normal text-gray-500">/jam</span>
                </p>
            </div>

            <Link
                :href="`/experts/${slug}`"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors"
            >
                Lihat Jadwal
            </Link>
        </div>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
