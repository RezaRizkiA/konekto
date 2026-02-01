<script setup lang="ts">
import { ArrowRight, Star } from "lucide-vue-next";
import { Link } from "@inertiajs/vue3";

interface Expert {
    id: string;
    name: string;
    role: string;
    rating: number;
    ratePerHour: number;
    imageUrl: string;
    tags: string[];
}

const experts: Expert[] = [
    {
        id: "1",
        name: "Sarah Jenkins",
        role: "Ex-VP Marketing at Gojek",
        rating: 5.0,
        ratePerHour: 300,
        imageUrl: "/images/people/people4.avif",
        tags: ["Growth", "SaaS"],
    },
    {
        id: "2",
        name: "David Lin",
        role: "Senior Product Mgr at Microsoft",
        rating: 4.9,
        ratePerHour: 550,
        imageUrl: "/images/people/people2.avif",
        tags: ["Product", "AI"],
    },
    {
        id: "3",
        name: "Elena Rodriguez",
        role: "Founder at TechStart",
        rating: 5.0,
        ratePerHour: 250,
        imageUrl: "/images/people/people3.avif",
        tags: ["Startup", "Fundraising"],
    },
    {
        id: "4",
        name: "Michael Chang",
        role: "Ex-Director Ops at Grab",
        rating: 4.8,
        ratePerHour: 400,
        imageUrl: "/images/people/people1.avif",
        tags: ["Operations", "Logistics"],
    },
];
</script>

<template>
    <section id="experts" class="bg-white py-24 relative overflow-hidden">
        <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
            <!-- Header -->
            <div
                class="mb-16 flex flex-col lg:flex-row lg:items-end justify-between gap-8 border-b-2 border-black pb-8"
            >
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-3 h-3 bg-primary"></span>
                        <span
                            class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500"
                            >Expert Network</span
                        >
                    </div>
                    <h2
                        class="text-5xl md:text-6xl font-black uppercase tracking-tighter text-black leading-[0.9]"
                    >
                        Meet The <br />
                        <span
                            class="stroke-text text-transparent"
                            style="-webkit-text-stroke: 1px black"
                            >Maestros</span
                        >
                    </h2>
                </div>

                <div class="flex flex-col items-start lg:items-end gap-6">
                    <p
                        class="max-w-md text-sm font-medium text-gray-600 lg:text-right"
                    >
                        Access the top 1% of industry talent. Verified, vetted,
                        and ready to deploy for your specific needs.
                    </p>
                    <Link
                        :href="route('experts.index')"
                        class="group flex items-center gap-3 px-6 py-3 bg-black text-white font-bold uppercase tracking-widest border-2 border-black hover:bg-white hover:text-black transition-all shadow-[4px_4px_0px_0px_rgba(19,91,236,1)]"
                    >
                        View All Experts
                        <ArrowRight
                            class="h-5 w-5 transition-transform group-hover:translate-x-1"
                        />
                    </Link>
                </div>
            </div>

            <!-- Expert Cards Grid -->
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="expert in experts"
                    :key="expert.id"
                    class="group relative bg-white border-2 border-black h-full flex flex-col transition-transform duration-300 hover:-translate-y-2 hover:-translate-x-1 hover:shadow-[6px_6px_0px_0px_#135bec]"
                >
                    <!-- Image Container -->
                    <div
                        class="relative w-full aspect-[4/5] overflow-hidden border-b-2 border-black"
                    >
                        <img
                            :src="expert.imageUrl"
                            :alt="expert.name"
                            class="h-full w-full object-cover filter grayscale transition-all duration-500 group-hover:grayscale-0 group-hover:scale-105"
                        />
                        <!-- Rate Badge -->
                        <div
                            class="absolute top-0 right-0 bg-black text-white px-3 py-1.5 border-l-2 border-b-2 border-black"
                        >
                            <span class="font-mono text-sm font-bold"
                                >${{ expert.ratePerHour }}/hr</span
                            >
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-5 flex flex-col flex-1">
                        <div class="mb-2">
                            <div class="flex justify-between items-start">
                                <h3
                                    class="text-xl font-black uppercase leading-tight text-black"
                                >
                                    {{ expert.name }}
                                </h3>
                                <div class="flex items-center gap-1">
                                    <Star
                                        class="h-4 w-4 fill-primary text-primary"
                                    />
                                    <span class="font-mono text-sm font-bold">{{
                                        expert.rating.toFixed(1)
                                    }}</span>
                                </div>
                            </div>
                            <p
                                class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-1 mb-4"
                            >
                                {{ expert.role }}
                            </p>
                        </div>

                        <!-- Tags -->
                        <div class="flex flex-wrap gap-2 mb-6">
                            <span
                                v-for="tag in expert.tags"
                                :key="tag"
                                class="px-2 py-1 text-[10px] uppercase font-bold border border-black text-black bg-gray-50"
                            >
                                {{ tag }}
                            </span>
                        </div>

                        <button
                            class="mt-auto w-full h-12 bg-transparent border-2 border-black text-black font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-colors duration-300 flex items-center justify-center gap-2 group/btn"
                        >
                            View Profile
                            <ArrowRight
                                class="h-4 w-4 transition-transform group-hover/btn:translate-x-1"
                            />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.stroke-text {
    -webkit-text-fill-color: transparent;
    -webkit-text-stroke-width: 1px;
}
</style>
