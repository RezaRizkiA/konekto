<script setup lang="ts">
import { Building2, User, ArrowRight } from "lucide-vue-next";
import { Link } from "@inertiajs/vue3";
</script>

<template>
    <section
        class="border-b-2 border-black bg-[#FDFCF8] py-24 relative overflow-hidden"
    >
        <!-- Background Noise Texture (Consistent with Hero) -->
        <div
            class="pointer-events-none absolute inset-0 -z-10 opacity-[0.03] mix-blend-multiply"
            style="
                background-image: url(&quot;data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E&quot;);
            "
        ></div>

        <div class="mx-auto max-w-[1440px] px-6 lg:px-12 relative z-10">
            <!-- Section Header -->
            <div
                class="mb-20 flex flex-col justify-between gap-12 md:flex-row md:items-end"
            >
                <div class="relative">
                    <!-- Decorative element -->
                    <div
                        class="hidden absolute -left-6 top-2 h-20 w-1 bg-primary md:block"
                    ></div>

                    <div class="mb-4 flex items-center gap-3">
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-sm bg-black text-[10px] font-bold text-white"
                            >02</span
                        >
                        <span
                            class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500"
                            >Service Offerings</span
                        >
                    </div>
                    <h2
                        class="flex flex-col text-5xl font-black uppercase leading-[0.85] tracking-tighter text-black md:text-7xl"
                    >
                        Choose
                        <span
                            class="stroke-text text-transparent"
                            style="-webkit-text-stroke: 1px black"
                            >Your Path</span
                        >
                    </h2>
                </div>
                <p
                    class="max-w-md border-l-2 border-gray-200 pb-2 pl-6 text-sm font-medium leading-relaxed text-gray-600 md:border-none md:pl-0"
                >
                    Whether you need enterprise-grade scaling or personal
                    mentorship, we have the framework to support your growth.
                    Select the tier that fits your ambition.
                </p>
            </div>

            <!-- Cards Grid -->
            <div class="grid gap-12 lg:grid-cols-2 lg:gap-8">
                <!-- Card 1: Enterprise (Dark Theme) -->
                <div class="group relative">
                    <!-- Hard Shadow Block -->
                    <div
                        class="absolute inset-0 translate-x-3 translate-y-3 border-2 border-black bg-primary transition-transform duration-300 group-hover:translate-x-3 group-hover:translate-y-3 md:translate-x-5 md:translate-y-5"
                    ></div>

                    <!-- Main Card -->
                    <div
                        class="relative flex h-full flex-col justify-between overflow-hidden border-2 border-black bg-black p-8 transition-transform duration-300 group-hover:-translate-x-1 group-hover:-translate-y-1 md:p-12"
                    >
                        <!-- Decorative Grid -->
                        <div
                            class="pointer-events-none absolute right-0 top-0 h-full w-full opacity-20"
                            style="
                                background-image: radial-gradient(
                                    circle,
                                    #555 1px,
                                    transparent 1px
                                );
                                background-size: 24px 24px;
                            "
                        ></div>

                        <div class="relative z-10">
                            <div class="mb-12 flex items-start justify-between">
                                <div
                                    class="rounded-full border border-black bg-white px-4 py-1.5 shadow-[2px_2px_0px_0px_rgba(255,255,255,0.3)]"
                                >
                                    <span
                                        class="text-xs font-bold uppercase tracking-widest text-black"
                                        >Enterprise</span
                                    >
                                </div>
                                <Building2
                                    class="text-6xl text-white opacity-50 transition-opacity group-hover:opacity-100 h-16 w-16 stroke-1"
                                />
                            </div>

                            <h3
                                class="mb-6 text-4xl font-black uppercase leading-none tracking-tighter text-white md:text-5xl"
                            >
                                Corporate<br />Solutions
                            </h3>
                            <div class="mb-6 h-1 w-12 bg-primary"></div>
                            <p
                                class="mb-8 max-w-sm font-medium leading-relaxed text-gray-400"
                            >
                                Scale your team's capability with on-demand
                                audits, workshops, and corporate training
                                designed for high-growth orgs.
                            </p>
                        </div>

                        <div
                            class="relative z-10 mt-auto flex items-end justify-between border-t border-gray-800 pt-8"
                        >
                            <div>
                                <p
                                    class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-500"
                                >
                                    Starting from
                                </p>
                                <p class="text-3xl font-black text-white">
                                    $1,200
                                    <span
                                        class="text-sm font-normal text-gray-500"
                                        >/ session</span
                                    >
                                </p>
                            </div>
                            <Link
                                href="#enterprise"
                                class="flex h-14 w-14 items-center justify-center border border-black bg-primary shadow-[4px_4px_0px_0px_rgba(255,255,255,0.2)] transition-colors duration-300 group-hover:bg-white"
                            >
                                <ArrowRight
                                    class="text-2xl text-white transition-colors group-hover:text-black"
                                />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Individual (Light Theme) -->
                <div class="group relative">
                    <!-- Hard Shadow Block -->
                    <div
                        class="absolute inset-0 translate-x-3 translate-y-3 border-2 border-black bg-black transition-transform duration-300 group-hover:translate-x-3 group-hover:translate-y-3 md:translate-x-5 md:translate-y-5"
                    ></div>

                    <!-- Main Card -->
                    <div
                        class="relative flex h-full flex-col justify-between border-2 border-black bg-white p-8 transition-transform duration-300 group-hover:-translate-x-1 group-hover:-translate-y-1 md:p-12"
                    >
                        <div class="relative z-10">
                            <div class="mb-12 flex items-start justify-between">
                                <div
                                    class="rounded-full border border-black bg-black px-4 py-1.5 shadow-[2px_2px_0px_0px_rgba(0,0,0,0.2)]"
                                >
                                    <span
                                        class="text-xs font-bold uppercase tracking-widest text-white"
                                        >Individual</span
                                    >
                                </div>
                                <User
                                    class="text-6xl text-black transition-transform group-hover:scale-110 h-16 w-16 stroke-1"
                                />
                            </div>

                            <h3
                                class="mb-6 text-4xl font-black uppercase leading-none tracking-tighter text-black md:text-5xl"
                            >
                                1:1<br />Mentorship
                            </h3>
                            <div class="mb-6 h-1 w-12 bg-black"></div>
                            <p
                                class="mb-8 max-w-sm font-medium leading-relaxed text-gray-600"
                            >
                                Accelerate your career with private sessions
                                from industry leaders who have walked the path
                                before you.
                            </p>
                        </div>

                        <div
                            class="relative z-10 mt-auto flex items-end justify-between border-t border-gray-200 pt-8"
                        >
                            <div>
                                <p
                                    class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400"
                                >
                                    Sessions from
                                </p>
                                <p class="text-3xl font-black text-black">
                                    $50
                                    <span
                                        class="text-sm font-normal text-gray-500"
                                        >/ hour</span
                                    >
                                </p>
                            </div>
                            <Link
                                href="#experts"
                                class="flex h-14 w-14 items-center justify-center border border-black bg-black shadow-[4px_4px_0px_0px_rgba(0,0,0,0.2)] transition-colors duration-300 group-hover:bg-primary"
                            >
                                <ArrowRight class="text-2xl text-white" />
                            </Link>
                        </div>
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
