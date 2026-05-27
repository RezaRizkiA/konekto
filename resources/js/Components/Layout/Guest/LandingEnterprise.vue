<script setup lang="ts">
import {
    Brain,
    BadgeCheck,
    Zap,
    Receipt,
    Building2,
    Shield,
} from "lucide-vue-next";

// "Why Choose Us" / System Advantage Section
const features = [
    {
        number: "01",
        icon: Brain,
        title: "Curated Matching",
        description:
            "Stop sifting through profiles. Our AI-driven matching combined with human vetting ensures you find the perfect expert for your specific context.",
    },
    {
        number: "02",
        icon: BadgeCheck,
        title: "Top 1% Talent",
        description:
            "Rigorous vetting process. We accept less than 1% of applicants to ensure you only work with proven industry leaders and practitioners.",
    },
    {
        number: "03",
        icon: Zap,
        title: "Speed to Insight",
        description:
            "Don't wait weeks for a consultation. Book directly on expert calendars and get answers within 24 hours.",
    },
    {
        number: "04",
        icon: Receipt,
        title: "Ease of Billing",
        description:
            "One contract, one monthly invoice. We handle payouts, tax forms, compliance, and currency conversions so your finance team stays happy.",
    },
    {
        number: "05",
        icon: Building2,
        title: "Enterprise Solutions",
        description:
            "Custom frameworks, dedicated account managers, and bulk hour packages designed for high-growth organizations scaling their teams.",
    },
    {
        number: "06",
        icon: Shield,
        title: "Secure Platform",
        description:
            "Enterprise-grade security, NDA protection, and satisfaction guarantees on every session. Your intellectual property is safe with us.",
    },
];
</script>

<template>
    <section
        id="enterprise"
        class="bg-[#FDFCF8] border-b-2 border-black relative"
    >
        <div class="mx-auto max-w-360">
            <!-- Section Intro -->
            <div
                class="p-8 lg:p-12 border-x-0 lg:border-x-2 border-black flex flex-col md:flex-row justify-between items-end gap-6 bg-white"
            >
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <span
                            class="w-3 h-3 bg-primary border border-black"
                        ></span>
                        <span
                            class="text-xs font-bold uppercase tracking-widest text-gray-500"
                            >Why Konekto</span
                        >
                    </div>
                    <h2
                        class="text-4xl md:text-5xl font-black uppercase tracking-tighter text-black leading-none"
                    >
                        System
                        <span
                            class="stroke-text text-transparent"
                            style="-webkit-text-stroke: 1px black"
                            >Advantage</span
                        >
                    </h2>
                </div>
                <p class="max-w-md text-sm font-medium text-gray-600">
                    Built for speed, quality, and scale. We remove the friction
                    from connecting with expertise so you can focus on
                    execution.
                </p>
            </div>

            <!-- Grid with Gap Borders -->
            <!-- We use bg-black on the container and gap-0.5 to create the borders between white items -->
            <div
                class="bg-black border-2 border-black gap-0.5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="(item, index) in features"
                    :key="index"
                    class="group relative p-8 lg:p-12 bg-[#FDFCF8] hover:bg-white transition-colors duration-300 flex flex-col justify-between"
                >
                    <div>
                        <div class="mb-8 flex justify-between items-start">
                            <div
                                class="w-12 h-12 bg-white text-black flex items-center justify-center border-2 border-black shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] group-hover:translate-x-1 group-hover:translate-y-1 group-hover:shadow-none transition-all group-hover:bg-primary group-hover:text-white"
                            >
                                <component
                                    :is="item.icon"
                                    class="text-2xl h-6 w-6"
                                />
                            </div>
                            <span
                                class="font-mono text-3xl font-black text-gray-200 group-hover:text-black/10 transition-colors"
                            >
                                {{ item.number }}
                            </span>
                        </div>
                        <h3
                            class="text-xl font-black text-black uppercase tracking-tight mb-4"
                        >
                            {{ item.title }}
                        </h3>
                        <p
                            class="text-sm font-medium text-gray-600 leading-relaxed"
                        >
                            {{ item.description }}
                        </p>
                    </div>

                    <!-- Hover Line Animation -->
                    <div
                        class="w-0 group-hover:w-full h-1 bg-primary mt-8 transition-all duration-500"
                    ></div>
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
