<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { Icon } from "@iconify/vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps<{
    expert: {
        id: number;
        slug: string;
        name: string;
        avatar: string | null;
        title: string;
        bio: string;
        detailed_experience: string;
        hourly_rate: number;
        rating: number;
        total_reviews: number;
        total_appointments: number;
        years_of_experience: number;
        linkedin_url: string | null;
        portfolio_url: string | null;
        is_verified: boolean;
        availability_status: string;
        languages: string[];
        certifications: string[];
        education: string | null;
        skills_by_subcategory: Record<string, string[]>;
        sub_categories: string[];
        categories: string[];
        reviews: {
            id: number;
            user: string;
            avatar: string | null;
            rating: number;
            comment: string;
            date: string;
        }[];
    };
}>();

// Active tab
const activeTab = ref<"overview" | "experience" | "portfolio" | "reviews">(
    "overview",
);
const tabs = [
    { key: "overview", label: "Overview" },
    { key: "experience", label: "Experience" },
    { key: "portfolio", label: "Portfolio" },
    { key: "reviews", label: "Reviews" },
] as const;

// Booking
const bookingStep = ref<"plan" | "scheduler">("plan");
const selectedDate = ref(0);
const selectedTime = ref<string | null>(null);
const selectedDuration = ref("60min");
const bookingNote = ref("");
const isBooking = ref(false);
const bookingSuccess = ref(false);
const showFullBio = ref(false);

const dates = Array.from({ length: 5 }).map((_, i) => {
    const d = new Date();
    d.setDate(d.getDate() + i);
    return {
        day: d.toLocaleDateString("en-US", { weekday: "short" }),
        date: d.getDate(),
        month: d.toLocaleDateString("en-US", { month: "short" }),
    };
});

const timeSlots = [
    { time: "09:00", available: true },
    { time: "10:00", available: false },
    { time: "11:00", available: true },
    { time: "13:00", available: true },
    { time: "14:00", available: true },
    { time: "16:00", available: false },
];

// Dummy data for sections not from backend
const successRate = 99;
const responseTime = "<15m";

const handleBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit("/experts");
    }
};

const linkCopied = ref(false);
const copyShareLink = () => {
    navigator.clipboard.writeText(window.location.href);
    linkCopied.value = true;
    setTimeout(() => (linkCopied.value = false), 2000);
};

const skillsBySubcategory = computed(() => {
    const data = props.expert.skills_by_subcategory;
    if (data && Object.keys(data).length > 0) {
        return data;
    }
    return null;
});

const caseStudies = [
    {
        id: 1,
        title: "Enterprise Cloud Migration & Optimization",
        description:
            "Redesigning multi-million dollar architecture for a leading fintech, resulting in massive cost savings.",
        tag: "ENTERPRISE",
        tagColor: "brand-blue",
        stat: "-37% Cost",
        image: "https://images.unsplash.com/photo-1451187580459-43490279c0fa?w=400&h=250&fit=crop",
    },
    {
        id: 2,
        title: "AI Ethics & Security Framework Implementation",
        description:
            "Establishing comprehensive security protocols for generative AI deployment in healthcare.",
        tag: "SECURITY",
        tagColor: "green-500",
        stat: "Zero Breaches",
        image: "https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=400&h=250&fit=crop",
    },
];

const sessionTypes = [
    {
        id: "video",
        icon: "solar:videocamera-record-bold-duotone",
        title: "Video Masterclass",
        duration: "45 Minutes",
        description:
            "Screen sharing, whiteboarding, and pair programming for complex architectural reviews.",
        price: 150000,
        btnText: "Book Masterclass",
        featured: true,
        tags: ["Screen Share", "Code Review", "Recording Included"],
    },
    {
        id: "voice",
        icon: "solar:phone-calling-bold-duotone",
        title: "Voice Call",
        duration: "30 Minutes",
        description: "In-depth discussion and architectural planning.",
        price: 75000,
        btnText: "Select Voice Call",
        featured: false,
        tags: [],
    },
    {
        id: "chat",
        icon: "solar:chat-round-dots-bold-duotone",
        title: "Chat Consultation",
        duration: "30 Minutes",
        description: "Quick technical questions and async code review.",
        price: 25000,
        btnText: "Select Chat",
        featured: false,
        tags: [],
    },
];

const nextAvailable = [
    { label: "Today", time: "19:00", tz: "WIB" },
    { label: "Tomorrow", time: "13:00", tz: "WIB" },
];

const selectedSession = ref("video");

const howItWorks = [
    { icon: "solar:list-check-bold-duotone", text: "Choose your session type" },
    {
        icon: "solar:calendar-bold-duotone",
        text: "Book a time in the calendar",
    },
    {
        icon: "solar:videocamera-record-bold-duotone",
        text: "Meet with your expert",
    },
    {
        icon: "solar:document-text-bold-duotone",
        text: "Receive recording & summary notes",
    },
];

const toolsPlatforms = [
    { name: "Figma", icon: "logos:figma", detail: "UI Design" },
    {
        name: "VS Code",
        icon: "logos:visual-studio-code",
        detail: "Development",
    },
    { name: "AWS", icon: "logos:aws", detail: "Infrastructure" },
    { name: "Jira", icon: "logos:jira", detail: "Project Mgmt" },
];

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);

const showAllSkills = ref(false);

const displayedSubcategories = computed(() => {
    const entries = skillsBySubcategory.value
        ? Object.entries(skillsBySubcategory.value)
        : [];
    if (showAllSkills.value) return entries;
    return entries.slice(0, 3);
});

const hasMoreSubcategories = computed(() => {
    return skillsBySubcategory.value
        ? Object.keys(skillsBySubcategory.value).length > 3
        : false;
});

const handleShowAllSkills = () => {
    activeTab.value = "experience";
    showAllSkills.value = true;
};
const starsArray = computed(() => [1, 2, 3, 4, 5]);
</script>

<template>
    <Head :title="expert.name" />

    <!-- Main Layout -->
    <div class="app-container py-8 pb-16">
        <!-- Back button -->
        <div class="mb-6">
            <button
                @click="handleBack"
                class="inline-flex items-center gap-2 text-sm font-medium text-text-secondary hover:text-text-primary transition-colors group"
            >
                <Icon
                    icon="solar:alt-arrow-left-linear"
                    class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
                />
                Back to Experts
            </button>
        </div>
        <div class="flex flex-col lg:flex-row gap-10 lg:gap-40">
            <!-- Left Column 68% -->
            <div class="w-full lg:w-[68%] space-y-8">
                <!-- Section 1: Profile Header -->
                <div
                    class="flex flex-col md:flex-row gap-6 md:gap-8 items-start"
                >
                    <!-- Avatar -->
                    <div
                        class="relative w-28 h-28 md:w-48 md:h-48 rounded-2xl overflow-hidden bg-bg-tertiary shrink-0 border border-border-bg shadow-modern-md"
                    >
                        <img
                            :src="
                                expert.avatar ||
                                `https://ui-avatars.com/api/?name=${expert.name}&background=random&size=160`
                            "
                            :alt="expert.name"
                            class="w-full h-full object-cover"
                        />
                        <!-- Availability badge -->
                        <div
                            v-if="expert.availability_status === 'available'"
                            class="absolute bottom-2 left-2 flex items-center gap-1.5 bg-green-500/90 text-white text-[10px] font-bold px-2 py-1 rounded-full backdrop-blur-sm"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"
                            ></span>
                            Online Now
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="flex-1 min-w-0 space-y-3">
                        <div>
                            <div class="flex items-center gap-3 flex-wrap">
                                <h1
                                    class="text-2xl md:text-3xl font-bold text-text-primary tracking-tight"
                                >
                                    {{ expert.name }}
                                </h1>

                                <div class="flex gap-2">
                                    <a
                                        v-if="expert.linkedin_url"
                                        :href="expert.linkedin_url"
                                        target="_blank"
                                        class="w-8 h-8 rounded-lg border border-border-bg bg-bg-primary flex-center text-text-secondary hover:text-brand-blue hover:border-brand-blue/30 transition-all"
                                    >
                                        <Icon
                                            icon="logos:linkedin-icon"
                                            class="w-4 h-4"
                                        />
                                    </a>
                                    <a
                                        v-if="expert.portfolio_url"
                                        :href="expert.portfolio_url"
                                        target="_blank"
                                        class="w-8 h-8 rounded-lg border border-border-bg bg-bg-primary flex-center text-text-secondary hover:text-brand-blue hover:border-brand-blue/30 transition-all"
                                    >
                                        <Icon
                                            icon="streamline-plump-color:web"
                                            class="w-4 h-4"
                                        />
                                    </a>
                                    <button
                                        @click="copyShareLink"
                                        class="w-8 h-8 rounded-lg border border-border-bg bg-bg-primary flex-center text-text-secondary hover:text-brand-blue hover:border-brand-blue/30 transition-all relative"
                                        title="Copy link"
                                    >
                                        <Icon
                                            :icon="
                                                linkCopied
                                                    ? 'lucide:check'
                                                    : 'lucide:share'
                                            "
                                            class="w-4 h-4"
                                            :class="
                                                linkCopied
                                                    ? 'text-emerald-500'
                                                    : ''
                                            "
                                        />
                                    </button>
                                </div>
                            </div>
                            <p
                                class="text-base text-text-secondary font-medium mt-0.5"
                            >
                                {{ expert.title }}
                            </p>
                        </div>

                        <!-- Badges & Rating Row -->
                        <div class="flex items-center gap-3 flex-wrap">
                            <!-- Verified Badge -->
                            <div
                                v-if="expert.is_verified"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-brand-blue/10 text-brand-blue border border-brand-blue/20"
                            >
                                <Icon
                                    icon="solar:verified-check-bold"
                                    class="w-4 h-4"
                                />
                                <span
                                    class="text-sm font-light text-text-secondary"
                                    >TOP 1% MENTOR</span
                                >
                            </div>
                            <!-- Rating -->
                            <div class="flex items-center gap-1.5">
                                <Icon
                                    icon="solar:star-bold"
                                    class="w-4 h-4 text-brand-orange"
                                />
                                <span
                                    class="text-sm font-semibold text-text-primary"
                                    >{{ expert.rating.toFixed(1) }}/5</span
                                >
                                <span class="text-xs text-text-muted"
                                    >({{ expert.total_reviews }}+
                                    sessions)</span
                                >
                            </div>
                        </div>

                        <!-- Stats row -->
                        <div class="flex items-center justify-between gap-3">
                            <div
                                class="flex-1 text-center px-3 py-2.5 rounded-lg bg-bg-primary border border-border-bg"
                            >
                                <p
                                    class="text-xl md:text-2xl font-bold text-text-primary"
                                >
                                    {{ successRate }}%
                                </p>
                                <p
                                    class="text-[10px] font-semibold text-text-muted uppercase tracking-wider mt-0.5"
                                >
                                    Success Rate
                                </p>
                            </div>
                            <div
                                class="flex-1 text-center px-3 py-2.5 rounded-lg bg-bg-primary border border-border-bg"
                            >
                                <p
                                    class="text-xl md:text-2xl font-bold text-text-primary"
                                >
                                    {{ responseTime }}
                                </p>
                                <p
                                    class="text-[10px] font-semibold text-text-muted uppercase tracking-wider mt-0.5"
                                >
                                    Response Time
                                </p>
                            </div>
                            <div
                                class="flex-1 text-center px-3 py-2.5 rounded-lg bg-bg-primary border border-border-bg"
                            >
                                <p
                                    class="text-xl md:text-2xl font-bold text-text-primary"
                                >
                                    {{ expert.years_of_experience }}+
                                </p>
                                <p
                                    class="text-[10px] font-semibold text-text-muted uppercase tracking-wider mt-0.5"
                                >
                                    Years Exp
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Expertise Categories -->
                <div v-if="expert.categories && expert.categories.length > 0">
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="cat in expert.categories"
                            :key="cat"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold bg-brand-blue/8 text-brand-blue border border-brand-blue/15 hover:bg-brand-blue/15 transition-colors cursor-default"
                        >
                            <Icon
                                icon="solar:bookmark-bold-duotone"
                                class="w-4 h-4 opacity-70"
                            />
                            {{ cat }}
                        </span>
                    </div>
                </div>

                <!-- Section 3: Tabs & Content -->
                <div class="space-y-8">
                    <!-- Tabs -->
                    <div class="flex gap-6 border-b border-border-bg mb-8">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            @click="activeTab = tab.key"
                            class="pb-3 text-sm font-semibold transition-colors border-b-2 -mb-px"
                            :class="
                                activeTab === tab.key
                                    ? 'text-text-primary border-text-primary'
                                    : 'text-text-muted border-transparent hover:text-text-secondary'
                            "
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                    <!-- About / Tentang Expert -->
                    <div
                        v-show="
                            activeTab === 'overview' ||
                            activeTab === 'experience'
                        "
                        class="space-y-3"
                    >
                        <h2 class="text-lg font-bold text-text-primary">
                            Tentang Expert
                        </h2>
                        <div
                            class="text-sm text-text-secondary leading-relaxed space-y-2"
                        >
                            <p v-if="expert.bio">{{ expert.bio }}</p>
                            <p v-if="expert.detailed_experience">
                                {{ expert.detailed_experience }}
                            </p>
                            <p
                                v-if="
                                    !expert.bio && !expert.detailed_experience
                                "
                                class="text-text-muted italic"
                            >
                                No bio available yet.
                            </p>
                        </div>
                        <button
                            v-if="expert.bio || expert.detailed_experience"
                            @click="showFullBio = !showFullBio"
                            class="text-sm font-semibold text-brand-blue hover:underline"
                        >
                            {{
                                showFullBio ? "Show Less" : "Lihat Selengkapnya"
                            }}
                            ▼
                        </button>
                    </div>

                    <!-- Skills -->
                    <div v-show="activeTab === 'overview'" class="space-y-3">
                        <h2 class="text-lg font-bold text-text-primary">
                            Skills & Expertise
                        </h2>

                        <!-- Grouped by subcategory -->
                        <div
                            v-if="skillsBySubcategory"
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"
                        >
                            <div
                                v-for="[
                                    subcategory,
                                    skills,
                                ] in displayedSubcategories"
                                :key="subcategory"
                                class="flex flex-col gap-2"
                            >
                                <div class="flex items-center gap-2">
                                    <Icon
                                        icon="solar:folder-with-files-bold-duotone"
                                        class="w-4 h-4 text-brand-purple"
                                    />
                                    <h3
                                        class="text-sm font-semibold text-text-primary leading-tight"
                                    >
                                        {{ subcategory }}
                                    </h3>
                                </div>
                                <div class="flex flex-wrap gap-1.5 pl-6">
                                    <span
                                        v-for="(skill, i) in skills"
                                        :key="i"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-bg-tertiary text-text-secondary border border-border-bg hover:border-brand-purple/25 hover:text-text-primary transition-colors"
                                    >
                                        <span
                                            class="w-1.5 h-1.5 rounded-full bg-brand-purple/60"
                                        ></span>
                                        {{ skill }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Load More Button -->
                        <div
                            v-if="hasMoreSubcategories && !showAllSkills"
                            class="flex justify-center pt-2"
                        >
                            <button
                                @click="handleShowAllSkills"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-brand-blue bg-brand-blue/5 border border-brand-blue/15 hover:bg-brand-blue/10 transition-colors"
                            >
                                <Icon
                                    icon="solar:alt-arrow-down-linear"
                                    class="w-4 h-4"
                                />
                                Load More
                            </button>
                        </div>
                    </div>

                    <!-- Certifications -->
                    <div
                        v-if="
                            expert.certifications &&
                            expert.certifications.length > 0
                        "
                        v-show="
                            activeTab === 'overview' ||
                            activeTab === 'experience'
                        "
                        class="space-y-3"
                    >
                        <h2 class="text-lg font-bold text-text-primary">
                            Certifications
                        </h2>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="(cert, i) in expert.certifications"
                                :key="i"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-bg-secondary border border-border-bg text-sm font-medium text-text-primary"
                            >
                                <Icon
                                    icon="solar:verified-check-bold"
                                    class="w-4 h-4 text-brand-purple"
                                />
                                {{ cert }}
                            </span>
                        </div>
                    </div>

                    <!-- Featured Case Studies -->
                    <div
                        v-show="
                            activeTab === 'overview' ||
                            activeTab === 'portfolio'
                        "
                        class="space-y-4"
                    >
                        <div class="flex-between">
                            <h2 class="text-lg font-bold text-text-primary">
                                Featured Case Studies
                            </h2>
                            <div class="flex gap-1">
                                <button
                                    class="w-7 h-7 rounded-full border border-border-bg flex-center text-text-muted hover:text-text-primary hover:border-text-primary transition-all"
                                >
                                    <Icon
                                        icon="solar:alt-arrow-left-linear"
                                        class="w-4 h-4"
                                    />
                                </button>
                                <button
                                    class="w-7 h-7 rounded-full border border-border-bg flex-center text-text-muted hover:text-text-primary hover:border-text-primary transition-all"
                                >
                                    <Icon
                                        icon="solar:alt-arrow-right-linear"
                                        class="w-4 h-4"
                                    />
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div
                                v-for="cs in caseStudies"
                                :key="cs.id"
                                class="group rounded-xl border border-border-bg overflow-hidden bg-bg-primary hover:shadow-modern-md transition-all"
                            >
                                <div class="relative h-36 overflow-hidden">
                                    <img
                                        :src="cs.image"
                                        :alt="cs.title"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    />
                                    <div
                                        class="absolute top-3 left-3 flex gap-2"
                                    >
                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-black/70 text-white backdrop-blur-sm"
                                            >{{ cs.tag }}</span
                                        >
                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-500/90 text-white"
                                            >{{ cs.stat }}</span
                                        >
                                    </div>
                                </div>
                                <div class="p-4 space-y-1.5">
                                    <h3
                                        class="font-bold text-sm text-text-primary leading-snug"
                                    >
                                        {{ cs.title }}
                                    </h3>
                                    <p
                                        class="text-xs text-text-secondary leading-relaxed line-clamp-2"
                                    >
                                        {{ cs.description }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Client Reviews / Ulasan Klien -->
                    <div
                        v-show="
                            activeTab === 'overview' || activeTab === 'reviews'
                        "
                        class="space-y-5 pt-6 border-t border-border-bg"
                    >
                        <h2 class="text-lg font-bold text-text-primary">
                            Ulasan Klien
                        </h2>
                        <div
                            v-if="expert.reviews.length > 0"
                            class="grid grid-cols-1 md:grid-cols-2 gap-4"
                        >
                            <div
                                v-for="review in expert.reviews"
                                :key="review.id"
                                class="glass-box p-5 hover:shadow-modern-md transition-shadow"
                            >
                                <div
                                    class="flex justify-between items-start mb-3"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-full bg-bg-tertiary flex-center text-sm font-bold text-text-secondary"
                                        >
                                            {{ review.user.charAt(0) }}
                                        </div>
                                        <div>
                                            <p
                                                class="font-semibold text-sm text-text-primary"
                                            >
                                                {{ review.user }}
                                            </p>
                                            <p class="text-xs text-text-muted">
                                                {{ review.date }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex gap-0.5">
                                        <Icon
                                            icon="solar:star-bold"
                                            v-for="i in starsArray"
                                            :key="i"
                                            class="w-3.5 h-3.5"
                                            :class="
                                                i <= review.rating
                                                    ? 'text-brand-orange'
                                                    : 'text-border-bg'
                                            "
                                        />
                                    </div>
                                </div>
                                <p
                                    class="text-sm text-text-secondary leading-relaxed"
                                >
                                    "{{ review.comment }}"
                                </p>
                            </div>
                        </div>
                        <p v-else class="text-text-muted text-sm italic">
                            No reviews yet.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right Column 32% Sidebar -->
            <div class="w-full lg:w-[32%] relative">
                <div class="sticky top-24 space-y-5">
                    <!-- Book a Session Header -->
                    <!-- Book a Session Card -->
                    <div class="glass-box overflow-hidden p-6 space-y-6">
                        <!-- Header -->
                        <div
                            class="flex items-center justify-between pb-5 border-b border-border-bg"
                        >
                            <h3 class="text-lg font-bold text-text-primary">
                                Book a Session
                            </h3>
                            <div
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20"
                            >
                                <Icon
                                    icon="solar:bolt-bold"
                                    class="w-3.5 h-3.5 text-emerald-500"
                                />
                                <span
                                    class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider"
                                    >Fast Response</span
                                >
                            </div>
                        </div>

                        <!-- Session Cards -->
                        <div class="space-y-4">
                            <div
                                v-for="session in sessionTypes"
                                :key="session.id"
                                class="rounded-xl border overflow-hidden transition-all"
                                :class="
                                    session.featured
                                        ? 'bg-text-primary text-bg-primary border-transparent'
                                        : 'bg-bg-primary border-border-bg hover:shadow-modern-sm'
                                "
                            >
                                <div class="p-4 space-y-3">
                                    <!-- Premium badge -->
                                    <div
                                        v-if="session.featured"
                                        class="flex justify-end"
                                    >
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-brand-orange/20 text-brand-orange"
                                        >
                                            Premium
                                        </span>
                                    </div>

                                    <!-- Title row -->
                                    <div
                                        class="flex items-start justify-between gap-3"
                                    >
                                        <div class="flex items-start gap-3">
                                            <div
                                                class="w-9 h-9 rounded-lg flex-center shrink-0 mt-0.5"
                                                :class="
                                                    session.featured
                                                        ? 'bg-white/10'
                                                        : 'bg-bg-tertiary'
                                                "
                                            >
                                                <Icon
                                                    :icon="session.icon"
                                                    class="w-4.5 h-4.5"
                                                    :class="
                                                        session.featured
                                                            ? 'text-white/80'
                                                            : 'text-text-muted'
                                                    "
                                                />
                                            </div>
                                            <div>
                                                <p class="font-bold text-sm">
                                                    {{ session.title }}
                                                </p>
                                                <p
                                                    v-if="session.duration"
                                                    class="text-xs mt-0.5"
                                                    :class="
                                                        session.featured
                                                            ? 'text-white/60'
                                                            : 'text-text-muted'
                                                    "
                                                >
                                                    {{ session.duration }}
                                                </p>
                                            </div>
                                        </div>
                                        <p class="font-bold text-base shrink-0">
                                            {{ formatCurrency(session.price) }}
                                        </p>
                                    </div>

                                    <!-- Description -->
                                    <p
                                        class="text-xs leading-relaxed"
                                        :class="
                                            session.featured
                                                ? 'text-white/60'
                                                : 'text-text-secondary'
                                        "
                                    >
                                        {{ session.description }}
                                    </p>

                                    <!-- Tags -->
                                    <div
                                        v-if="
                                            session.tags &&
                                            session.tags.length > 0
                                        "
                                        class="flex flex-wrap gap-1.5"
                                    >
                                        <span
                                            v-for="tag in session.tags"
                                            :key="tag"
                                            class="px-2.5 py-1 rounded-md text-[10px] font-semibold"
                                            :class="
                                                session.featured
                                                    ? 'bg-white/10 text-white/80'
                                                    : 'bg-bg-tertiary text-text-secondary'
                                            "
                                        >
                                            {{ tag }}
                                        </span>
                                    </div>

                                    <!-- CTA Button -->
                                    <button
                                        @click="selectedSession = session.id"
                                        class="w-full py-2.5 rounded-lg text-sm font-bold transition-all"
                                        :class="
                                            session.featured
                                                ? 'bg-emerald-500 text-white hover:bg-emerald-600'
                                                : 'bg-text-primary text-bg-primary hover:opacity-90'
                                        "
                                    >
                                        {{ session.btnText }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Next Available -->
                        <div class="space-y-3">
                            <p
                                class="text-[10px] font-bold text-text-muted uppercase tracking-wider"
                            >
                                Next Available
                            </p>
                            <div class="flex gap-3">
                                <div
                                    v-for="slot in nextAvailable"
                                    :key="slot.label"
                                    class="flex-1 px-3.5 py-3 rounded-xl border border-border-bg bg-bg-primary hover:border-brand-blue/30 transition-all cursor-pointer"
                                >
                                    <p
                                        class="text-sm font-bold text-text-primary"
                                    >
                                        {{ slot.label }} · {{ slot.time }}
                                    </p>
                                    <p class="text-xs text-text-muted mt-0.5">
                                        {{ slot.tz }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Trust Badges -->
                        <div
                            class="flex items-center justify-center gap-6 pt-4 border-t border-border-bg"
                        >
                            <div class="flex items-center gap-1.5">
                                <Icon
                                    icon="solar:shield-check-bold"
                                    class="w-4 h-4 text-text-muted"
                                />
                                <span
                                    class="text-[10px] font-bold text-text-muted uppercase tracking-wider"
                                    >NDA Protected</span
                                >
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Icon
                                    icon="solar:lock-keyhole-bold"
                                    class="w-4 h-4 text-text-muted"
                                />
                                <span
                                    class="text-[10px] font-bold text-text-muted uppercase tracking-wider"
                                    >Secure Payment</span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- How It Works -->
                    <div class="glass-box p-5 space-y-3">
                        <h3 class="text-sm font-bold text-text-primary">
                            How it Works
                        </h3>
                        <div
                            v-for="(step, idx) in howItWorks"
                            :key="idx"
                            class="flex items-center gap-3"
                        >
                            <div
                                class="w-7 h-7 rounded-full bg-bg-tertiary flex-center shrink-0"
                            >
                                <Icon
                                    :icon="step.icon"
                                    class="w-3.5 h-3.5 text-text-muted"
                                />
                            </div>
                            <span class="text-xs text-text-secondary">{{
                                step.text
                            }}</span>
                        </div>
                    </div>

                    <!-- Tools & Platforms -->
                    <div class="glass-box p-5 space-y-3">
                        <h3 class="text-sm font-bold text-text-primary">
                            Tools & Platforms
                        </h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div
                                v-for="tool in toolsPlatforms"
                                :key="tool.name"
                                class="flex items-center gap-2 px-3 py-2 rounded-lg bg-bg-secondary border border-border-bg"
                            >
                                <Icon :icon="tool.icon" class="w-4 h-4" />
                                <div>
                                    <p
                                        class="text-xs font-semibold text-text-primary leading-tight"
                                    >
                                        {{ tool.name }}
                                    </p>
                                    <p class="text-[10px] text-text-muted">
                                        {{ tool.detail }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Free Inquiry CTA -->
                    <button
                        class="w-full py-3 rounded-xl border-2 border-dashed border-border-bg text-sm font-semibold text-text-secondary hover:border-brand-blue hover:text-brand-blue transition-all flex-center gap-2"
                    >
                        <Icon
                            icon="solar:clock-circle-bold-duotone"
                            class="w-4 h-4"
                        />
                        Free 5-Minute Inquiry
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
