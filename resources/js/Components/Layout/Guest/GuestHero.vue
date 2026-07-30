<script setup lang="ts">
import { Link, router, usePage } from "@inertiajs/vue3";
import { Search } from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";

const { reveal } = useScrollReveal();
const page = usePage();

const trustedCompanies = [
    {
        name: "BRI",
        logo:
            ((page.props.asset_url as string) || "") +
            "/images/company/bank_bri.svg",
    },
    {
        name: "Telkomsel",
        logo:
            ((page.props.asset_url as string) || "") +
            "/images/company/Telkomsel_idIm1_cNgs_1.svg",
    },
    {
        name: "Indofood",
        logo:
            ((page.props.asset_url as string) || "") +
            "/images/company/Indofood_id9KXr8AT4_1.svg",
    },
];

const handleFindExpert = (): void => {
    router.visit(route("experts.index", { autofocus: 1 }));
};

reveal(".hero-eyebrow", { immediate: true, y: 12, duration: 0.5 });
reveal(".hero-heading", { immediate: true, y: 20, duration: 0.65 });
reveal(".hero-subtext", { immediate: true, delay: 0.1, y: 16 });
reveal(".hero-actions", { immediate: true, delay: 0.2, y: 16 });
reveal(".hero-visual", {
    immediate: true,
    delay: 0.25,
    y: 24,
    duration: 0.75,
});
</script>

<template>
    <section
        class="w-full bg-canvas py-20 font-sans text-ink md:py-24 lg:py-28"
    >
        <div class="app-container">
            <div
                class="grid grid-cols-1 items-center gap-12 lg:grid-cols-2 lg:gap-16"
            >
                <div>
                    <p class="hero-eyebrow mb-6 text-sm font-medium text-muted">
                        Expert guidance, exactly when you need it
                    </p>

                    <h1
                        class="hero-heading max-w-2xl text-4xl font-medium leading-[1.1] text-ink sm:text-5xl"
                    >
                        Make better decisions with the right expert beside you.
                    </h1>

                    <p
                        class="hero-subtext mt-6 max-w-144 text-lg font-normal leading-8 text-body sm:text-xl"
                    >
                        Find verified specialists, compare their consultation
                        focus and availability, then book a focused session
                        without the usual back and forth.
                    </p>

                    <div class="hero-actions mt-10 max-w-[42rem]">
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <button
                                type="button"
                                @click="handleFindExpert"
                                class="inline-flex min-h-14 items-center justify-center gap-3 rounded-xl bg-ink px-8 text-base font-medium text-canvas transition-colors hover:bg-ink-active focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 shadow-sm"
                            >
                                <Search class="h-5 w-5" aria-hidden="true" />
                                Find an Expert
                            </button>
                        </div>

                        <div
                            class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center"
                        >
                            <div class="flex -space-x-2">
                                <span
                                    v-for="company in trustedCompanies"
                                    :key="company.name"
                                    class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-canvas bg-canvas p-2 shadow-sm"
                                >
                                    <img
                                        :src="company.logo"
                                        :alt="company.name"
                                        class="h-full w-full object-contain"
                                    />
                                </span>
                            </div>

                            <div class="text-sm text-muted">
                                <p class="font-medium text-ink">
                                    Trusted by 323+ Institutionsas as
                                    Collaborative Technology Partners
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hero-visual relative">
                    <div
                        class="overflow-hidden rounded-xl border border-hairline bg-surface-soft"
                    >
                        <img
                            :src="
                                ((page.props.asset_url as string) || '') +
                                '/images/bg/banner.webp'
                            "
                            alt="A consulting team collaborating around project plans in a bright office"
                            class="aspect-4/3 h-full w-full object-cover lg:h-125"
                            width="1365"
                            height="768"
                            fetchpriority="high"
                            decoding="async"
                        />
                    </div>

                    <div
                        class="absolute -bottom-6 left-6 right-6 rounded-xl border border-hairline bg-canvas p-5 sm:left-8 sm:right-auto sm:max-w-[24rem]"
                    >
                        <p class="text-sm font-medium text-ink">
                            From expertise to a booked session in one clear
                            flow.
                        </p>
                        <p class="mt-1 text-sm leading-6 text-muted">
                            Review fit, packages, and schedules before you
                            commit.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
