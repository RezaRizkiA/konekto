<script setup lang="ts">
import { ref, onMounted, onUnmounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { ArrowRight, BadgeCheck, Star } from "lucide-vue-next";

// Hero Images Data
const heroImages = [
    {
        id: 1,
        url: "/images/people/people1.avif",
        name: "Sarah Jenkins",
        role: "Marketing VP",
        quote: "Growth is never by chance.",
    },
    {
        id: 2,
        url: "/images/people/people2.avif",
        name: "Elena Rodriguez",
        role: "Startup Legal",
        quote: "Build a foundation that lasts.",
    },
    {
        id: 3,
        url: "/images/people/people3.avif",
        name: "David Lin",
        role: "Product Lead",
        quote: "Product is about solving problems.",
    },
    {
        id: 4,
        url: "/images/people/people4.avif",
        name: "Robert Chen",
        role: "Investments",
        quote: "Capital strategy defines success.",
    },
];

const currentSlide = ref(0);
let timer: ReturnType<typeof setInterval>;

onMounted(() => {
    timer = setInterval(() => {
        currentSlide.value = (currentSlide.value + 1) % heroImages.length;
    }, 5000); // Slide changes every 5 seconds
});

onUnmounted(() => {
    clearInterval(timer);
});
</script>

<template>
    <section
        class="relative flex w-full flex-col overflow-hidden border-b-2 border-black bg-[#FDFCF8] lg:min-h-screen"
    >
        <!-- Noise Texture Overlay (Global) -->
        <div
            class="pointer-events-none absolute inset-0 z-0 opacity-[0.03] mix-blend-multiply noise-bg"
        ></div>

        <div class="relative z-10 flex flex-1 flex-col lg:flex-row">
            <!-- LEFT COLUMN: Typography & Content (Matched to Navbar 60%) -->
            <div
                class="relative z-20 flex w-full flex-col overflow-hidden border-r-0 border-black bg-[#FDFCF8] lg:w-full lg:border-r-2"
            >
                <!-- BACKGROUND SHADOW TEXT EFFECT -->
                <div
                    class="pointer-events-none absolute inset-0 z-0 flex select-none items-center justify-center overflow-hidden opacity-[0.04]"
                >
                    <div
                        class="flex -rotate-12 scale-150 flex-col items-center justify-center whitespace-nowrap leading-none"
                    >
                        <span
                            v-for="i in 12"
                            :key="i"
                            class="text-[12vh] font-black tracking-tighter text-black lg:text-[18vh]"
                        >
                            KONEKTO KONEKTO KONEKTO
                        </span>
                    </div>
                </div>

                <!-- Top Meta Line -->
                <div
                    class="relative z-10 flex w-full items-end justify-between border-b-2 border-black bg-[#FDFCF8]/90 px-6 py-4 backdrop-blur-sm lg:px-12"
                >
                    <span
                        class="text-xs font-bold uppercase tracking-widest text-gray-500"
                        >( Est. 2023 )</span
                    >
                    <div class="hidden gap-8 md:flex">
                        <span
                            class="text-xs font-bold uppercase tracking-widest text-black"
                            >Jakarta, ID</span
                        >
                    </div>
                </div>

                <!-- Content Area -->
                <div
                    class="relative z-10 flex flex-1 flex-col justify-center px-6 py-12 lg:px-12 lg:py-0"
                >
                    <!-- Headline -->
                    <h1
                        class="mb-10 flex flex-col text-center font-black uppercase leading-[0.85] tracking-tighter text-black drop-shadow-sm"
                    >
                        <span class="text-[15vw] lg:text-[8vw] xl:text-[9vw]">
                            CONNECT WITH
                        </span>
                        <span
                            class="stroke-text relative ml-2 text-[15vw] text-transparent lg:ml-8 lg:text-[8vw] xl:text-[9vw]"
                            style="-webkit-text-stroke: 2px black"
                        >
                            EXPERTS.
                        </span>
                        <span class="text-[15vw] lg:text-[8vw] xl:text-[9vw]">
                            ACCELERATE YOUR
                        </span>
                        <span
                            class="stroke-text relative ml-2 text-[15vw] text-transparent lg:ml-8 lg:text-[8vw] xl:text-[9vw]"
                            style="-webkit-text-stroke: 2px black"
                        >
                            GROWTH.
                        </span>
                    </h1>

                    <!-- CTA -->
                    <div
                        class="flex justify-center sm:flex-row"
                    >

                        <!-- CTA BUTTON -->
                        <Link
                            :href="route('register')"
                            class="group relative z-30 flex h-14 items-center gap-3 rounded-full bg-black px-8 text-white transition-all duration-300 hover:-translate-y-1 hover:bg-primary hover:shadow-[6px_6px_0px_0px_rgba(0,0,0,0.2)] shadow-[4px_4px_0px_0px_rgba(0,0,0,0.2)] lg:h-20 lg:gap-4 lg:px-12"
                        >
                            <span
                                class="text-sm font-bold uppercase tracking-widest lg:text-lg"
                                >Get Started</span
                            >
                            <ArrowRight
                                class="text-lg transition-transform group-hover:translate-x-1 lg:text-2xl"
                            />
                        </Link>
                    </div>
                </div>
            </div>

        </div>

        <!-- Bottom Ticker - Overlaying bottom edge -->
        <div
            class="relative z-30 w-full overflow-hidden border-t-2 border-black bg-white py-3"
        >
            <div
                class="flex animate-scroll items-center gap-12 whitespace-nowrap"
            >
                <div
                    v-for="i in 8"
                    :key="i"
                    class="flex items-center gap-12 opacity-100"
                >
                    <span
                        class="text-2xl font-black uppercase tracking-tighter text-black"
                    >
                        Unlock Your Potential
                    </span>
                    <span
                        class="h-4 w-4 rounded-full border border-black bg-primary"
                    ></span>
                    <span
                        class="stroke-text text-2xl font-black uppercase tracking-tighter text-transparent"
                        style="-webkit-text-stroke: 1px black"
                    >
                        Connect Globally
                    </span>
                    <Star class="h-6 w-6 text-black" fill="currentColor" />
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* .noise-bg {
    --noise: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E");
    background-image: var(--noise);
} */
.stroke-text {
    -webkit-text-fill-color: transparent;
    -webkit-text-stroke-width: 2px;
}
@keyframes spin-slow {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
.animate-spin-slow {
    animation: spin-slow 20s linear infinite;
}
@keyframes scroll {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-50%);
    }
}
.animate-scroll {
    animation: scroll 30s linear infinite;
}
</style>
