<script setup lang="ts">
import { Head, router, usePage } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { Icon } from "@iconify/vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import CalendarModal from "@/Components/Layout/App/CalendarModal.vue";

defineOptions({ layout: AuthenticatedLayout });

interface PackageInfo {
    id: number;
    key: string;
    name: string;
    duration: string;
    duration_minutes: number;
    priceMultiplier: number;
    features: string[];
    popular?: boolean;
}

interface SlotInfo {
    day: string;
    date: string;
    time: string;
    full: string;
    dateIso: string;
}

const props = defineProps<{
    expert: {
        id: number;
        slug: string;
        name: string;
        avatar: string | null;
        title: string;
        bio: string;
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
    packages: PackageInfo[];
    available_slots: SlotInfo[];
}>();

// Computed helpers
const skillsBySubcategory = computed(() => {
    const data = props.expert.skills_by_subcategory;
    if (data && Object.keys(data).length > 0) {
        return data;
    }
    return null;
});

const isOnline = computed(
    () => props.expert.availability_status === "available",
);

// Tabs
const activeTab = ref<"profil" | "keahlian" | "ulasan">("profil");
const tabs = [
    { key: "profil", label: "Profil & Pengalaman" },
    { key: "keahlian", label: "Area Keahlian" },
    { key: "ulasan", label: "Ulasan Klien" },
] as const;

// Skills display
const showAllSkills = ref(false);

const displayedSubcategories = computed(() => {
    const entries = skillsBySubcategory.value
        ? Object.entries(skillsBySubcategory.value)
        : [];
    if (showAllSkills.value) return entries;
    return entries.slice(0, 4);
});

const hasMoreSubcategories = computed(() => {
    return skillsBySubcategory.value
        ? Object.keys(skillsBySubcategory.value).length > 4
        : false;
});

// Bio expand
const showFullBio = ref(false);

// Navigation
const handleBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit("/experts");
    }
};

// Share link
const linkCopied = ref(false);
const copyShareLink = () => {
    navigator.clipboard.writeText(window.location.href);
    linkCopied.value = true;
    setTimeout(() => (linkCopied.value = false), 2000);
};

// Currency formatter
const formatCurrency = (amount: number) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);

// Stars array for reviews
const starsArray = computed(() => [1, 2, 3, 4, 5]);

// ── Booking Flow ──
const selectedPackage = ref<PackageInfo | null>(null);
const selectedSlotIndex = ref<number | null>(null);
const bookingNote = ref("");
const isBooking = ref(false);
const showCalendarModal = ref(false);

// Available slots from backend (real expert availability minus booked appointments)
const availableSlots = ref<SlotInfo[]>([...props.available_slots]);

const selectPackage = (pkg: PackageInfo) => {
    selectedPackage.value = pkg;
    selectedSlotIndex.value = null;
    bookingNote.value = "";
};

const clearPackage = () => {
    selectedPackage.value = null;
    selectedSlotIndex.value = null;
    bookingNote.value = "";
};

const handleSelectCustomSlot = (slot: { dateStr: string; timeStr: string; formatted: string; dateIso: string }) => {
    // Check if the slot already exists
    const existingIndex = availableSlots.value.findIndex(s => s.full === slot.formatted);
    if (existingIndex !== -1) {
        selectedSlotIndex.value = existingIndex;
    } else {
        const dayPart = slot.dateStr.split(", ")[0];
        const datePart = slot.dateStr.split(", ")[1];
        const newSlot = {
            day: dayPart,
            date: datePart,
            time: slot.timeStr,
            full: slot.formatted,
            dateIso: slot.dateIso,
        };
        availableSlots.value.push(newSlot);
        selectedSlotIndex.value = availableSlots.value.length - 1;
    }
};

const handleConfirmBooking = () => {
    if (selectedSlotIndex.value === null || !selectedPackage.value) return;
    isBooking.value = true;
    
    const slot = availableSlots.value[selectedSlotIndex.value];
    const cleanTime = slot.time.replace(" WIB", "").trim();

    router.post(route('expert.booking', { slug: props.expert.slug }), {
        expert_slug: props.expert.slug,
        package_key: selectedPackage.value.key,
        date: slot.dateIso,
        start_time: cleanTime,
        description: bookingNote.value || `Konsultasi Paket ${selectedPackage.value.name} dengan ${props.expert.name}`,
    }, {
        onFinish: () => {
            isBooking.value = false;
        }
    });
};
</script>

<template>
    <Head :title="expert.name" />

    <div class="app-container py-8 md:py-12 lg:py-16">
        <div class="mb-6">
            <nav class="inline-flex items-center gap-2 text-sm font-medium">
                <button
                    @click="handleBack"
                    class="inline-flex items-center gap-1.5 text-text-secondary hover:text-text-primary transition-colors group"
                >
                    <Icon
                        icon="solar:alt-arrow-left-linear"
                        class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
                    />
                    Back to Experts
                </button>
                <div class="text-on-background/50 font-semibold">/</div>
                <span class="text-on-background/50 font-semibold">{{
                    expert.name
                }}</span>
            </nav>
        </div>

        <div class="flex flex-col justify-between lg:flex-row gap-12">
            <!-- Left Column: Main Content -->
            <div class="flex-grow lg:max-w-[760px]">
                <!-- Profile Header -->
                <section
                    class="flex flex-col md:flex-row items-center gap-8 mb-10"
                >
                    <!-- Avatar -->
                    <div
                        class="relative w-40 h-40 rounded-xl overflow-hidden border border-outline-variant bg-surface-container shrink-0"
                    >
                        <img
                            :src="
                                expert.avatar ||
                                `https://ui-avatars.com/api/?name=${expert.name}&background=random&size=256`
                            "
                            :alt="expert.name"
                            class="w-full h-full object-cover"
                        />
                    </div>

                    <!-- Info -->
                    <div class="space-y-2 text-center md:text-left flex-grow">
                        <!-- Availability -->
                        <div
                            class="flex items-center justify-center md:justify-start gap-2"
                        >
                            <span
                                class="w-2 h-2 rounded-full"
                                :class="
                                    isOnline
                                        ? 'bg-emerald-500 animate-pulse'
                                        : 'bg-outline'
                                "
                            ></span>
                            <span
                                class="text-sm font-semibold text-secondary tracking-wide"
                            >
                                {{
                                    isOnline
                                        ? "Tersedia untuk Konsultasi"
                                        : "Sedang Tidak Tersedia"
                                }}
                            </span>
                        </div>

                        <!-- Name -->
                        <h1
                            class="text-2xl md:text-4xl font-bold text-primary tracking-tight leading-tight"
                        >
                            {{ expert.name }}
                        </h1>

                        <!-- Title -->
                        <p
                            class="text-base md:text-lg text-secondary font-medium"
                        >
                            {{ expert.title }}
                        </p>

                        <!-- Rating -->
                        <div
                            class="flex items-center justify-center md:justify-start gap-2 text-on-tertiary-container"
                        >
                            <Icon icon="solar:star-bold" class="w-5 h-5" />
                            <span class="text-sm font-semibold tracking-wide">
                                {{ expert.rating.toFixed(1) }}/5.0 ({{
                                    expert.total_reviews
                                }}+ Review)
                            </span>
                        </div>

                        <!-- Actions row -->
                        <div
                            class="flex items-center justify-center md:justify-start gap-3 pt-2 flex-wrap"
                        >
                            <!-- Message button -->
                            <button
                                class="inline-flex items-center gap-2 px-6 py-2 rounded-xl border border-outline text-primary font-semibold text-sm hover:bg-surface-container-low transition-all"
                            >
                                <Icon
                                    icon="solar:chat-round-dots-bold-duotone"
                                    class="w-5 h-5"
                                />
                                Kirim Pesan
                            </button>

                            <!-- Social links -->
                            <a
                                v-if="expert.linkedin_url"
                                :href="expert.linkedin_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                            >
                                <Icon
                                    icon="logos:linkedin-icon"
                                    class="w-5 h-5"
                                />
                            </a>
                            <a
                                v-if="expert.portfolio_url"
                                :href="expert.portfolio_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                            >
                                <Icon
                                    icon="boxicons:globe"
                                    class="w-5 h-5"
                                />
                            </a>
                            <button
                                @click="copyShareLink"
                                class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                                :title="linkCopied ? 'Copied!' : 'Share'"
                            >
                                <Icon
                                    :icon="
                                        linkCopied
                                            ? 'solar:check-circle-bold'
                                            : 'solar:share-bold-duotone'
                                    "
                                    class="w-5 h-5"
                                    :class="
                                        linkCopied
                                            ? 'text-on-tertiary-container'
                                            : ''
                                    "
                                />
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Tabs Navigation (Sticky) -->
                <div
                    class="sticky top-[73px] z-40 bg-background border-b border-outline-variant mb-8"
                >
                    <div class="flex gap-8 overflow-x-auto scrollbar-none">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            @click="activeTab = tab.key"
                            class="py-4 text-sm font-semibold tracking-wide transition-colors whitespace-nowrap border-b-2"
                            :class="
                                activeTab === tab.key
                                    ? 'text-primary border-primary'
                                    : 'text-secondary border-transparent hover:text-primary'
                            "
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <!-- Tab Content: Profil & Pengalaman -->
                <div v-show="activeTab === 'profil'" class="space-y-8">
                    <!-- Bio -->
                    <section>
                        <h2 class="text-2xl font-semibold text-primary mb-6">
                            Tentang {{ expert.name.split(" ").pop() }}
                        </h2>

                        <div
                            v-if="!expert.bio"
                            class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
                        >
                            <Icon
                                icon="solar:user-speak-rounded-bold-duotone"
                                class="w-10 h-10 text-outline mb-2"
                            />
                            <p
                                class="text-on-surface-variant text-sm font-medium"
                            >
                                Bio belum tersedia
                            </p>
                        </div>

                        <div
                            v-else
                            class="space-y-4 text-base text-on-surface-variant leading-relaxed"
                        >
                            <p :class="{ 'line-clamp-4': !showFullBio }">
                                {{ expert.bio }}
                            </p>
                            <button
                                v-if="expert.bio.length > 250"
                                @click="showFullBio = !showFullBio"
                                class="text-sm font-semibold text-primary hover:text-primary/80 transition-colors inline-flex items-center gap-1"
                            >
                                {{
                                    showFullBio
                                        ? "Sembunyikan"
                                        : "Lihat selengkapnya"
                                }}
                                <Icon
                                    icon="solar:alt-arrow-down-linear"
                                    class="w-3.5 h-3.5 transition-transform"
                                    :class="{ 'rotate-180': showFullBio }"
                                />
                            </button>
                        </div>
                    </section>

                    <!-- Informasi Tambahan Card -->
                    <section
                        class="p-6 rounded-xl border border-outline-variant bg-surface-container-low"
                    >
                        <h3
                            class="text-xs font-bold text-primary mb-4 uppercase tracking-widest"
                        >
                            Informasi Tambahan
                        </h3>
                        <ul
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"
                        >
                            <li
                                v-if="
                                    expert.languages &&
                                    expert.languages.length > 0
                                "
                                class="flex items-center gap-3"
                            >
                                <Icon
                                    icon="solar:global-bold-duotone"
                                    class="w-5 h-5 text-secondary"
                                />
                                <span class="text-base text-on-surface"
                                    >Bahasa
                                    {{ expert.languages.join(", ") }}</span
                                >
                            </li>
                            <li class="flex items-center gap-3">
                                <Icon
                                    icon="solar:calendar-bold-duotone"
                                    class="w-5 h-5 text-secondary"
                                />
                                <span class="text-base text-on-surface"
                                    >{{ expert.years_of_experience }}+ Tahun
                                    Pengalaman</span
                                >
                            </li>
                            <li class="flex items-center gap-3">
                                <Icon
                                    icon="solar:users-group-rounded-bold-duotone"
                                    class="w-5 h-5 text-secondary"
                                />
                                <span class="text-base text-on-surface"
                                    >{{ expert.total_appointments }} Sesi
                                    Selesai</span
                                >
                            </li>
                        </ul>
                    </section>

                    <!-- Categories -->
                    <section
                        v-if="expert.categories && expert.categories.length > 0"
                    >
                        <h3
                            class="text-xs font-bold text-primary mb-3 uppercase tracking-widest"
                        >
                            Domain Keahlian
                        </h3>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="cat in expert.categories"
                                :key="cat"
                                class="px-3 py-1.5 rounded-lg text-sm font-medium bg-surface-container-high text-on-surface-variant border border-outline-variant/50"
                            >
                                {{ cat }}
                            </span>
                        </div>
                    </section>

                    <!-- Quick Stats Grid -->
                    <!-- <section>
                        <h3
                            class="text-xs font-bold text-primary mb-3 uppercase tracking-widest"
                        >
                            Statistik
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div
                                class="text-center p-4 rounded-xl bg-surface-container border border-outline-variant/50"
                            >
                                <p class="text-xl font-bold text-on-surface">
                                    {{ expert.rating.toFixed(1) }}
                                </p>
                                <p
                                    class="text-[11px] font-medium text-outline uppercase tracking-wider mt-1"
                                >
                                    Rating
                                </p>
                            </div>
                            <div
                                class="text-center p-4 rounded-xl bg-surface-container border border-outline-variant/50"
                            >
                                <p class="text-xl font-bold text-on-surface">
                                    {{ expert.total_reviews }}
                                </p>
                                <p
                                    class="text-[11px] font-medium text-outline uppercase tracking-wider mt-1"
                                >
                                    Reviews
                                </p>
                            </div>
                            <div
                                class="text-center p-4 rounded-xl bg-surface-container border border-outline-variant/50"
                            >
                                <p class="text-xl font-bold text-on-surface">
                                    {{ expert.years_of_experience }}+
                                </p>
                                <p
                                    class="text-[11px] font-medium text-outline uppercase tracking-wider mt-1"
                                >
                                    Tahun
                                </p>
                            </div>
                        </div>
                    </section> -->
                </div>

                <!-- Tab Content: Area Keahlian -->
                <div v-show="activeTab === 'keahlian'" class="space-y-6">
                    <div
                        v-if="
                            (!skillsBySubcategory ||
                                Object.keys(skillsBySubcategory).length ===
                                    0) &&
                            (!expert.certifications ||
                                expert.certifications.length === 0)
                        "
                        class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
                    >
                        <Icon
                            icon="solar:medal-star-bold-duotone"
                            class="w-10 h-10 text-outline mb-2"
                        />
                        <p class="text-on-surface-variant text-sm font-medium">
                            Keahlian belum tersedia
                        </p>
                        <p class="text-outline text-xs mt-0.5">
                            Belum ada informasi keahlian atau sertifikasi.
                        </p>
                    </div>

                    <template v-else>
                        <!-- Skills by subcategory as descriptive cards -->
                        <section
                            v-if="
                                skillsBySubcategory &&
                                Object.keys(skillsBySubcategory).length > 0
                            "
                        >
                            <h3
                                class="text-2xl font-semibold text-primary mb-6"
                            >
                                Area Keahlian
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div
                                    v-for="[
                                        subcategory,
                                        skills,
                                    ] in displayedSubcategories"
                                    :key="subcategory"
                                    class="p-5 rounded-xl border border-outline-variant bg-surface-container-lowest space-y-3"
                                >
                                    <div class="flex items-center gap-2">
                                        <Icon
                                            icon="solar:folder-with-files-bold-duotone"
                                            class="w-7 h-7 text-primary"
                                        />
                                    </div>
                                    <h4 class="text-lg font-bold text-primary">
                                        {{ subcategory }}
                                    </h4>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="(skill, i) in skills"
                                            :key="i"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-surface-container-high text-on-surface-variant border border-outline-variant/40"
                                        >
                                            <span
                                                class="w-1 h-1 rounded-full bg-primary/50"
                                            ></span>
                                            {{ skill }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Load More -->
                            <div
                                v-if="hasMoreSubcategories && !showAllSkills"
                                class="flex justify-center pt-4"
                            >
                                <button
                                    @click="showAllSkills = true"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-primary bg-primary/5 border border-primary/15 hover:bg-primary/10 transition-colors"
                                >
                                    <Icon
                                        icon="solar:alt-arrow-down-linear"
                                        class="w-4 h-4"
                                    />
                                    Tampilkan semua
                                </button>
                            </div>
                        </section>

                        <!-- Certifications -->
                        <section
                            v-if="
                                expert.certifications &&
                                expert.certifications.length > 0
                            "
                        >
                            <h3
                                class="text-xs font-bold text-primary mb-3 uppercase tracking-widest"
                            >
                                Sertifikasi
                            </h3>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="(cert, i) in expert.certifications"
                                    :key="i"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container border border-outline-variant/50 text-sm font-medium text-on-surface"
                                >
                                    <Icon
                                        icon="solar:verified-check-bold"
                                        class="w-4 h-4 text-primary"
                                    />
                                    {{ cert }}
                                </span>
                            </div>
                        </section>
                    </template>
                </div>

                <!-- Tab Content: Ulasan Klien -->
                <div v-show="activeTab === 'ulasan'" class="space-y-5">
                    <div
                        v-if="!expert.reviews || expert.reviews.length === 0"
                        class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
                    >
                        <Icon
                            icon="solar:chat-square-star-bold-duotone"
                            class="w-10 h-10 text-outline mb-2"
                        />
                        <p class="text-on-surface-variant text-sm font-medium">
                            Belum ada ulasan
                        </p>
                        <p class="text-outline text-xs mt-0.5">
                            Expert ini belum menerima ulasan.
                        </p>
                    </div>

                    <template v-else>
                        <h2 class="text-2xl font-semibold text-primary mb-6">
                            Testimoni Klien
                        </h2>
                        <div class="space-y-4">
                            <div
                                v-for="review in expert.reviews"
                                :key="review.id"
                                class="p-6 rounded-xl border border-outline-variant bg-surface-container-lowest space-y-4"
                            >
                                <!-- Stars -->
                                <div
                                    class="flex gap-0.5 text-on-tertiary-container"
                                >
                                    <Icon
                                        v-for="i in starsArray"
                                        :key="i"
                                        icon="solar:star-bold"
                                        class="w-4 h-4"
                                        :class="
                                            i <= review.rating
                                                ? 'text-on-tertiary-container'
                                                : 'text-outline-variant'
                                        "
                                    />
                                </div>

                                <!-- Quote -->
                                <p
                                    class="text-base text-on-surface italic leading-relaxed"
                                >
                                    "{{ review.comment }}"
                                </p>

                                <!-- Reviewer -->
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-full bg-surface-container flex-center text-xs font-bold text-on-surface-variant"
                                    >
                                        {{ review.user.charAt(0) }}
                                    </div>
                                    <p
                                        class="text-sm font-semibold text-primary"
                                    >
                                        {{ review.user }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Right Column: Sidebar -->
            <aside class="w-full lg:w-[380px] lg:shrink-0">
                <div class="sticky top-24 space-y-6">
                    <!-- Service Packages / Booking Flow -->
                    <div
                        class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden shadow-modern-sm"
                    >
                        <!-- ═══ Step 1: Package Selection ═══ -->
                        <template v-if="!selectedPackage">
                            <div class="p-6 space-y-4">
                                <h3 class="text-lg font-bold text-primary">
                                    Pilih Paket Konsultasi
                                </h3>

                                <div
                                    v-for="pkg in props.packages"
                                    :key="pkg.key"
                                    class="p-4 rounded-xl border transition-colors cursor-pointer"
                                    :class="pkg.popular
                                        ? 'border-2 border-primary bg-surface-container-lowest relative'
                                        : 'border-outline-variant bg-surface-container-low hover:border-primary'"
                                >
                                    <!-- Popular badge -->
                                    <div
                                        v-if="pkg.popular"
                                        class="absolute -top-3 left-4 bg-primary text-on-primary px-3 py-1 rounded-full text-[10px] font-bold tracking-wider uppercase"
                                    >
                                        Populer
                                    </div>

                                    <div class="flex justify-between items-start mb-2" :class="{ 'mt-1': pkg.popular }">
                                        <h4 class="text-sm font-bold text-primary">{{ pkg.name }}</h4>
                                        <span class="text-sm font-bold text-primary">
                                            {{ formatCurrency(expert.hourly_rate * pkg.priceMultiplier) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 text-secondary mb-3">
                                        <Icon icon="solar:clock-circle-bold-duotone" class="w-4 h-4" />
                                        <span class="text-xs font-medium">{{ pkg.duration }}</span>
                                    </div>
                                    <ul class="text-xs text-on-surface-variant space-y-1 mb-4">
                                        <li v-for="(feat, fi) in pkg.features" :key="fi" class="flex items-center gap-1">
                                            <Icon icon="solar:check-read-linear" class="w-3.5 h-3.5 shrink-0" />
                                            {{ feat }}
                                        </li>
                                    </ul>
                                    <button
                                        @click="selectPackage(pkg)"
                                        class="w-full py-2.5 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:bg-primary/90 active:scale-[0.98] transition-all"
                                    >
                                        Pilih Paket
                                    </button>
                                </div>
                            </div>
                        </template>

                        <!-- ═══ Step 2: Scheduler ═══ -->
                        <template v-else>
                            <div class="p-6 space-y-6">
                                <!-- Back -->
                                <button
                                    @click="clearPackage"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:text-primary transition-colors group"
                                >
                                    <Icon
                                        icon="solar:arrow-left-linear"
                                        class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
                                    />
                                    Kembali
                                </button>

                                <!-- Selected Package Summary -->
                                <div class="p-4 rounded-xl border border-outline-variant bg-surface-container-low">
                                    <p class="text-[10px] font-bold text-secondary uppercase tracking-widest mb-1">Paket Terpilih</p>
                                    <h4 class="text-base font-bold text-primary">{{ selectedPackage.name }}</h4>
                                    <div class="flex items-center gap-3 mt-1.5">
                                        <span class="text-sm font-bold text-primary">
                                            {{ formatCurrency(expert.hourly_rate * selectedPackage.priceMultiplier) }}
                                        </span>
                                        <span class="flex items-center gap-1 text-xs text-secondary">
                                            <Icon icon="solar:clock-circle-bold-duotone" class="w-3.5 h-3.5" />
                                            {{ selectedPackage.duration }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Available Slots -->
                                <div class="space-y-3">
                                    <h4 class="text-base font-bold text-primary">Waktu & Tanggal yang tersedia</h4>
                                    
                                    <!-- Empty state when no slots available -->
                                    <div
                                        v-if="availableSlots.length === 0"
                                        class="flex flex-col items-center justify-center py-6 text-center bg-surface-container rounded-xl border border-outline-variant"
                                    >
                                        <Icon icon="solar:calendar-minimalistic-bold-duotone" class="w-8 h-8 text-outline mb-2" />
                                        <p class="text-sm font-medium text-on-surface-variant">Tidak ada slot tersedia minggu ini</p>
                                        <p class="text-xs text-outline mt-0.5">Gunakan kalender untuk memilih tanggal lain</p>
                                    </div>
                                    
                                    <div v-else class="grid grid-cols-2 gap-2.5">
                                        <button
                                            v-for="(slot, idx) in availableSlots"
                                            :key="idx"
                                            @click="selectedSlotIndex = idx"
                                            class="flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all"
                                            :class="selectedSlotIndex === idx
                                                ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                                                : 'border-outline-variant bg-surface-container-lowest hover:border-primary/50'"
                                        >
                                            <span class="text-xs font-semibold text-on-surface">{{ slot.day }}, {{ slot.date }}</span>
                                            <span class="text-sm font-bold text-primary mt-0.5">{{ slot.time }}</span>
                                        </button>
                                    </div>
                                    <button
                                        @click="showCalendarModal = true"
                                        class="text-xs font-semibold text-primary hover:text-primary/80 transition-colors"
                                    >
                                        Lihat kalender lengkap
                                    </button>
                                    
                                    <!-- Date & Time validation errors -->
                                    <p v-if="usePage().props.errors?.start_time" class="text-xs font-semibold text-red-500 mt-1.5 flex items-center gap-1">
                                        <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
                                        {{ usePage().props.errors?.start_time }}
                                    </p>
                                    <p v-if="usePage().props.errors?.date" class="text-xs font-semibold text-red-500 mt-1.5 flex items-center gap-1">
                                        <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
                                        {{ usePage().props.errors?.date }}
                                    </p>
                                </div>

                                <!-- Booking Note -->
                                <div class="space-y-2">
                                    <h4 class="text-base font-bold text-primary">Note Booking</h4>
                                    <textarea
                                        v-model="bookingNote"
                                        rows="4"
                                        placeholder="Ceritakan singkat masalah bisnis Anda..."
                                        class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest p-3.5 text-sm text-on-surface placeholder:text-outline focus:outline-none focus:border-primary/50 focus:ring-1 focus:ring-primary/20 transition-all resize-none"
                                    />
                                    
                                    <!-- Note Booking validation errors -->
                                    <p v-if="usePage().props.errors?.description" class="text-xs font-semibold text-red-500 mt-1 flex items-center gap-1">
                                        <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
                                        {{ usePage().props.errors?.description }}
                                    </p>
                                </div>

                                <!-- CTA -->
                                <button
                                    @click="handleConfirmBooking"
                                    :disabled="selectedSlotIndex === null || isBooking"
                                    class="w-full py-3.5 rounded-xl bg-on-surface text-surface text-sm font-bold hover:bg-on-surface/90 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    {{ isBooking ? 'Memproses...' : 'Konfirmasi Jadwal' }}
                                </button>

                                <!-- Disclaimer -->
                                <p class="text-center text-[11px] text-outline leading-relaxed">
                                    Anda tidak akan dikenakan biaya sampai jadwal dikonfirmasi oleh Expert.
                                </p>
                            </div>
                        </template>
                    </div>

                    <!-- Languages sidebar (compact) -->
                    <!-- <div
                        v-if="expert.languages && expert.languages.length > 0"
                        class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 space-y-3"
                    >
                        <h3 class="text-sm font-bold text-on-surface">
                            Bahasa
                        </h3>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="lang in expert.languages"
                                :key="lang"
                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-surface-container text-on-surface-variant"
                            >
                                {{ lang }}
                            </span>
                        </div>
                    </div> -->
                </div>
            </aside>
        </div>
    </div>

    <!-- Calendar Selector Modal -->
    <CalendarModal
        :show="showCalendarModal"
        @close="showCalendarModal = false"
        @select="handleSelectCustomSlot"
    />
</template>
