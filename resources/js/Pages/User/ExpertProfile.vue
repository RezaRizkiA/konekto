<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ref } from "vue";
import {
    ChevronLeft,
    Share,
    Star,
    Check,
    Award,
    Linkedin,
    Twitter,
    Globe,
    Video,
    Clock,
    ArrowLeft,
    ArrowRight,
} from "lucide-vue-next";

// Define Props
const props = defineProps<{
    expert: {
        id: number;
        slug: string;
        name: string;
        avatar: string | null;
        title: string;
        company: string;
        bio: string;
        starting_price: number | null;
        rating: number;
        total_reviews: number;
        years_of_experience: number;
        skills: string[];
        // Allow flexible mapping for dummy data fallback
        [key: string]: any;
    };
}>();

// State
const bookingStep = ref<"plan" | "scheduler">("plan");
const selectedDate = ref<number>(0);
const selectedTime = ref<string | null>(null);
const selectedDuration = ref<string>("60min");
const bookingNote = ref("");
const isBooking = ref(false);
const bookingSuccess = ref(false);

// Constant noise texture
const noiseTexture = `url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E")`;

// Mock Data
const MOCK_REVIEWS = [
    {
        id: 1,
        user: "Alex T.",
        date: "2 days ago",
        rating: 5,
        comment:
            "Absolutely worth every penny. The advice on scaling our infrastructure was immediately actionable.",
    },
    {
        id: 2,
        user: "Maria G.",
        date: "1 week ago",
        rating: 5,
        comment:
            "Clear, concise, and incredibly knowledgeable. Helped me unblock a strategy issue I've had for months.",
    },
    {
        id: 3,
        user: "John D.",
        date: "2 weeks ago",
        rating: 4,
        comment:
            "Great session, though we ran out of time. Definitely booking a follow-up.",
    },
];

const WHAT_TO_EXPECT = [
    "Preliminary analysis of your current challenges before the call.",
    "A recorded video of our session for you to keep.",
    "A summarized action plan document delivered within 24 hours.",
    "Access to my private templates and frameworks.",
];

// Mock Dates (Next 5 days)
const dates = Array.from({ length: 5 }).map((_, i) => {
    const d = new Date();
    d.setDate(d.getDate() + i);
    return {
        day: d.toLocaleDateString("en-US", { weekday: "short" }),
        date: d.getDate(),
        fullDate: d,
    };
});

// Mock Time Slots
const timeSlots = [
    { time: "09:00", available: true },
    { time: "10:00", available: false },
    { time: "11:00", available: true },
    { time: "13:00", available: true },
    { time: "14:00", available: true },
    { time: "16:00", available: false },
];

const handleBook = () => {
    if (!selectedTime.value) return;
    isBooking.value = true;
    setTimeout(() => {
        isBooking.value = false;
        bookingSuccess.value = true;
    }, 2000);
};

const handleBack = () => {
    // Use Inertia visit or window location depending on requirements.
    // Using standard window.history.back() for simplicity or route to home
    window.history.back();
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
};
</script>

<template>
    <Head :title="expert.name" />

    <div class="min-h-screen bg-[#FDFCF8] font-sans relative">
        <!-- Background Noise Texture -->
        <div
            class="fixed inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply"
            :style="{ backgroundImage: noiseTexture }"
        ></div>

        <!-- Success Message Overlay -->
        <div
            v-if="bookingSuccess"
            class="fixed inset-0 z-50 bg-[#FDFCF8] flex flex-col items-center justify-center p-6 text-center animate-in fade-in zoom-in duration-300"
        >
            <div
                class="fixed inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply"
                :style="{ backgroundImage: noiseTexture }"
            ></div>

            <div
                class="w-full max-w-md bg-white border-2 border-black p-8 shadow-[8px_8px_0px_0px_#000] relative z-10"
            >
                <div
                    class="w-20 h-20 bg-green-400 border-2 border-black flex items-center justify-center mb-6 mx-auto shadow-[4px_4px_0px_0px_#000]"
                >
                    <Check class="w-10 h-10 text-black" />
                </div>
                <h2 class="text-3xl font-black uppercase text-black mb-4">
                    Booking Confirmed
                </h2>
                <div
                    class="bg-gray-50 border-2 border-black p-4 mb-8 text-left"
                >
                    <p
                        class="font-mono text-xs font-bold uppercase text-gray-500 mb-1"
                    >
                        Session Details
                    </p>
                    <p
                        class="text-lg font-bold text-black border-b-2 border-black pb-2 mb-2"
                    >
                        {{ expert.name }}
                    </p>
                    <p class="text-sm font-medium">
                        {{ dates[selectedDate].day }},
                        {{ dates[selectedDate].date }} @ {{ selectedTime }}
                    </p>
                    <p class="text-sm font-medium mt-1 text-gray-500">
                        Google Meet Link sent to your email.
                    </p>
                </div>
                <button
                    @click="handleBack"
                    class="w-full bg-black text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#135bec] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#135bec] transition-all"
                >
                    Back to Directory
                </button>
            </div>
        </div>

        <!-- 1. Navbar -->
        <nav class="sticky top-0 z-40 bg-[#FDFCF8] border-b-2 border-black">
            <div
                class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between"
            >
                <button
                    @click="handleBack"
                    class="flex items-center justify-center w-10 h-10 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] hover:translate-y-0.5 hover:translate-x-0.5 hover:shadow-none transition-all"
                >
                    <ChevronLeft class="w-5 h-5" />
                </button>

                <div class="flex items-center gap-4">
                    <button
                        class="hidden sm:flex items-center gap-2 px-4 py-2 bg-white border-2 border-black text-xs font-black uppercase tracking-widest hover:bg-black hover:text-white transition-colors"
                    >
                        <Share class="w-4 h-4" />
                        <span>Share Profile</span>
                    </button>
                </div>
            </div>
        </nav>

        <!-- 2. Main Layout -->
        <div
            class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8 lg:py-12 relative z-10"
        >
            <div class="flex flex-col lg:flex-row gap-12">
                <!-- Left Column: Expert Info (65%) -->
                <div class="w-full lg:w-[65%] space-y-12">
                    <!-- Header Profile -->
                    <div class="flex flex-col sm:flex-row gap-8 items-start">
                        <div class="relative shrink-0">
                            <img
                                :src="
                                    expert.avatar ||
                                    `https://ui-avatars.com/api/?name=${expert.name}&background=random`
                                "
                                :alt="expert.name"
                                class="w-32 h-32 sm:w-40 sm:h-40 object-cover border-2 border-black shadow-[8px_8px_0px_0px_#000] grayscale"
                            />
                            <div
                                class="absolute -bottom-3 -right-3 bg-yellow-300 border-2 border-black px-2 py-1"
                            >
                                <span
                                    class="text-xs font-black uppercase tracking-widest"
                                    >Top Rated</span
                                >
                            </div>
                        </div>

                        <div class="flex-1 space-y-4">
                            <div>
                                <h1
                                    class="text-4xl md:text-5xl font-black uppercase text-black leading-none mb-2"
                                >
                                    {{ expert.name }}
                                </h1>
                                <p
                                    class="text-lg md:text-xl font-bold uppercase tracking-wide text-gray-800 flex flex-wrap gap-2 items-center"
                                >
                                    {{ expert.title || "Expert" }}
                                    <span class="text-primary font-black"
                                        >@</span
                                    >
                                    <span
                                        class="underline decoration-2 underline-offset-4"
                                        >{{
                                            expert.company || "Independent"
                                        }}</span
                                    >
                                </p>
                            </div>

                            <!-- Social Media Links -->
                            <div class="flex gap-3">
                                <button
                                    class="w-10 h-10 border-2 border-black flex items-center justify-center hover:bg-black hover:text-white transition-all shadow-[2px_2px_0px_0px_#000] active:translate-y-[2px] active:shadow-none"
                                >
                                    <Linkedin class="w-5 h-5" />
                                </button>
                                <button
                                    class="w-10 h-10 border-2 border-black flex items-center justify-center hover:bg-black hover:text-white transition-all shadow-[2px_2px_0px_0px_#000] active:translate-y-[2px] active:shadow-none"
                                >
                                    <Twitter class="w-5 h-5" />
                                </button>
                                <button
                                    class="w-10 h-10 border-2 border-black flex items-center justify-center hover:bg-black hover:text-white transition-all shadow-[2px_2px_0px_0px_#000] active:translate-y-[2px] active:shadow-none"
                                >
                                    <Globe class="w-5 h-5" />
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-2 pt-2">
                                <span
                                    class="px-3 py-1 bg-black text-white border-2 border-black text-xs font-bold uppercase tracking-widest"
                                >
                                    Technology
                                </span>
                                <div
                                    class="flex items-center gap-1 px-3 py-1 bg-white border-2 border-black"
                                >
                                    <Check class="w-4 h-4 text-primary" />
                                    <span
                                        class="text-xs font-bold uppercase tracking-widest"
                                        >Verified Expert</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats - Neo Brutalist -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-3 border-2 border-black bg-white shadow-[4px_4px_0px_0px_#000]"
                    >
                        <div
                            class="p-6 border-b-2 sm:border-b-0 sm:border-r-2 border-black flex flex-col items-center justify-center text-center"
                        >
                            <Star class="w-8 h-8 mb-2" />
                            <p class="text-3xl font-black">
                                {{ expert.rating }}
                            </p>
                            <p
                                class="text-[10px] font-bold uppercase tracking-widest text-gray-500"
                            >
                                Rating ({{ expert.total_reviews }})
                            </p>
                        </div>
                        <div
                            class="p-6 border-b-2 sm:border-b-0 sm:border-r-2 border-black flex flex-col items-center justify-center text-center"
                        >
                            <Clock class="w-8 h-8 mb-2" />
                            <p class="text-3xl font-black">150+</p>
                            <p
                                class="text-[10px] font-bold uppercase tracking-widest text-gray-500"
                            >
                                Sessions Done
                            </p>
                        </div>
                        <div
                            class="p-6 flex flex-col items-center justify-center text-center"
                        >
                            <Award class="w-8 h-8 mb-2" />
                            <p class="text-3xl font-black">
                                {{ expert.years_of_experience || 5 }} Yrs
                            </p>
                            <p
                                class="text-[10px] font-bold uppercase tracking-widest text-gray-500"
                            >
                                Experience
                            </p>
                        </div>
                    </div>

                    <!-- About Section -->
                    <div class="border-l-4 border-black pl-6 py-2">
                        <h3
                            class="text-xl font-black uppercase mb-4 flex items-center gap-2"
                        >
                            <span class="w-3 h-3 bg-primary"></span>
                            About
                        </h3>
                        <div
                            class="text-lg font-medium text-gray-700 leading-relaxed space-y-4"
                        >
                            <p>{{ expert.bio }}</p>
                            <p>
                                I am passionate about mentoring the next
                                generation of leaders and helping businesses
                                navigate complex challenges.
                            </p>
                        </div>
                    </div>

                    <!-- Certifications -->
                    <div>
                        <h3
                            class="text-xl font-black uppercase mb-6 flex items-center gap-2"
                        >
                            <span class="w-3 h-3 bg-primary"></span>
                            Credentials
                        </h3>
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="(skill, i) in expert.skills"
                                :key="i"
                                class="flex items-center gap-2 px-4 py-3 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000]"
                            >
                                <Award class="w-4 h-4 text-black" />
                                <span
                                    class="text-xs font-bold uppercase tracking-wide"
                                    >{{ skill }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Client Reviews Section -->
                    <div class="pt-8 border-t-2 border-black border-dashed">
                        <div class="flex items-center justify-between mb-8">
                            <h3
                                class="text-2xl font-black uppercase flex items-center gap-3"
                            >
                                <span class="w-4 h-4 bg-black"></span>
                                Client Reviews
                            </h3>
                            <div
                                class="text-sm font-bold uppercase tracking-wide"
                            >
                                Average:
                                <span class="bg-black text-white px-2 py-1 ml-1"
                                    >{{ expert.rating }} / 5.0</span
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div
                                v-for="review in MOCK_REVIEWS"
                                :key="review.id"
                                class="bg-white border-2 border-black p-6 shadow-[4px_4px_0px_0px_rgba(0,0,0,0.1)] hover:shadow-[4px_4px_0px_0px_#000] transition-shadow"
                            >
                                <div
                                    class="flex justify-between items-start mb-4"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 bg-gray-200 border border-black flex items-center justify-center font-bold"
                                        >
                                            {{ review.user.charAt(0) }}
                                        </div>
                                        <div>
                                            <p
                                                class="font-bold uppercase text-sm"
                                            >
                                                {{ review.user }}
                                            </p>
                                            <p
                                                class="text-[10px] text-gray-500 font-mono uppercase"
                                            >
                                                {{ review.date }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex">
                                        <Star
                                            v-for="i in 5"
                                            :key="i"
                                            class="w-4 h-4"
                                            :class="
                                                i <= review.rating
                                                    ? 'fill-black text-black'
                                                    : 'text-gray-300'
                                            "
                                        />
                                    </div>
                                </div>
                                <p
                                    class="text-sm font-medium text-gray-600 leading-relaxed"
                                >
                                    "{{ review.comment }}"
                                </p>
                            </div>
                        </div>

                        <button
                            class="mt-8 w-full py-4 border-2 border-black bg-white hover:bg-black hover:text-white transition-colors font-black uppercase tracking-widest text-sm flex items-center justify-center gap-2 group"
                        >
                            Load More Reviews
                            <span
                                class="material-symbols-outlined text-lg group-hover:rotate-90 transition-transform"
                                >+</span
                            >
                        </button>
                    </div>
                </div>

                <!-- Right Column: Sticky Booking Widget (35%) -->
                <div class="w-full lg:w-[35%] relative">
                    <div class="sticky top-24 space-y-8">
                        <!-- BOOKING WIDGET CONTAINER -->
                        <div
                            class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000] transition-all duration-300"
                        >
                            <!-- --- STATE 1: PLAN OVERVIEW --- -->
                            <div
                                v-if="bookingStep === 'plan'"
                                class="animate-in fade-in slide-in-from-left-4 duration-300"
                            >
                                <div
                                    class="bg-black text-white p-4 border-b-2 border-black flex justify-between items-center"
                                >
                                    <span
                                        class="text-xs font-bold uppercase tracking-widest"
                                        >Book a Video Plan</span
                                    >
                                    <Video class="w-5 h-5" />
                                </div>

                                <div class="p-8">
                                    <h3
                                        class="text-2xl font-black uppercase leading-tight mb-4"
                                    >
                                        1:1 Video Consultation
                                    </h3>
                                    <p
                                        class="text-sm font-medium text-gray-600 mb-6 leading-relaxed"
                                    >
                                        Book a 1:1 live video consultation & get
                                        personalized advice tailored to your
                                        specific context.
                                    </p>

                                    <div class="flex items-center gap-2 mb-6">
                                        <span
                                            class="px-2 py-1 bg-yellow-300 border border-black text-xs font-bold uppercase"
                                            >Rating: {{ expert.rating }}</span
                                        >
                                        <div class="flex text-black">
                                            <Star
                                                v-for="i in 5"
                                                :key="i"
                                                class="w-3 h-3 fill-black text-black"
                                            />
                                        </div>
                                    </div>

                                    <div
                                        class="mb-8 p-4 bg-gray-50 border-2 border-black border-dashed"
                                    >
                                        <p
                                            class="text-[10px] font-bold uppercase tracking-widest text-gray-500 mb-1"
                                        >
                                            Starting At
                                        </p>
                                        <p class="text-2xl font-black">
                                            {{
                                                formatCurrency(
                                                    expert.starting_price ?? 0,
                                                )
                                            }}
                                        </p>
                                    </div>

                                    <div
                                        class="mb-8 flex items-center gap-3 text-sm font-bold border-l-4 border-primary pl-3 bg-blue-50 py-2"
                                    >
                                        <Clock class="w-5 h-5 text-primary" />
                                        <span
                                            >Next available — 4:20am on
                                            2/28</span
                                        >
                                    </div>

                                    <button
                                        @click="bookingStep = 'scheduler'"
                                        class="w-full bg-primary text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#000] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#000] transition-all flex justify-between items-center group"
                                    >
                                        <span>See Times</span>
                                        <ArrowRight
                                            class="w-5 h-5 group-hover:translate-x-1 transition-transform"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- --- STATE 2: SCHEDULER --- -->
                            <div
                                v-if="bookingStep === 'scheduler'"
                                class="animate-in fade-in slide-in-from-right-4 duration-300"
                            >
                                <!-- Breadcrumb / Back -->
                                <div
                                    class="bg-gray-100 p-3 border-b-2 border-black flex items-center gap-2"
                                >
                                    <button
                                        @click="bookingStep = 'plan'"
                                        class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-widest hover:text-primary transition-colors"
                                    >
                                        <ArrowLeft class="w-4 h-4" />
                                        Back to Plan
                                    </button>
                                </div>

                                <div class="p-6 space-y-6">
                                    <!-- Duration Selector -->
                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-2"
                                            >Duration</label
                                        >
                                        <div class="flex border-2 border-black">
                                            <button
                                                v-for="dur in [
                                                    '30min',
                                                    '60min',
                                                ]"
                                                :key="dur"
                                                @click="selectedDuration = dur"
                                                class="flex-1 py-2 text-xs font-bold uppercase tracking-widest transition-colors"
                                                :class="
                                                    selectedDuration === dur
                                                        ? 'bg-black text-white'
                                                        : 'bg-white text-black hover:bg-gray-100'
                                                "
                                            >
                                                {{ dur }}
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Date Selector -->
                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-2"
                                            >Select Date</label
                                        >
                                        <div
                                            class="flex gap-2 overflow-x-auto no-scrollbar pb-1"
                                        >
                                            <button
                                                v-for="(d, idx) in dates"
                                                :key="idx"
                                                @click="selectedDate = idx"
                                                class="flex-shrink-0 flex flex-col items-center justify-center w-14 h-16 border-2 transition-all"
                                                :class="
                                                    selectedDate === idx
                                                        ? 'bg-primary border-black text-white shadow-[2px_2px_0px_0px_#000] translate-x-[-1px] translate-y-[-1px]'
                                                        : 'bg-white border-black text-black hover:bg-gray-50'
                                                "
                                            >
                                                <span
                                                    class="text-[10px] font-bold uppercase"
                                                    >{{ d.day }}</span
                                                >
                                                <span
                                                    class="text-lg font-black"
                                                    >{{ d.date }}</span
                                                >
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Time Slots -->
                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-2"
                                            >Available Time</label
                                        >
                                        <div class="grid grid-cols-3 gap-2">
                                            <button
                                                v-for="(slot, idx) in timeSlots"
                                                :key="idx"
                                                :disabled="!slot.available"
                                                @click="
                                                    selectedTime = slot.time
                                                "
                                                class="py-2 px-1 text-xs font-bold border-2 transition-all"
                                                :class="[
                                                    !slot.available
                                                        ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'
                                                        : selectedTime ===
                                                            slot.time
                                                          ? 'bg-black text-white border-black shadow-[2px_2px_0px_0px_#135bec]'
                                                          : 'bg-white text-black border-black hover:bg-primary hover:text-white',
                                                ]"
                                            >
                                                {{ slot.time }}
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Brief Form -->
                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-2"
                                            >Topic (Optional)</label
                                        >
                                        <textarea
                                            class="w-full border-2 border-black p-3 text-sm font-medium focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all resize-none bg-gray-50 placeholder:text-gray-400"
                                            rows="2"
                                            placeholder="What do you want to discuss?"
                                            v-model="bookingNote"
                                        />
                                    </div>

                                    <!-- CTA Button -->
                                    <button
                                        @click="handleBook"
                                        :disabled="!selectedTime || isBooking"
                                        class="w-full bg-primary text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#000] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#000] transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                                    >
                                        <span v-if="isBooking"
                                            >Processing...</span
                                        >
                                        <span v-else>Confirm Appointment</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- WHAT TO EXPECT SECTION -->
                        <div
                            class="border-2 border-black bg-yellow-300 p-6 shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] relative"
                        >
                            <div
                                class="absolute -top-3 left-4 bg-black text-white px-2 py-1 text-xs font-bold uppercase tracking-widest"
                            >
                                Expert's Note
                            </div>
                            <h4 class="font-black uppercase text-lg mb-4 mt-2">
                                What to expect
                            </h4>
                            <ul class="space-y-3">
                                <li
                                    v-for="(item, idx) in WHAT_TO_EXPECT"
                                    :key="idx"
                                    class="flex gap-3 items-start"
                                >
                                    <Check class="w-5 h-5 mt-0.5" />
                                    <span
                                        class="text-sm font-bold leading-snug"
                                        >{{ item }}</span
                                    >
                                </li>
                            </ul>
                        </div>

                        <!-- Guarantee text below widget -->
                        <div class="text-center">
                            <p
                                class="text-[10px] font-bold uppercase tracking-widest text-gray-400"
                            >
                                Secure Payment • 100% Satisfaction
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <component :is="'style'">
            .no-scrollbar::-webkit-scrollbar { display: none; } .no-scrollbar {
            -ms-overflow-style: none; scrollbar-width: none; }
        </component>
    </div>
</template>
