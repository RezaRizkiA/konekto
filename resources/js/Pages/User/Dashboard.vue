<script setup lang="ts">
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ExpertCard from "@/Components/ExpertCard.vue";
import CategoryCard from "@/Components/CategoryCard.vue";
import { Head, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { useDebounceFn } from "@vueuse/core";

interface Category {
    id: number;
    name: string;
    icon: string | null;
}

interface Expert {
    id: number;
    slug: string;
    name: string;
    avatar: string | null;
    bio: string;
    hourly_rate: number;
    rating: number;
    total_reviews: number;
    years_of_experience: number;
    is_available: boolean;
    is_verified: boolean;
    skills: string[];
}

interface FeaturedExpert {
    id: number;
    slug: string;
    name: string;
    avatar: string | null;
    rating: number;
    hourly_rate: number;
}

const props = defineProps<{
    categories: Category[];
    experts: Expert[];
    featuredExperts: FeaturedExpert[];
    search: string | null;
    hasInterests: boolean;
}>();

const searchQuery = ref(props.search || "");
const activeCategory = ref<number | null>(null);

const debouncedSearch = useDebounceFn(() => {
    router.get(
        route("user.dashboard"),
        { search: searchQuery.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
}, 300);

watch(searchQuery, () => {
    debouncedSearch();
});

const filterByCategory = (categoryId: number) => {
    activeCategory.value =
        activeCategory.value === categoryId ? null : categoryId;
    // TODO: Implement category filtering
};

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
    <Head title="Temukan Expert" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Temukan Expert
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Search Bar -->
                <div class="mb-6">
                    <div class="relative">
                        <div
                            class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                        >
                            <svg
                                class="h-5 w-5 text-gray-400"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                                />
                            </svg>
                        </div>
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Cari expert atau spesialisasi..."
                            class="w-full pl-12 pr-4 py-3 bg-white border border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all"
                        />
                    </div>
                </div>

                <!-- Featured Experts (Horizontal Scroll) -->
                <div v-if="featuredExperts.length > 0 && !search" class="mb-8">
                    <h3
                        class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2"
                    >
                        <span class="text-xl">⭐</span> Expert Pilihan
                    </h3>
                    <div class="flex gap-4 overflow-x-auto pb-4 -mx-4 px-4">
                        <a
                            v-for="expert in featuredExperts"
                            :key="expert.id"
                            :href="`/experts/${expert.slug}`"
                            class="flex-shrink-0 w-48 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl p-4 text-white shadow-lg hover:shadow-xl transition-all"
                        >
                            <div
                                class="w-12 h-12 rounded-full bg-white/20 overflow-hidden mb-3"
                            >
                                <img
                                    v-if="expert.avatar"
                                    :src="expert.avatar"
                                    :alt="expert.name"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    v-else
                                    class="w-full h-full flex items-center justify-center text-lg font-bold"
                                >
                                    {{ expert.name.charAt(0).toUpperCase() }}
                                </div>
                            </div>
                            <h4 class="font-semibold truncate">
                                {{ expert.name }}
                            </h4>
                            <div class="flex items-center gap-1 text-sm mt-1">
                                <svg
                                    class="w-4 h-4 text-yellow-300"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                    />
                                </svg>
                                <span>{{ expert.rating.toFixed(1) }}</span>
                            </div>
                            <p class="text-sm text-white/80 mt-2">
                                {{ formatPrice(expert.hourly_rate) }}/jam
                            </p>
                        </a>
                    </div>
                </div>

                <!-- Popular Categories (Horizontal Scroll) -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        Kategori Terpopuler
                    </h3>
                    <div class="flex gap-3 overflow-x-auto pb-2 -mx-4 px-4">
                        <CategoryCard
                            v-for="category in categories"
                            :key="category.id"
                            :id="category.id"
                            :name="category.name"
                            :icon="category.icon"
                            :is-active="activeCategory === category.id"
                            @click="filterByCategory"
                        />
                    </div>
                </div>

                <!-- Expert Grid -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{
                                search
                                    ? `Hasil Pencarian "${search}"`
                                    : hasInterests
                                      ? "Rekomendasi untuk Anda"
                                      : "Semua Expert"
                            }}
                        </h3>
                        <span class="text-sm text-gray-500"
                            >{{ experts.length }} expert</span
                        >
                    </div>

                    <!-- Expert Cards Grid -->
                    <div
                        v-if="experts.length > 0"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"
                    >
                        <ExpertCard
                            v-for="expert in experts"
                            :key="expert.id"
                            :id="expert.id"
                            :slug="expert.slug"
                            :name="expert.name"
                            :avatar="expert.avatar"
                            :bio="expert.bio"
                            :hourly-rate="expert.hourly_rate"
                            :rating="expert.rating"
                            :total-reviews="expert.total_reviews"
                            :years-of-experience="expert.years_of_experience"
                            :is-available="expert.is_available"
                            :is-verified="expert.is_verified"
                            :skills="expert.skills"
                        />
                    </div>

                    <!-- Empty State -->
                    <div v-else class="text-center py-12 bg-gray-50 rounded-xl">
                        <div
                            class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center"
                        >
                            <span class="text-3xl">🔍</span>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-700 mb-2">
                            {{
                                search
                                    ? "Tidak Ada Hasil"
                                    : "Belum Ada Expert Tersedia"
                            }}
                        </h4>
                        <p class="text-gray-500 text-sm max-w-md mx-auto mb-4">
                            {{
                                search
                                    ? `Tidak menemukan expert dengan kata kunci "${search}". Coba kata kunci lain atau telusuri kategori.`
                                    : "Expert akan segera tersedia. Silakan kembali lagi nanti."
                            }}
                        </p>
                        <button
                            v-if="search"
                            @click="searchQuery = ''"
                            class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors"
                        >
                            Lihat Semua Expert
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
