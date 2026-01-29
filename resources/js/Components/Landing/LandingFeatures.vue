<script setup lang="ts">
interface FeatureCard {
    type: "individual" | "enterprise";
    title: string;
    description: string;
    imageUrl: string;
    ctaText: string;
    ctaHref: string;
}

const features: FeatureCard[] = [
    {
        type: "individual",
        title: "Accelerate Your Career",
        description:
            "Get unstuck with 1-on-1 advice from mentors who have been in your shoes. Perfect for career switching, salary negotiation, or skill building.",
        imageUrl: "/images/individual.png",
        ctaText: "Find a Mentor",
        ctaHref: "#experts",
    },
    {
        type: "enterprise",
        title: "Scale Your Team's Expertise",
        description:
            "On-demand access to industry veterans for audits, strategy workshops, and team training. Billed centrally with enterprise-grade security.",
        imageUrl: "/images/enterprise.png",
        ctaText: "Explore Enterprise",
        ctaHref: "#enterprise",
    },
];
</script>

<template>
    <section class="mx-auto max-w-7xl px-6 py-20 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-2">
            <div
                v-for="feature in features"
                :key="feature.type"
                class="group relative overflow-hidden rounded-2xl border transition-all hover:shadow-2xl"
                :class="
                    feature.type === 'enterprise'
                        ? 'bg-slate-900 shadow-xl shadow-gray-900/20 border-slate-800'
                        : 'bg-bg-primary shadow-xl shadow-gray-200/50 hover:shadow-gray-200/80 border-border-primary'
                "
            >
                <!-- Image -->
                <div class="relative h-64 w-full overflow-hidden">
                    <div
                        class="absolute inset-0 z-10 bg-linear-to-t to-transparent"
                        :class="
                            feature.type === 'enterprise'
                                ? 'from-slate-900/80'
                                : 'from-black/60'
                        "
                    ></div>
                    <div
                        class="h-full w-full bg-cover bg-center bg-no-repeat transition-transform duration-700 group-hover:scale-105"
                        :class="
                            feature.type === 'enterprise' ? 'opacity-90' : ''
                        "
                        :style="`background-image: url('${feature.imageUrl}')`"
                    ></div>
                </div>

                <!-- Content -->
                <div class="p-8">
                    <!-- Badge -->
                    <div
                        class="mb-4 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide"
                        :class="
                            feature.type === 'enterprise'
                                ? 'bg-slate-800 text-white'
                                : 'bg-brand-light text-brand'
                        "
                    >
                        <svg
                            v-if="feature.type === 'individual'"
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                            />
                        </svg>
                        <svg
                            v-else
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                            />
                        </svg>
                        {{
                            feature.type === "individual"
                                ? "For Individuals"
                                : "For Enterprise"
                        }}
                    </div>

                    <!-- Title -->
                    <h3
                        class="mb-3 text-2xl font-bold"
                        :class="
                            feature.type === 'enterprise'
                                ? 'text-white'
                                : 'text-text-primary'
                        "
                    >
                        {{ feature.title }}
                    </h3>

                    <!-- Description -->
                    <p
                        class="mb-6"
                        :class="
                            feature.type === 'enterprise'
                                ? 'text-slate-400'
                                : 'text-text-secondary'
                        "
                    >
                        {{ feature.description }}
                    </p>

                    <!-- CTA -->
                    <a
                        :href="feature.ctaHref"
                        class="inline-flex items-center font-semibold hover:underline"
                        :class="
                            feature.type === 'enterprise'
                                ? 'text-white hover:text-blue-200'
                                : 'text-brand hover:text-brand-hover'
                        "
                    >
                        {{ feature.ctaText }}
                        <svg
                            class="ml-1 h-4 w-4"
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
            </div>
        </div>
    </section>
</template>
