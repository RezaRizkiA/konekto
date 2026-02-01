<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import {
    Search,
    Star,
    ArrowRight,
    ArrowLeft,
    Filter,
    X,
    Heart,
    ChevronLeft,
    RefreshCcw,
} from "lucide-vue-next";
import { watchDebounced } from "@vueuse/core";

const props = defineProps<{
    experts: {
        data: Array<{
            id: number;
            slug: string;
            name: string;
            avatar: string | null;
            title: string;
            company: string;
            bio: string;
            hourly_rate: number;
            skills: string[];
            rating: number;
            total_reviews: number;
        }>;
        links: Array<any>;
        meta: any;
    };
    filters: {
        search: string;
    };
}>();

const search = ref(props.filters.search || "");
const isFilterOpen = ref(false);
const favorites = ref<number[]>([]);

const FILTERS = {
    categories: [
        "Technology",
        "Business",
        "Legal",
        "Finance",
        "Creative",
        "HR",
    ],
    rates: ["Under $100", "$100 - $300", "$300 - $500", "$500+"],
    availability: ["Today", "This Week", "Next Week"],
};

const EXPERTS_DATA = [
    {
        id: 1,
        name: "Sarah Jenkins",
        slug: "sarah-jenkins",
        title: "VP Marketing",
        company: "Ex-Gojek",
        hourly_rate: 3000000,
        rating: 5.0,
        total_reviews: 42,
        skills: ["Growth", "Brand"],
        avatar: "https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 2,
        name: "David Lin",
        slug: "david-lin",
        title: "Product Lead",
        company: "Microsoft",
        hourly_rate: 5500000,
        rating: 4.9,
        total_reviews: 28,
        skills: ["Product", "AI"],
        avatar: "https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 3,
        name: "Elena Rodriguez",
        slug: "elena-rodriguez",
        title: "Legal Counsel",
        company: "TechStart",
        hourly_rate: 2500000,
        rating: 5.0,
        total_reviews: 15,
        skills: ["Startup", "IP Law"],
        avatar: "https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 4,
        name: "Michael Chang",
        slug: "michael-chang",
        title: "Ops Director",
        company: "Ex-Grab",
        hourly_rate: 4000000,
        rating: 4.8,
        total_reviews: 56,
        skills: ["Logistics", "Scale"],
        avatar: "https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 5,
        name: "Amanda Low",
        slug: "amanda-low",
        title: "Brand Strategy",
        company: "Ogilvy",
        hourly_rate: 2500000,
        rating: 4.7,
        total_reviews: 31,
        skills: ["Creative", "Ads"],
        avatar: "https://images.unsplash.com/photo-1598550832454-d14d3a01880f?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 6,
        name: "James Wilson",
        slug: "james-wilson",
        title: "Cloud Architect",
        company: "AWS",
        hourly_rate: 6000000,
        rating: 5.0,
        total_reviews: 89,
        skills: ["Cloud", "DevOps"],
        avatar: "https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 7,
        name: "Anita Kusuma",
        slug: "anita-kusuma",
        title: "HR Director",
        company: "Unilever",
        hourly_rate: 3000000,
        rating: 4.8,
        total_reviews: 24,
        skills: ["Culture", "Hiring"],
        avatar: "https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?auto=format&fit=crop&w=800&q=80",
    },
    {
        id: 8,
        name: "Robert Chen",
        slug: "robert-chen",
        title: "Investment",
        company: "Sequoia",
        hourly_rate: 7500000,
        rating: 4.9,
        total_reviews: 67,
        skills: ["VC", "Finance"],
        avatar: "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=800&q=80",
    },
];

watchDebounced(
    search,
    (value: string) => {
        // Keeping router logic intact for now, or we could filter EXPERTS_DATA locally
        router.get(
            route("experts.index"),
            { search: value },
            { preserveState: true, replace: true },
        );
    },
    { debounce: 300, maxWait: 1000 },
);

const handleBack = () => {
    window.location.href = "/";
};

const toggleFavorite = (id: number) => {
    if (favorites.value.includes(id)) {
        favorites.value = favorites.value.filter((fid) => fid !== id);
    } else {
        favorites.value.push(id);
    }
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
};

// Constant noise texture to avoid template string issues
const noiseTexture = `url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E")`;
</script>

<template>
    <Head title="Browse Experts" />

    <div class="min-h-screen bg-[#FDFCF8] font-sans relative">
        <!-- Noise Texture -->
        <div
            class="fixed inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply"
            :style="{ backgroundImage: noiseTexture }"
        ></div>

        <!-- Background Text -->
        <div
            class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.02]"
        >
            <div
                class="flex flex-col items-center justify-center -rotate-90 md:rotate-0 scale-150 whitespace-nowrap leading-none"
            >
                <span
                    v-for="i in 10"
                    :key="i"
                    class="text-[12vh] font-black text-black tracking-tighter"
                >
                    DIRECTORY DIRECTORY
                </span>
            </div>
        </div>

        <!-- Sticky Header -->
        <header class="sticky top-0 z-40 bg-[#FDFCF8] border-b-2 border-black">
            <div
                class="mx-auto max-w-[1920px] px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4"
            >
                <div class="flex items-center gap-4">
                    <button
                        @click="handleBack"
                        class="w-10 h-10 flex items-center justify-center bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] hover:translate-y-0.5 hover:translate-x-0.5 hover:shadow-none transition-all"
                    >
                        <ChevronLeft class="w-5 h-5" />
                    </button>
                    <div>
                        <h1
                            class="text-2xl font-black uppercase tracking-tighter leading-none"
                        >
                            Global Directory
                        </h1>
                        <p
                            class="font-mono text-[10px] font-bold text-gray-500 uppercase tracking-widest"
                        >
                            v2.4 // {{ EXPERTS_DATA.length }} Active Experts
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 w-full md:w-auto">
                    <!-- Search Bar -->
                    <div class="relative flex-1 md:w-80">
                        <input
                            type="text"
                            v-model="search"
                            placeholder="SEARCH BY NAME, SKILL..."
                            class="w-full h-10 bg-white border-2 border-black px-3 pl-9 text-xs font-bold uppercase placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                        />
                        <Search
                            class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                        />
                    </div>

                    <!-- Mobile Filter Toggle -->
                    <button
                        @click="isFilterOpen = !isFilterOpen"
                        class="md:hidden w-10 h-10 flex items-center justify-center bg-black text-white border-2 border-black"
                    >
                        <Filter class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </header>

        <div class="flex mx-auto max-w-[1920px] relative z-10">
            <!-- Sidebar Filters (Desktop) -->
            <aside
                class="fixed inset-y-0 left-0 z-50 w-80 bg-[#FDFCF8] border-r-2 border-black transform transition-transform duration-300 overflow-y-auto md:relative md:translate-x-0 md:h-[calc(100vh-80px)] md:z-0"
                :class="isFilterOpen ? 'translate-x-0' : '-translate-x-full'"
            >
                <div class="p-6 space-y-8 pb-20">
                    <div
                        class="flex md:hidden justify-between items-center mb-6"
                    >
                        <span class="font-black uppercase text-xl"
                            >Filters</span
                        >
                        <button @click="isFilterOpen = false">
                            <X class="w-6 h-6" />
                        </button>
                    </div>

                    <!-- Filter Section: Categories -->
                    <div>
                        <h3
                            class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500 mb-4 flex items-center gap-2"
                        >
                            <span class="w-2 h-2 bg-primary"></span>
                            Industry Sector
                        </h3>
                        <div class="space-y-2">
                            <label
                                v-for="(cat, i) in FILTERS.categories"
                                :key="i"
                                class="flex items-center gap-3 cursor-pointer group"
                            >
                                <div
                                    class="relative w-5 h-5 border-2 border-black bg-white flex items-center justify-center group-hover:bg-gray-50 transition-colors"
                                >
                                    <input
                                        type="checkbox"
                                        class="peer appearance-none w-full h-full cursor-pointer"
                                    />
                                    <span
                                        class="w-3 h-3 bg-black opacity-0 peer-checked:opacity-100 transition-opacity"
                                    ></span>
                                </div>
                                <span
                                    class="text-sm font-bold uppercase tracking-wide group-hover:text-primary transition-colors"
                                    >{{ cat }}</span
                                >
                            </label>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="h-0.5 bg-gray-200 w-full"></div>

                    <!-- Filter Section: Rates -->
                    <div>
                        <h3
                            class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500 mb-4 flex items-center gap-2"
                        >
                            <span class="w-2 h-2 bg-black"></span>
                            Hourly Rate
                        </h3>
                        <div class="space-y-2">
                            <label
                                v-for="(rate, i) in FILTERS.rates"
                                :key="i"
                                class="flex items-center gap-3 cursor-pointer group"
                            >
                                <div
                                    class="relative w-5 h-5 rounded-full border-2 border-black bg-white flex items-center justify-center group-hover:bg-gray-50 transition-colors"
                                >
                                    <input
                                        type="radio"
                                        name="rate"
                                        class="peer appearance-none w-full h-full cursor-pointer rounded-full"
                                    />
                                    <span
                                        class="w-2.5 h-2.5 rounded-full bg-black opacity-0 peer-checked:opacity-100 transition-opacity"
                                    ></span>
                                </div>
                                <span
                                    class="text-sm font-bold uppercase tracking-wide group-hover:text-primary transition-colors"
                                    >{{ rate }}</span
                                >
                            </label>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="h-0.5 bg-gray-200 w-full"></div>

                    <!-- Filter Section: Availability -->
                    <div>
                        <h3
                            class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500 mb-4 flex items-center gap-2"
                        >
                            <span
                                class="material-symbols-outlined text-sm"
                            ></span>
                            Availability
                        </h3>
                        <div class="space-y-2">
                            <label
                                v-for="(avail, i) in FILTERS.availability"
                                :key="i"
                                class="flex items-center gap-3 cursor-pointer group"
                            >
                                <div
                                    class="relative w-5 h-5 border-2 border-black bg-white flex items-center justify-center group-hover:bg-gray-50 transition-colors"
                                >
                                    <input
                                        type="checkbox"
                                        class="peer appearance-none w-full h-full cursor-pointer"
                                    />
                                    <span
                                        class="w-3 h-3 bg-black opacity-0 peer-checked:opacity-100 transition-opacity"
                                    ></span>
                                </div>
                                <span
                                    class="text-sm font-bold uppercase tracking-wide group-hover:text-primary transition-colors"
                                    >{{ avail }}</span
                                >
                            </label>
                        </div>
                    </div>

                    <button
                        class="w-full py-3 bg-black text-white border-2 border-black font-black uppercase tracking-widest hover:bg-white hover:text-black transition-colors shadow-[4px_4px_0px_0px_#135bec]"
                    >
                        Apply Filters
                    </button>
                </div>
            </aside>

            <!-- Main Grid -->
            <main class="flex-1 p-6 md:p-8 lg:p-10">
                <div
                    v-if="EXPERTS_DATA.length > 0"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 md:gap-8"
                >
                    <div
                        v-for="expert in EXPERTS_DATA"
                        :key="expert.id"
                        @click="
                            router.visit(route('experts.show', expert.slug))
                        "
                        class="group relative bg-white border-2 border-black cursor-pointer transition-transform duration-200 hover:-translate-y-1 hover:shadow-[6px_6px_0px_0px_#000]"
                    >
                        <!-- Image Header -->
                        <div
                            class="relative aspect-4/4 overflow-hidden border-b-2 border-black"
                        >
                            <img
                                :src="
                                    expert.avatar ||
                                    `https://ui-avatars.com/api/?name=${expert.name}&background=random`
                                "
                                :alt="expert.name"
                                class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all duration-500"
                            />
                            <div class="absolute top-0 right-0 p-2">
                                <div
                                    class="bg-white border-2 border-black px-2 py-1 text-[10px] font-black uppercase tracking-wider"
                                >
                                    {{ formatCurrency(expert.hourly_rate) }}/hr
                                </div>
                            </div>
                            <!-- Favorite Button -->
                            <button
                                @click.stop="toggleFavorite(expert.id)"
                                class="absolute top-3 left-3 h-8 w-8 bg-white border-2 border-black flex items-center justify-center shadow-[2px_2px_0px_0px_#000] hover:translate-y-0.5 hover:translate-x-0.5 hover:shadow-none transition-all z-20"
                            >
                                <Heart
                                    class="w-4 h-4 transition-colors"
                                    :class="
                                        favorites.includes(expert.id)
                                            ? 'fill-red-600 text-red-600'
                                            : 'text-black'
                                    "
                                />
                            </button>
                        </div>

                        <!-- Content Body -->
                        <div class="p-5 flex flex-col gap-1">
                            <div class="flex justify-between items-start">
                                <h2
                                    class="text-lg font-black uppercase leading-none"
                                >
                                    {{ expert.name }}
                                </h2>
                                <div
                                    class="flex items-center gap-0.5 text-xs font-bold"
                                >
                                    <Star class="w-3 h-3 text-primary" />
                                    <span>{{ expert.rating }}</span>
                                </div>
                            </div>

                            <p
                                class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3"
                            >
                                {{ expert.title }}
                                <span class="text-black">@</span>
                                {{ expert.company }}
                            </p>

                            <div class="flex flex-wrap gap-1.5 mt-auto">
                                <span
                                    v-for="skill in expert.skills"
                                    :key="skill"
                                    class="px-2 py-0.5 border border-black text-[10px] font-bold uppercase bg-gray-100"
                                >
                                    {{ skill }}
                                </span>
                            </div>

                            <button
                                class="mt-4 w-full py-2 border-2 border-black bg-transparent hover:bg-black hover:text-white transition-colors text-xs font-black uppercase tracking-widest flex items-center justify-center gap-2 group/btn"
                            >
                                View Profile
                                <ArrowRight
                                    class="w-4 h-4 group-hover/btn:translate-x-1 transition-transform"
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="flex flex-col items-center justify-center py-20 text-center"
                >
                    <div
                        class="mb-4 flex h-20 w-20 items-center justify-center rounded-full border-2 border-black bg-gray-50"
                    >
                        <Search class="h-10 w-10 text-gray-300" />
                    </div>
                    <h3 class="text-2xl font-black uppercase">
                        No Experts Found
                    </h3>
                    <p class="mt-2 text-gray-500">
                        Try adjusting your search terms.
                    </p>
                </div>

                <!-- Load More Button (Dummy) -->
                <div class="mt-16 flex justify-center">
                    <button
                        class="group flex items-center gap-3 px-8 py-4 bg-white text-black font-black uppercase tracking-widest border-2 border-black hover:bg-black hover:text-white transition-all shadow-[4px_4px_0px_0px_#000]"
                    >
                        Load More Experts
                        <RefreshCcw
                            class="w-5 h-5 group-hover:rotate-90 transition-transform"
                        />
                    </button>
                </div>
            </main>
        </div>
    </div>
</template>
