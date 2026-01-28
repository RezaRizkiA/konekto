<script setup lang="ts">
import KButton from "@/Components/UI/KButton.vue";

interface Consultant {
    id: string;
    name: string;
    title: string;
    company: string;
    image: string;
    rate: number;
    rating: number;
    tags: string[];
}

const consultants: Consultant[] = [
    {
        id: "1",
        name: "Dr. Emily Chen",
        title: "HR/Engineering",
        company: "TechFlow",
        image: "/images/girl.png",
        rate: 200,
        rating: 4.9,
        tags: ["SaaS", "Architecture", "Scale"],
    },
    {
        id: "2",
        name: "James Wilson",
        title: "Senior Consultant",
        company: "Blend",
        image: "/images/boy.png",
        rate: 175,
        rating: 4.8,
        tags: ["M&A", "Finance", "Growth"],
    },
    {
        id: "3",
        name: "Sophia Rodriguez",
        title: "CMO",
        company: "StartupXYZ",
        image: "/images/girl2.png",
        rate: 150,
        rating: 4.7,
        tags: ["Branding", "Social", "PR"],
    },
    {
        id: "4",
        name: "Michael Chang",
        title: "Founder",
        company: "GrowthLabs",
        image: "/images/boy2.png",
        rate: 225,
        rating: 4.9,
        tags: ["Fundraising", "Pitch", "MVP"],
    },
];
</script>

<template>
    <section id="experts" class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-end mb-12">
                <div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">
                        Top Rated Consultants
                    </h2>
                    <p class="text-gray-600">
                        Book a session with industry leaders today
                    </p>
                </div>
                <a
                    href="#"
                    class="hidden md:flex items-center text-brand font-semibold hover:text-brand-hover transition-colors"
                >
                    View all experts
                    <svg
                        class="ml-2 w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </a>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div
                    v-for="expert in consultants"
                    :key="expert.id"
                    class="border border-gray-100 rounded-2xl p-6 hover:shadow-xl hover:border-gray-200 transition-all duration-300 bg-white flex flex-col"
                >
                    <!-- Header with Price & Rating -->
                    <div class="flex justify-between items-start mb-6">
                        <div class="relative">
                            <img
                                :src="expert.image"
                                :alt="expert.name"
                                class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-md"
                            />
                            <div
                                class="absolute -bottom-1 -right-1 bg-white p-0.5 rounded-full"
                            >
                                <div
                                    class="bg-green-500 w-3 h-3 rounded-full border-2 border-white"
                                ></div>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <span
                                class="inline-flex items-center px-2 py-1 rounded bg-green-50 text-brand text-xs font-bold"
                            >
                                ${{ expert.rate }}/hr
                            </span>
                            <span
                                class="inline-flex items-center px-2 py-1 rounded bg-yellow-50 text-yellow-700 text-xs font-bold"
                            >
                                <svg
                                    class="w-3 h-3 fill-yellow-400 text-yellow-400 mr-1"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                    />
                                </svg>
                                {{ expert.rating }}
                            </span>
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-gray-900">
                            {{ expert.name }}
                        </h3>
                        <p class="text-sm text-gray-500">
                            {{ expert.title }} @
                            <span class="text-gray-700 font-medium">{{
                                expert.company
                            }}</span>
                        </p>
                    </div>

                    <!-- Tags -->
                    <div class="flex flex-wrap gap-2 mb-6 flex-grow">
                        <span
                            v-for="tag in expert.tags"
                            :key="tag"
                            class="px-2 py-1 bg-gray-100 text-gray-600 text-[10px] uppercase font-semibold tracking-wider rounded-md"
                        >
                            {{ tag }}
                        </span>
                    </div>

                    <!-- Action -->
                    <KButton variant="dark" full-width size="sm">
                        Book Now
                    </KButton>
                </div>
            </div>

            <div class="mt-8 text-center md:hidden">
                <a
                    href="#"
                    class="inline-flex items-center text-brand font-semibold hover:text-brand-hover"
                >
                    View all experts
                    <svg
                        class="ml-2 w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </a>
            </div>
        </div>
    </section>
</template>
