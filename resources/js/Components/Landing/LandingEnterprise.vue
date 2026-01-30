<script setup lang="ts">
import { ShieldCheck, Lock, Smile } from "lucide-vue-next";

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
                    <ShieldCheck class="h-8 w-8" />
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
                    <Lock class="h-8 w-8" />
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
                    <Smile class="h-8 w-8" />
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
