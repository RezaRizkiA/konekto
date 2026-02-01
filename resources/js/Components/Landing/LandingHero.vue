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
            class="pointer-events-none absolute inset-0 z-0 opacity-[0.03] mix-blend-multiply"
            style="
                background-image: url(&quot;data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E&quot;);
            "
        ></div>

        <div class="relative z-10 flex flex-1 flex-col lg:flex-row">
            <!-- LEFT COLUMN: Typography & Content (Matched to Navbar 60%) -->
            <div
                class="relative z-20 flex w-full flex-col overflow-hidden border-r-0 border-black bg-[#FDFCF8] lg:w-[60%] lg:border-r-2"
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
                        <span
                            class="text-xs font-bold uppercase tracking-widest text-black"
                            >Singapore, SG</span
                        >
                    </div>
                </div>

                <!-- Content Area -->
                <div
                    class="relative z-10 flex flex-1 flex-col justify-center px-6 py-12 lg:px-12 lg:py-0"
                >
                    <!-- Headline -->
                    <h1
                        class="mb-10 flex flex-col text-left font-black uppercase leading-[0.85] tracking-tighter text-black drop-shadow-sm"
                    >
                        <span class="text-[15vw] lg:text-[8vw] xl:text-[9vw]">
                            UNLOCK
                        </span>
                        <span
                            class="stroke-text relative ml-2 text-[15vw] text-transparent lg:ml-8 lg:text-[8vw] xl:text-[9vw]"
                            style="-webkit-text-stroke: 2px black"
                        >
                            YOUR
                            <!-- Decorative squiggly line -->
                            <svg
                                class="absolute -right-16 top-1/2 h-12 w-24 text-primary max-xl:hidden"
                                viewBox="0 0 100 50"
                            >
                                <path
                                    d="M0 25 Q 25 0 50 25 T 100 25"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="8"
                                />
                            </svg>
                        </span>
                        <span class="text-[15vw] lg:text-[8vw] xl:text-[9vw]">
                            POTENTIAL
                        </span>
                    </h1>

                    <!-- Subtext & CTA -->
                    <div
                        class="flex flex-col items-start gap-8 sm:flex-row lg:pl-2"
                    >
                        <p
                            class="max-w-xs rounded-lg bg-[#FDFCF8]/50 p-2 text-sm font-medium leading-6 text-gray-600 backdrop-blur-sm"
                        >
                            We offer a curated collection of industry leaders
                            designed to help you express your unique personality
                            and professional capability.
                        </p>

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

            <!-- RIGHT COLUMN: Full Bleed Image (Matched to Navbar 40%) -->
            <div
                class="group relative min-h-[50vh] w-full overflow-hidden border-t-2 border-black bg-black lg:min-h-auto lg:w-[40%] lg:border-t-0"
            >
                <!-- Slider Implementation -->
                <div
                    v-for="(img, index) in heroImages"
                    :key="img.id"
                    class="absolute inset-0 h-full w-full transition-all duration-1500 ease-in-out"
                    :class="
                        index === currentSlide
                            ? 'z-10 opacity-100'
                            : 'z-0 opacity-0'
                    "
                >
                    <img
                        :src="img.url"
                        :alt="img.name"
                        class="h-full w-full object-cover grayscale contrast-125 transition-transform duration-8000 ease-linear"
                        :class="
                            index === currentSlide ? 'scale-100' : 'scale-110'
                        "
                    />
                    <!-- Subtle Gradient Overlay -->
                    <div
                        class="absolute inset-0 bg-linear-to-t from-black/60 via-transparent to-transparent opacity-60"
                    ></div>
                </div>

                <!-- Badge - Positioned Top Left of Right Column -->
                <div
                    class="absolute left-6 top-6 z-30 hidden animate-spin-slow lg:block"
                >
                    <div
                        class="relative flex h-32 w-32 items-center justify-center"
                    >
                        <!-- Starburst -->
                        <svg
                            viewBox="0 0 200 200"
                            class="absolute inset-0 h-full w-full text-[#135bec] drop-shadow-xl"
                            fill="currentColor"
                        >
                            <polygon
                                points="100,0 130,35 170,30 165,70 200,100 165,130 170,170 130,165 100,200 70,165 30,170 35,130 0,100 35,70 30,30 70,35"
                            />
                        </svg>
                        <!-- Text Path -->
                        <svg
                            viewBox="0 0 200 200"
                            class="absolute inset-0 h-full w-full"
                        >
                            <defs>
                                <path
                                    id="textCircle"
                                    d="M 100, 100 m -60, 0 a 60,60 0 1,1 120,0 a 60,60 0 1,1 -120,0"
                                />
                            </defs>
                            <text
                                class="fill-white text-[12px] font-black uppercase tracking-[0.24em]"
                                style="font-weight: 900"
                            >
                                <textPath
                                    href="#textCircle"
                                    startOffset="50%"
                                    text-anchor="middle"
                                >
                                    • Verified • Partner • Verified • Partner •
                                </textPath>
                            </text>
                        </svg>
                        <!-- Center Icon -->
                        <div
                            class="absolute flex h-10 w-10 items-center justify-center rounded-full border-2 border-[#135bec] bg-white"
                        >
                            <BadgeCheck class="text-xl text-black" />
                        </div>
                    </div>
                </div>

                <!-- Info Card - Floating Bottom Center/Left -->
                <div
                    class="absolute bottom-24 left-6 right-6 z-20 lg:left-12 lg:right-auto lg:w-80"
                >
                    <div
                        v-for="(img, index) in heroImages"
                        :key="`text-${index}`"
                        class="absolute bottom-0 left-0 w-full transition-all duration-700"
                        :class="
                            index === currentSlide
                                ? 'translate-y-0 opacity-100'
                                : 'pointer-events-none translate-y-8 opacity-0'
                        "
                    >
                        <div
                            class="border-2 border-black bg-white p-6 shadow-[6px_6px_0px_0px_rgba(0,0,0,1)]"
                        >
                            <div class="mb-3 flex items-start justify-between">
                                <p
                                    class="font-mono text-[10px] uppercase tracking-widest text-gray-500"
                                >
                                    Featured Expert
                                </p>
                                <BadgeCheck class="h-5 w-5 text-primary" />
                            </div>

                            <p
                                class="mb-1 text-xl font-black uppercase leading-none text-black"
                            >
                                {{ img.name }}
                            </p>
                            <p
                                class="mb-4 text-xs font-bold uppercase tracking-wide text-gray-500"
                            >
                                {{ img.role }}
                            </p>

                            <div class="mb-4 h-1px w-full bg-gray-200"></div>

                            <p
                                class="text-sm italic leading-snug text-gray-800"
                            >
                                "{{ img.quote }}"
                            </p>
                        </div>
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
