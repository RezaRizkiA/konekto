<script setup lang="ts">
// Benefits/Why Choose Us section - replaces old Enterprise section
interface Benefit {
    icon: string;
    title: string;
    description: string;
}

const benefits: Benefit[] = [
    {
        icon: "verified",
        title: "Strictly Vetted",
        description:
            "We accept less than 1% of applicants. Every expert goes through a rigorous interview and verification process.",
    },
    {
        icon: "lock",
        title: "Secure & Confidential",
        description:
            "Your sessions are private. Enterprise-grade encryption and optional NDAs ensure your strategy stays safe.",
    },
    {
        icon: "satisfaction",
        title: "Satisfaction Guarantee",
        description:
            "Not happy with your session? Let us know within 24 hours and we'll refund your money or find you a new expert.",
    },
];
</script>

<template>
    <section
        id="enterprise"
        class="mx-auto max-w-7xl px-6 py-24 lg:px-8 bg-bg-primary"
    >
        <div class="mx-auto max-w-2xl text-center">
            <h2
                class="text-3xl font-bold tracking-tight text-text-primary sm:text-4xl"
            >
                Why industry leaders choose Konekto
            </h2>
            <p class="mt-4 text-lg text-text-secondary">
                We take the friction out of finding and booking top-tier talent.
            </p>
        </div>

        <div class="mt-16 grid gap-12 sm:grid-cols-2 lg:grid-cols-3">
            <!-- Benefit 1: Verified -->
            <div class="flex flex-col items-center text-center">
                <div
                    class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-brand-light text-brand"
                >
                    <svg
                        class="h-8 w-8"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                        />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-text-primary">
                    {{ benefits[0].title }}
                </h3>
                <p class="mt-4 text-base leading-7 text-text-secondary">
                    {{ benefits[0].description }}
                </p>
            </div>

            <!-- Benefit 2: Lock -->
            <div class="flex flex-col items-center text-center">
                <div
                    class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-brand-light text-brand"
                >
                    <svg
                        class="h-8 w-8"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                        />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-text-primary">
                    {{ benefits[1].title }}
                </h3>
                <p class="mt-4 text-base leading-7 text-text-secondary">
                    {{ benefits[1].description }}
                </p>
            </div>

            <!-- Benefit 3: Satisfaction -->
            <div class="flex flex-col items-center text-center">
                <div
                    class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-brand-light text-brand"
                >
                    <svg
                        class="h-8 w-8"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-text-primary">
                    {{ benefits[2].title }}
                </h3>
                <p class="mt-4 text-base leading-7 text-text-secondary">
                    {{ benefits[2].description }}
                </p>
            </div>
        </div>
    </section>
</template>
