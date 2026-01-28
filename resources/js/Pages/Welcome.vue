<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();

const features = [
    {
        icon: "shield",
        title: "Strictly Vetted Experts",
        description:
            "Every consultant undergoes a rigorous multi-step verification process to ensure quality and expertise.",
    },
    {
        icon: "lock",
        title: "Secure Transactions",
        description:
            "Payment held in escrow and only released when you are satisfied with the consultation session.",
    },
    {
        icon: "calendar",
        title: "Instant Scheduling",
        description:
            "See real-time availability and book calls instantly. No more back-and-forth emails to find a time.",
    },
];

const trustedCompanies = [
    { name: "Acme Corp", icon: "building" },
    { name: "Infinite", icon: "infinity" },
    { name: "Peak", icon: "mountain" },
    { name: "Nexus", icon: "link" },
    { name: "Spark", icon: "bolt" },
];

const experts = [
    {
        name: "Dr. Emily Chen",
        role: "HR/Engineering at TechFlow",
        image: "/images/girl.png",
        skills: ["SaaS", "Architecture", "Scale"],
        price: 200,
        rating: 4.9,
    },
    {
        name: "James Wilson",
        role: "Senior Consultant at Blend",
        image: "/images/boy.png",
        skills: ["M&A", "Finance", "Growth"],
        price: 175,
        rating: 4.8,
    },
    {
        name: "Sophia Rodriguez",
        role: "CMO at StartupXYZ",
        image: "/images/girl2.png",
        skills: ["Branding", "Social", "PR"],
        price: 150,
        rating: 4.7,
    },
    {
        name: "Michael Chang",
        role: "Founder at GrowthLabs",
        image: "/images/boy2.png",
        skills: ["Fundraising", "Pitch", "MVP"],
        price: 225,
        rating: 4.9,
    },
];
</script>

<template>
    <Head title="Konekto - Connect with World-Class Industry Experts" />

    <div class="min-h-screen bg-white">
        <!-- Header -->
        <header
            class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-gray-100"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <!-- Logo -->
                    <div class="flex items-center gap-2">
                        <div
                            class="w-8 h-8 bg-emerald-500 rounded-lg flex items-center justify-center"
                        >
                            <span class="text-white font-bold text-sm">K</span>
                        </div>
                        <span class="text-xl font-bold text-gray-900"
                            >Konekto</span
                        >
                    </div>

                    <!-- Navigation -->
                    <nav class="hidden md:flex items-center gap-8">
                        <a
                            href="#experts"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors"
                            >Find Experts</a
                        >
                        <a
                            href="#enterprise"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors"
                            >Enterprise</a
                        >
                        <a
                            href="#about"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors"
                            >About</a
                        >
                    </nav>

                    <!-- Auth Buttons -->
                    <div class="flex items-center gap-3">
                        <template v-if="canLogin">
                            <Link
                                v-if="$page.props.auth.user"
                                :href="route('dashboard')"
                                class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors"
                            >
                                Dashboard
                            </Link>
                            <template v-else>
                                <Link
                                    :href="route('login')"
                                    class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors"
                                >
                                    Log in
                                </Link>
                                <Link
                                    v-if="canRegister"
                                    :href="route('register')"
                                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-emerald-500 rounded-lg hover:bg-emerald-600 transition-colors"
                                >
                                    Join as Expert
                                </Link>
                            </template>
                        </template>
                    </div>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <section
            class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-white pt-16 pb-20 lg:pt-24 lg:pb-32"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    <div>
                        <!-- Badge -->
                        <div
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium mb-6"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                            ></span>
                            NEW FEATURE LIVE
                        </div>

                        <!-- Headline -->
                        <h1
                            class="text-4xl sm:text-5xl lg:text-6xl font-bold text-gray-900 leading-tight mb-6"
                        >
                            Connect with
                            <span class="text-emerald-500">World-Class</span>
                            Industry Experts
                        </h1>

                        <!-- Subtext -->
                        <p class="text-lg text-gray-600 mb-8 max-w-lg">
                            Get instant video consultations with vetted
                            professionals. Solve complex problems with expert
                            guidance in minutes, not days.
                        </p>

                        <!-- CTA Buttons -->
                        <div class="flex flex-wrap gap-4 mb-8">
                            <Link
                                :href="route('register')"
                                class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-white bg-emerald-500 rounded-lg hover:bg-emerald-600 transition-colors shadow-lg shadow-emerald-500/25"
                            >
                                Find a Consultant
                            </Link>
                            <Link
                                :href="route('register.expert')"
                                class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Apply as Expert
                            </Link>
                        </div>

                        <!-- Search Bar -->
                        <div
                            class="flex items-center gap-3 p-2 bg-white rounded-xl border border-gray-200 shadow-sm max-w-lg"
                        >
                            <div class="flex-1 flex items-center gap-2 px-3">
                                <svg
                                    class="w-5 h-5 text-gray-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                    />
                                </svg>
                                <input
                                    type="text"
                                    placeholder="Try 'Marketing Strategy' or 'SEO'"
                                    class="w-full border-0 focus:ring-0 text-sm text-gray-900 placeholder-gray-400"
                                />
                            </div>
                            <button
                                class="px-4 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg hover:bg-gray-800 transition-colors"
                            >
                                Search
                            </button>
                        </div>

                        <!-- Trust Badges -->
                        <div
                            class="flex items-center gap-4 mt-6 text-xs text-gray-500"
                        >
                            <div class="flex items-center gap-1">
                                <svg
                                    class="w-4 h-4 text-emerald-500"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                No subscription required
                            </div>
                            <div class="flex items-center gap-1">
                                <svg
                                    class="w-4 h-4 text-emerald-500"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                Vetted professionals
                            </div>
                        </div>
                    </div>

                    <!-- Hero Images -->
                    <div class="relative hidden lg:block">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-4">
                                <div
                                    class="rounded-2xl overflow-hidden shadow-xl bg-gray-200 aspect-[4/5]"
                                >
                                    <img
                                        src="/images/boy.png"
                                        alt="Expert Consultant"
                                        class="w-full h-full object-cover"
                                    />
                                </div>
                            </div>
                            <div class="space-y-4 pt-8">
                                <div
                                    class="rounded-2xl overflow-hidden shadow-xl bg-gray-200 aspect-[4/3]"
                                >
                                    <img
                                        src="/images/girl.png"
                                        alt="Professional Expert"
                                        class="w-full h-full object-cover"
                                    />
                                </div>
                                <div
                                    class="rounded-2xl overflow-hidden shadow-xl bg-gray-200 aspect-[4/3]"
                                >
                                    <img
                                        src="/images/boy2.png"
                                        alt="Industry Mentor"
                                        class="w-full h-full object-cover"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Trusted By Section -->
        <section class="py-12 bg-gray-50 border-y border-gray-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <p
                    class="text-center text-xs font-medium text-gray-400 uppercase tracking-wider mb-8"
                >
                    Trusted by Industry Leaders
                </p>
                <div
                    class="flex flex-wrap items-center justify-center gap-8 md:gap-16"
                >
                    <div
                        v-for="company in trustedCompanies"
                        :key="company.name"
                        class="flex items-center gap-2 text-gray-500"
                    >
                        <!-- Building Icon -->
                        <svg
                            v-if="company.icon === 'building'"
                            class="w-5 h-5"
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
                        <!-- Infinity Icon -->
                        <svg
                            v-else-if="company.icon === 'infinity'"
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"
                            />
                        </svg>
                        <!-- Mountain Icon -->
                        <svg
                            v-else-if="company.icon === 'mountain'"
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M5 3l7 9 7-9M5 21l7-9 7 9"
                            />
                        </svg>
                        <!-- Link Icon -->
                        <svg
                            v-else-if="company.icon === 'link'"
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"
                            />
                        </svg>
                        <!-- Bolt Icon -->
                        <svg
                            v-else
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z"
                            />
                        </svg>
                        <span class="text-sm font-medium">{{
                            company.name
                        }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Why Choose Us Section -->
        <section id="about" class="py-20 lg:py-32">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <h2
                        class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4"
                    >
                        Why Professionals Choose Konekto
                    </h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        We handle the logistics so you can focus on the
                        knowledge transfer.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-8">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="text-center p-8"
                    >
                        <!-- Icon -->
                        <div
                            class="inline-flex items-center justify-center w-14 h-14 rounded-xl bg-emerald-50 text-emerald-600 mb-6"
                        >
                            <svg
                                v-if="feature.icon === 'shield'"
                                class="w-7 h-7"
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
                            <svg
                                v-else-if="feature.icon === 'lock'"
                                class="w-7 h-7"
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
                            <svg
                                v-else
                                class="w-7 h-7"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                />
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">
                            {{ feature.title }}
                        </h3>
                        <p class="text-gray-600">{{ feature.description }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Top Rated Consultants Section -->
        <section id="experts" class="py-20 lg:py-32 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-12">
                    <div>
                        <h2
                            class="text-3xl sm:text-4xl font-bold text-gray-900 mb-2"
                        >
                            Top Rated Consultants
                        </h2>
                        <p class="text-gray-600">
                            Book a session with industry leaders today.
                        </p>
                    </div>
                    <a
                        href="#"
                        class="hidden md:inline-flex items-center gap-2 text-emerald-600 font-medium hover:text-emerald-700 transition-colors"
                    >
                        View all experts
                        <svg
                            class="w-4 h-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </a>
                </div>

                <!-- Expert Cards -->
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div
                        v-for="expert in experts"
                        :key="expert.name"
                        class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-lg transition-shadow"
                    >
                        <!-- Avatar & Price -->
                        <div class="flex items-start justify-between mb-4">
                            <div
                                class="w-16 h-16 rounded-full overflow-hidden bg-gray-200"
                            >
                                <img
                                    :src="expert.image"
                                    :alt="expert.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div class="text-right">
                                <span
                                    class="text-[10px] text-gray-400 uppercase tracking-wider"
                                    >STARTING</span
                                >
                                <div
                                    class="inline-flex items-center gap-0.5 px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium"
                                >
                                    <span class="text-sm font-semibold"
                                        >${{ expert.price }}</span
                                    >/hr
                                </div>
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="mb-4">
                            <div class="flex items-center gap-2 mb-1">
                                <h3 class="font-semibold text-gray-900">
                                    {{ expert.name }}
                                </h3>
                                <div
                                    class="flex items-center gap-1 text-yellow-500"
                                >
                                    <svg
                                        class="w-4 h-4"
                                        fill="currentColor"
                                        viewBox="0 0 20 20"
                                    >
                                        <path
                                            d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                        />
                                    </svg>
                                    <span
                                        class="text-sm font-medium text-gray-700"
                                        >{{ expert.rating }}</span
                                    >
                                </div>
                            </div>
                            <p class="text-sm text-gray-500">
                                {{ expert.role }}
                            </p>
                        </div>

                        <!-- Skills -->
                        <div class="flex flex-wrap gap-2 mb-6">
                            <span
                                v-for="skill in expert.skills"
                                :key="skill"
                                class="px-2 py-1 text-xs font-medium text-gray-600 bg-gray-100 rounded-full"
                            >
                                {{ skill }}
                            </span>
                        </div>

                        <!-- Book Button -->
                        <button
                            class="w-full py-2.5 text-sm font-medium text-white bg-gray-900 rounded-lg hover:bg-gray-800 transition-colors"
                        >
                            Book Now
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Enterprise Section -->
        <section id="enterprise" class="py-20 lg:py-32 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Card Wrapper with Waves -->
                <div
                    class="relative bg-gray-50 rounded-3xl p-8 lg:p-12 overflow-hidden"
                >
                    <!-- Bottom Left Wave -->
                    <svg
                        class="absolute bottom-0 left-0 w-32 h-32 text-emerald-400/30"
                        viewBox="0 0 200 200"
                        fill="currentColor"
                    >
                        <path d="M0,200 Q50,150 0,100 Q50,50 0,0 L0,200 Z" />
                    </svg>

                    <!-- Top Right Wave -->
                    <svg
                        class="absolute top-0 right-0 w-40 h-40 text-emerald-400/40"
                        viewBox="0 0 200 200"
                        fill="currentColor"
                    >
                        <ellipse cx="200" cy="0" rx="120" ry="100" />
                    </svg>

                    <div
                        class="relative z-10 grid lg:grid-cols-2 gap-12 items-center"
                    >
                        <div>
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full bg-gray-900 text-white text-xs font-medium uppercase tracking-wider mb-6"
                            >
                                For Enterprise
                            </span>
                            <h2
                                class="text-3xl sm:text-4xl font-bold text-gray-900 mb-6"
                            >
                                Scale your team's knowledge base.
                            </h2>
                            <p class="text-gray-600 text-lg mb-8">
                                Give your employees on-demand access to the
                                world's best mentors. Bulk hours, centralized
                                billing, and dedicated account management.
                            </p>
                            <div class="flex flex-wrap gap-4">
                                <Link
                                    :href="route('register.client')"
                                    class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-white bg-gray-900 rounded-lg hover:bg-gray-800 transition-colors"
                                >
                                    Book Demo
                                </Link>
                                <a
                                    href="#"
                                    class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                                >
                                    Contact Sales
                                </a>
                            </div>
                        </div>

                        <!-- Dashboard Preview -->
                        <div class="relative">
                            <div
                                class="bg-white rounded-2xl p-6 shadow-xl border border-gray-100"
                            >
                                <div class="flex items-center gap-3 mb-6">
                                    <div
                                        class="w-10 h-10 rounded-lg bg-emerald-500 flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                            />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="text-gray-900 font-semibold">
                                            Enterprise Dashboard
                                        </h4>
                                        <p class="text-gray-500 text-sm">
                                            Team usage overview
                                        </p>
                                    </div>
                                </div>
                                <!-- Progress bars -->
                                <div class="space-y-3 mb-6">
                                    <div
                                        class="h-2 bg-gray-200 rounded-full overflow-hidden"
                                    >
                                        <div
                                            class="h-full w-4/5 bg-emerald-500 rounded-full"
                                        ></div>
                                    </div>
                                    <div
                                        class="h-2 bg-gray-200 rounded-full overflow-hidden"
                                    >
                                        <div
                                            class="h-full w-3/5 bg-emerald-500 rounded-full"
                                        ></div>
                                    </div>
                                    <div
                                        class="h-2 bg-gray-200 rounded-full overflow-hidden"
                                    >
                                        <div
                                            class="h-full w-2/3 bg-emerald-500 rounded-full"
                                        ></div>
                                    </div>
                                </div>
                                <div
                                    class="flex justify-between items-center py-3 border-t border-gray-100"
                                >
                                    <span class="text-gray-600 text-sm"
                                        >Active Sessions</span
                                    >
                                    <span
                                        class="px-2 py-1 bg-emerald-50 text-emerald-600 text-sm font-semibold rounded"
                                        >+128%</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-100 py-16 relative">
            <!-- Left Green Accent Bar -->
            <div
                class="absolute left-0 bottom-0 w-2 h-32 bg-gradient-to-t from-emerald-400 to-emerald-600 rounded-r-full"
            ></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                    <!-- Logo -->
                    <div class="col-span-2 md:col-span-1">
                        <div class="flex items-center gap-2 mb-4">
                            <div
                                class="w-8 h-8 bg-emerald-500 rounded-lg flex items-center justify-center"
                            >
                                <span class="text-white font-bold text-sm"
                                    >K</span
                                >
                            </div>
                            <span class="text-xl font-bold text-gray-900"
                                >Konekto</span
                            >
                        </div>
                        <p class="text-gray-500 text-sm max-w-xs">
                            The premier platform connecting businesses with
                            industry-leading experts for on-demand video
                            consultations.
                        </p>
                    </div>

                    <!-- Platform -->
                    <div>
                        <h4 class="text-gray-900 font-semibold mb-4">
                            Platform
                        </h4>
                        <ul class="space-y-3">
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Browse Experts</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >How it Works</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Pricing</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Enterprise</a
                                >
                            </li>
                        </ul>
                    </div>

                    <!-- Company -->
                    <div>
                        <h4 class="text-gray-900 font-semibold mb-4">
                            Company
                        </h4>
                        <ul class="space-y-3">
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >About Us</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Careers</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Become an Expert</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#"
                                    class="text-gray-500 text-sm hover:text-gray-900 transition-colors"
                                    >Contact</a
                                >
                            </li>
                        </ul>
                    </div>

                    <!-- Newsletter -->
                    <div>
                        <h4 class="text-gray-900 font-semibold mb-4">
                            Stay Connected
                        </h4>
                        <div class="space-y-3">
                            <input
                                type="email"
                                placeholder="Enter your email"
                                class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            />
                            <button
                                class="w-full px-4 py-2.5 text-sm font-medium text-white bg-emerald-500 rounded-lg hover:bg-emerald-600 transition-colors"
                            >
                                Subscribe
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bottom -->
                <div
                    class="mt-12 pt-8 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-4"
                >
                    <p class="text-gray-400 text-sm">
                        © 2026 Konekto.Inc. All rights reserved.
                    </p>
                    <div class="flex items-center gap-4">
                        <a
                            href="#"
                            class="text-gray-400 hover:text-gray-600 transition-colors"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"
                                />
                            </svg>
                        </a>
                        <a
                            href="#"
                            class="text-gray-400 hover:text-gray-600 transition-colors"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"
                                />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
