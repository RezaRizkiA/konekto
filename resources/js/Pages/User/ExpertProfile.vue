<script setup lang="ts">
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import TimeSlotPicker from "@/Components/TimeSlotPicker.vue";
import ReviewList from "@/Components/ReviewList.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import { ref, computed } from "vue";

interface Expert {
    id: number;
    slug: string;
    name: string;
    avatar: string | null;
    bio: string;
    hourly_rate: number;
    rating: number;
    total_reviews: number;
    total_appointments: number;
    years_of_experience: number;
    education: string | null;
    certifications: string[];
    languages: string[];
    is_available: boolean;
    is_verified: boolean;
    skills: string[];
    timezone: string;
}

interface Review {
    id: number;
    rating: number;
    comment: string;
    is_anonymous: boolean;
    user_name: string;
    user_avatar: string | null;
    expert_response: string | null;
    created_at: string;
}

interface TimeSlot {
    start: string;
    end: string;
}

interface DaySlot {
    date: string;
    day_name: string;
    day_short: string;
    date_formatted: string;
    is_today: boolean;
    slots: TimeSlot[];
}

const props = defineProps<{
    expert: Expert;
    reviews: Review[];
    availability: DaySlot[];
}>();

const showBookingForm = ref(false);
const selectedDate = ref<string | null>(null);
const selectedTime = ref<string | null>(null);

const form = useForm({
    expert_slug: props.expert.slug,
    date: "",
    start_time: "",
    description: "",
});

const handleSlotSelect = (date: string, time: string) => {
    selectedDate.value = date;
    selectedTime.value = time;
    form.date = date;
    form.start_time = time;
    showBookingForm.value = true;
};

const submitBooking = () => {
    form.post(route("bookings.store"));
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(price);
};

const ratingStars = computed(() => {
    return Array.from(
        { length: 5 },
        (_, i) => i < Math.round(props.expert.rating),
    );
});
</script>

<template>
    <Head :title="expert.name" />

    <AuthenticatedLayout>
        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Back Button -->
                <Link
                    :href="route('user.dashboard')"
                    class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-6"
                >
                    <svg
                        class="w-4 h-4 mr-1"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="2"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15.75 19.5L8.25 12l7.5-7.5"
                        />
                    </svg>
                    Kembali
                </Link>

                <div class="lg:grid lg:grid-cols-3 lg:gap-8">
                    <!-- Left Column: Expert Info -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Header Card -->
                        <div class="bg-white rounded-xl shadow-sm p-6">
                            <div class="flex items-start gap-4">
                                <!-- Avatar -->
                                <div class="relative shrink-0">
                                    <div
                                        class="w-20 h-20 rounded-full bg-linear-to-br from-indigo-100 to-purple-100 overflow-hidden"
                                    >
                                        <img
                                            v-if="expert.avatar"
                                            :src="expert.avatar"
                                            :alt="expert.name"
                                            class="w-full h-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="w-full h-full flex items-center justify-center text-2xl font-bold text-indigo-600"
                                        >
                                            {{
                                                expert.name
                                                    .charAt(0)
                                                    .toUpperCase()
                                            }}
                                        </div>
                                    </div>
                                    <!-- Verified Badge -->
                                    <div
                                        v-if="expert.is_verified"
                                        class="absolute -bottom-1 -right-1 w-6 h-6 bg-green-500 rounded-full flex items-center justify-center border-2 border-white"
                                    >
                                        <svg
                                            class="w-4 h-4 text-white"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <h1
                                            class="text-2xl font-bold text-gray-900"
                                        >
                                            {{ expert.name }}
                                        </h1>
                                        <span
                                            v-if="expert.is_available"
                                            class="px-2 py-0.5 text-xs font-medium bg-green-100 text-green-700 rounded-full"
                                        >
                                            Tersedia
                                        </span>
                                    </div>

                                    <!-- Rating -->
                                    <div class="flex items-center gap-2 mt-2">
                                        <div class="flex items-center gap-0.5">
                                            <svg
                                                v-for="(
                                                    filled, index
                                                ) in ratingStars"
                                                :key="index"
                                                class="w-5 h-5"
                                                :class="
                                                    filled
                                                        ? 'text-yellow-400'
                                                        : 'text-gray-200'
                                                "
                                                fill="currentColor"
                                                viewBox="0 0 20 20"
                                            >
                                                <path
                                                    d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                                />
                                            </svg>
                                        </div>
                                        <span class="font-semibold">{{
                                            expert.rating.toFixed(1)
                                        }}</span>
                                        <span class="text-gray-500"
                                            >({{
                                                expert.total_reviews
                                            }}
                                            review)</span
                                        >
                                    </div>

                                    <!-- Stats -->
                                    <div
                                        class="flex items-center gap-4 mt-3 text-sm text-gray-600"
                                    >
                                        <span
                                            >📅
                                            {{ expert.years_of_experience }}
                                            tahun pengalaman</span
                                        >
                                        <span
                                            >✅
                                            {{ expert.total_appointments }}
                                            konsultasi</span
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Skills -->
                            <div class="flex flex-wrap gap-2 mt-4">
                                <span
                                    v-for="skill in expert.skills"
                                    :key="skill"
                                    class="px-3 py-1 bg-indigo-50 text-indigo-700 text-sm rounded-full"
                                >
                                    {{ skill }}
                                </span>
                            </div>
                        </div>

                        <!-- Bio -->
                        <div class="bg-white rounded-xl shadow-sm p-6">
                            <h2
                                class="text-lg font-semibold text-gray-900 mb-3"
                            >
                                Tentang
                            </h2>
                            <p class="text-gray-600 whitespace-pre-line">
                                {{ expert.bio }}
                            </p>

                            <!-- Education & Certifications -->
                            <div
                                v-if="
                                    expert.education ||
                                    expert.certifications.length > 0
                                "
                                class="mt-6 pt-6 border-t border-gray-100"
                            >
                                <div v-if="expert.education" class="mb-4">
                                    <h3
                                        class="text-sm font-medium text-gray-900 mb-1"
                                    >
                                        Pendidikan
                                    </h3>
                                    <p class="text-sm text-gray-600">
                                        {{ expert.education }}
                                    </p>
                                </div>

                                <div v-if="expert.certifications.length > 0">
                                    <h3
                                        class="text-sm font-medium text-gray-900 mb-2"
                                    >
                                        Sertifikasi
                                    </h3>
                                    <ul class="space-y-1">
                                        <li
                                            v-for="cert in expert.certifications"
                                            :key="cert"
                                            class="flex items-center gap-2 text-sm text-gray-600"
                                        >
                                            <svg
                                                class="w-4 h-4 text-green-500"
                                                fill="currentColor"
                                                viewBox="0 0 20 20"
                                            >
                                                <path
                                                    fill-rule="evenodd"
                                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                    clip-rule="evenodd"
                                                />
                                            </svg>
                                            {{ cert }}
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Languages -->
                            <div
                                v-if="expert.languages.length > 0"
                                class="mt-4 pt-4 border-t border-gray-100"
                            >
                                <h3
                                    class="text-sm font-medium text-gray-900 mb-2"
                                >
                                    Bahasa
                                </h3>
                                <div class="flex gap-2">
                                    <span
                                        v-for="lang in expert.languages"
                                        :key="lang"
                                        class="px-2 py-1 bg-gray-100 text-gray-700 text-sm rounded"
                                    >
                                        {{ lang }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Reviews -->
                        <div class="bg-white rounded-xl shadow-sm p-6">
                            <h2
                                class="text-lg font-semibold text-gray-900 mb-4"
                            >
                                Review ({{ expert.total_reviews }})
                            </h2>
                            <ReviewList :reviews="reviews" />
                        </div>
                    </div>

                    <!-- Right Column: Booking Sidebar (Sticky) -->
                    <div class="lg:col-span-1 mt-6 lg:mt-0">
                        <div class="sticky top-6">
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <!-- Price -->
                                <div class="text-center mb-6">
                                    <span class="text-sm text-gray-500"
                                        >Mulai dari</span
                                    >
                                    <p
                                        class="text-3xl font-bold text-indigo-600"
                                    >
                                        {{ formatPrice(expert.hourly_rate) }}
                                    </p>
                                    <span class="text-sm text-gray-500"
                                        >/jam</span
                                    >
                                </div>

                                <!-- Time Slot Picker -->
                                <div v-if="!showBookingForm">
                                    <TimeSlotPicker
                                        :availability="availability"
                                        @select="handleSlotSelect"
                                    />
                                </div>

                                <!-- Booking Form -->
                                <form
                                    v-else
                                    @submit.prevent="submitBooking"
                                    class="space-y-4"
                                >
                                    <!-- Selected Slot -->
                                    <div class="p-3 bg-indigo-50 rounded-lg">
                                        <p class="text-sm text-indigo-700">
                                            <span class="font-medium"
                                                >Jadwal dipilih:</span
                                            >
                                            {{ selectedDate }} •
                                            {{ selectedTime }}
                                        </p>
                                        <button
                                            type="button"
                                            @click="showBookingForm = false"
                                            class="text-xs text-indigo-600 hover:underline mt-1"
                                        >
                                            Ganti waktu
                                        </button>
                                    </div>

                                    <!-- Description -->
                                    <div>
                                        <label
                                            for="description"
                                            class="block text-sm font-medium text-gray-700 mb-1"
                                        >
                                            Ceritakan masalah Anda
                                        </label>
                                        <textarea
                                            id="description"
                                            v-model="form.description"
                                            rows="4"
                                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                            placeholder="Jelaskan secara singkat apa yang ingin Anda konsultasikan..."
                                        ></textarea>
                                        <InputError
                                            :message="form.errors.description"
                                        />
                                    </div>

                                    <!-- Summary -->
                                    <div class="pt-4 border-t border-gray-100">
                                        <div
                                            class="flex justify-between text-sm mb-2"
                                        >
                                            <span class="text-gray-600"
                                                >Durasi</span
                                            >
                                            <span>1 jam</span>
                                        </div>
                                        <div
                                            class="flex justify-between font-semibold"
                                        >
                                            <span>Total</span>
                                            <span class="text-indigo-600">{{
                                                formatPrice(expert.hourly_rate)
                                            }}</span>
                                        </div>
                                    </div>

                                    <InputError :message="form.errors.date" />
                                    <InputError
                                        :message="form.errors.start_time"
                                    />

                                    <PrimaryButton
                                        :disabled="form.processing"
                                        :class="{
                                            'opacity-25': form.processing,
                                        }"
                                        class="w-full justify-center py-3"
                                    >
                                        {{
                                            form.processing
                                                ? "Memproses..."
                                                : "Booking Sekarang"
                                        }}
                                    </PrimaryButton>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
