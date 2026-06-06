<script setup lang="ts">
import { ref, computed, watch, nextTick } from "vue";
import {
    User,
    Briefcase,
    UserPlus,
    Search,
    CalendarCheck,
    CreditCard,
    MonitorPlay,
    Settings2,
    CalendarDays,
    BellRing,
    ScreenShare,
} from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";

type TabKey = "user" | "expert";

const activeTab = ref<TabKey>("user");

const userSteps = [
    {
        number: "01",
        icon: Search,
        title: "Find your Expert",
        description:
            "Discover your ideal consultant using smart search and category filters, then browse their real-time availability to find the perfect match.",
    },
    {
        number: "02",
        icon: CreditCard,
        title: "Book & Pay Instantly",
        description:
            "Secure your preferred time slot and complete your checkout seamlessly with our secure, auto-verified digital payment gateway.",
    },
    {
        number: "03",
        icon: MonitorPlay,
        title: "Start Your Consultation",
        description:
            "Once payment is confirmed, jump straight into a focused session with your expert on the agreed virtual platform.",
    },
];

const expertSteps = [
    {
        number: "01",
        icon: UserPlus,
        title: "Monetize Your Expertise",
        description:
            "Set your own rates and get paid for the insights you already have. Complete your professional portfolio and control your pricing flexibly directly from your dashboard.",
    },
    {
        number: "02",
        icon: Settings2,
        title: "Control Your Schedules",
        description:
            "Define your availability slots to eliminate messy scheduling conflicts. Get instant automated notifications the moment a client books a session, and confirm it with a single click.",
    },
    {
        number: "03",
        icon: CalendarDays,
        title: "Earn from 1:1 Advice",
        description:
            "Track your active agenda smoothly through your dashboard and jump straight into focused 1:1 consultation sessions on your preferred external virtual platform.",
    }
];

const activeSteps = computed(() =>
    activeTab.value === "user" ? userSteps : expertSteps,
);

// GSAP scroll reveals
const { reveal, stagger, animate } = useScrollReveal();

reveal(".hiw-heading", { y: 30 });
reveal(".hiw-subtext", { y: 20, delay: 0.1 });
reveal(".hiw-tabs", { y: 16, delay: 0.2 });
stagger(".hiw-grid", ".step-card", { stagger: 0.12, delay: 0.1 });

// Re-animate cards on tab switch
watch(activeTab, () => {
    nextTick(() => {
        animate(".step-card", { y: 24, stagger: 0.1, duration: 0.5 });
    });
});
</script>

<template>
    <section id="how-it-works" class="bg-surface py-20 relative overflow-hidden flex flex-col justify-center">
        <div class="app-container relative z-10">
            <!-- Section Header -->
            <div class="flex flex-col items-center text-center mb-12 lg:mb-16">
                <h2
                    class="hiw-heading max-w-3xl mb-4 sm:mb-6 font-sans text-2xl sm:text-3xl md:text-4xl lg:text-5xl 2xl:text-6xl font-semibold leading-tight text-on-surface"
                >
                    How it Works
                </h2>
                <p
                    class="hiw-subtext sm:max-w-md lg:max-w-2xl text-xs sm:text-sm lg:text-base xl:text-lg text-on-surface-variant leading-relaxed"
                >
                    From sign-up to your first session — a simple, transparent
                    process designed to get you productive without any friction.
                </p>
            </div>

            <!-- Tab Toggle -->
            <div class="hiw-tabs mb-10 flex justify-center">
                <div class="inline-flex border-2 border-outline rounded-sm overflow-hidden">
                    <button
                        @click="activeTab = 'user'"
                        class="flex items-center gap-2.5 px-6 py-3 text-sm font-bold uppercase tracking-wider transition-colors duration-200"
                        :class="
                            activeTab === 'user'
                                ? 'bg-on-surface text-inverse-on-surface'
                                : 'bg-surface text-on-surface hover:bg-surface-container-low'
                        "
                    >
                        <User class="h-4 w-4" />
                        For Users
                    </button>
                    <!-- Divider -->
                    <div class="w-px bg-outline"></div>
                    <button
                        @click="activeTab = 'expert'"
                        class="flex items-center gap-2.5 px-6 py-3 text-sm font-bold uppercase tracking-wider transition-colors duration-200"
                        :class="
                            activeTab === 'expert'
                                ? 'bg-on-surface text-inverse-on-surface'
                                : 'bg-surface text-on-surface hover:bg-surface-container-low'
                        "
                    >
                        <Briefcase class="h-4 w-4" />
                        For Experts
                    </button>
                </div>
            </div>

            <!-- Steps Grid -->
            <Transition name="tab-fade" mode="out-in">
                <div
                    :key="activeTab"
                    class="hiw-grid grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-0"
                >
                    <div
                        v-for="(step, index) in activeSteps"
                        :key="index"
                        class="step-card relative flex"
                    >
                        <!-- Card -->
                        <div
                            class="group relative flex-1 flex flex-col justify-between rounded-2xl border border-outline-variant bg-surface-container-lowest p-7 xl:p-9 transition-all duration-400 ease-out hover:-translate-y-2 hover:shadow-modern-lg hover:border-primary/40 lg:rounded-none lg:border-outline-variant/60"
                            :class="{
                                'lg:rounded-l-2xl': index === 0,
                                'lg:rounded-r-2xl': index === activeSteps.length - 1,
                                'lg:border-l-0': index > 0,
                            }"
                        >
                            <!-- Hover top accent reveal -->
                            <div
                                class="absolute inset-x-0 top-0 h-0.5 bg-primary rounded-t-2xl origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-500 ease-out"
                            ></div>

                            <div class="relative z-10">
                                <!-- Icon + Number Row -->
                                <div class="mb-8 flex items-start justify-between">
                                    <!-- Icon Container with Glow -->
                                    <div class="relative">
                                        <div
                                            class="absolute inset-0 rounded-xl bg-primary/0 blur-lg transition-all duration-500 group-hover:bg-primary/20 group-hover:scale-150"
                                        ></div>
                                        <div
                                            class="relative flex h-12 w-12 items-center justify-center rounded-xl border border-outline-variant bg-surface text-on-surface-variant transition-all duration-400 ease-out group-hover:bg-primary group-hover:text-on-primary group-hover:border-primary group-hover:scale-110 group-hover:shadow-glow-primary"
                                        >
                                            <component
                                                :is="step.icon"
                                                class="h-5 w-5 transition-transform duration-400 group-hover:scale-110"
                                            />
                                        </div>
                                    </div>

                                    <!-- Step Number -->
                                    <span
                                        class="font-mono text-4xl font-black text-surface-container-highest/60 transition-all duration-400 select-none group-hover:text-primary/15 group-hover:scale-110 group-hover:tracking-wider"
                                    >
                                        {{ step.number }}
                                    </span>
                                </div>

                                <!-- Title -->
                                <h3
                                    class="mb-3 text-base font-bold text-on-surface leading-snug tracking-tight transition-colors duration-300 group-hover:text-primary"
                                >
                                    {{ step.title }}
                                </h3>

                                <!-- Accent line with hover grow -->
                                <div
                                    class="mb-4 h-0.5 w-8 bg-primary/60 rounded-full transition-all duration-500 ease-out group-hover:w-16 group-hover:bg-primary"
                                ></div>

                                <!-- Description -->
                                <p
                                    class="text-sm leading-relaxed text-on-surface-variant"
                                >
                                    {{ step.description }}
                                </p>
                            </div>

                            <!-- Bottom grow line -->
                            <div
                                class="mt-8 h-px w-0 bg-linear-to-r from-primary to-primary/0 transition-all duration-700 ease-out group-hover:w-full"
                            ></div>
                        </div>

                        <!-- Connector dots (visible on lg between cards, not after last) -->
                        <div
                            v-if="index < activeSteps.length - 1"
                            class="hidden lg:flex items-center justify-center w-0 relative z-20"
                        >
                            <div class="absolute flex items-center gap-0.5">
                                <div class="w-1.5 h-1.5 rounded-full bg-primary/40"></div>
                                <div class="w-1 h-1 rounded-full bg-primary/25"></div>
                                <div class="w-0.5 h-0.5 rounded-full bg-primary/15"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>
    </section>
</template>

<style scoped>
/* Tab fade transition (Vue) */
.tab-fade-enter-active,
.tab-fade-leave-active {
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}

.tab-fade-enter-from {
    opacity: 0;
    transform: translateY(8px);
}

.tab-fade-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}
</style>
