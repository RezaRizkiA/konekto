<script setup lang="ts">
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
        imageUrl: "/images/girl.png",
        tags: ["Growth", "SaaS"],
    },
    {
        id: "2",
        name: "David Lin",
        role: "Senior Product Mgr at Microsoft",
        rating: 4.9,
        ratePerHour: 550,
        imageUrl: "/images/boy.png",
        tags: ["Product", "AI"],
    },
    {
        id: "3",
        name: "Elena Rodriguez",
        role: "Founder at TechStart",
        rating: 5.0,
        ratePerHour: 250,
        imageUrl: "/images/girl2.png",
        tags: ["Startup", "Fundraising"],
    },
    {
        id: "4",
        name: "Michael Chang",
        role: "Ex-Director Ops at Grab",
        rating: 4.8,
        ratePerHour: 400,
        imageUrl: "/images/boy2.png",
        tags: ["Operations", "Logistics"],
    },
];
</script>

<template>
    <section id="experts" class="bg-bg-secondary py-20">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <!-- Header -->
            <div
                class="mb-12 flex flex-col items-start justify-between gap-4 md:flex-row md:items-end"
            >
                <div>
                    <h2
                        class="text-3xl font-bold tracking-tight text-text-primary sm:text-4xl"
                    >
                        Meet our featured experts
                    </h2>
                    <p class="mt-2 text-lg text-text-secondary">
                        Book 1:1 video calls with top operators.
                    </p>
                </div>
                <a
                    href="#"
                    class="group flex items-center gap-1 font-semibold text-brand hover:text-brand-hover"
                >
                    View all experts
                    <svg
                        class="h-5 w-5 transition-transform group-hover:translate-x-1"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 8l4 4m0 0l-4 4m4-4H3"
                        />
                    </svg>
                </a>
            </div>

            <!-- Expert Cards Grid -->
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="expert in experts"
                    :key="expert.id"
                    class="group flex flex-col rounded-xl bg-bg-primary p-4 shadow-sm transition-all hover:-translate-y-1 hover:shadow-md border border-border-primary"
                >
                    <!-- Image -->
                    <div
                        class="relative mb-4 h-64 overflow-hidden rounded-lg bg-bg-tertiary"
                    >
                        <img
                            :src="expert.imageUrl"
                            :alt="expert.name"
                            class="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105"
                        />
                        <div
                            class="absolute bottom-2 right-2 rounded-md bg-bg-primary/90 px-2 py-1 text-xs font-bold text-text-primary backdrop-blur-sm shadow-sm"
                        >
                            ${{ expert.ratePerHour }}/hr
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="flex flex-1 flex-col">
                        <div class="mb-1 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-text-primary">
                                {{ expert.name }}
                            </h3>
                            <div
                                class="flex items-center gap-1 text-yellow-500"
                            >
                                <svg
                                    class="h-4 w-4 fill-current"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                    />
                                </svg>
                                <span
                                    class="text-xs font-bold text-text-primary"
                                    >{{ expert.rating.toFixed(1) }}</span
                                >
                            </div>
                        </div>
                        <p class="mb-3 text-sm font-medium text-text-secondary">
                            {{ expert.role }}
                        </p>
                        <div class="mt-auto flex flex-wrap gap-2">
                            <span
                                v-for="tag in expert.tags"
                                :key="tag"
                                class="rounded bg-bg-tertiary px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-text-secondary"
                            >
                                {{ tag }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
