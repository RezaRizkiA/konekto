<script setup lang="ts">
import GuestCardLayout from "@/Layouts/GuestCardLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Head, useForm } from "@inertiajs/vue3";

const form = useForm({});

const submit = () => {
    form.post(route("onboarding.complete"));
};
</script>

<template>
    <GuestCardLayout>
        <Head title="Siap Memulai! - Step 3" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
            </div>
            <p class="text-sm text-gray-500">Langkah 3 dari 3: Selesai!</p>
        </div>

        <div class="text-center py-8">
            <!-- Success Icon -->
            <div
                class="mx-auto w-20 h-20 rounded-full bg-green-100 flex items-center justify-center mb-6"
            >
                <svg
                    class="w-10 h-10 text-green-600"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="2"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
            </div>

            <h2 class="text-2xl font-bold text-gray-900 mb-2">
                Profil Anda Siap! 🎉
            </h2>
            <p class="text-gray-600 mb-8">
                Sekarang Anda dapat mulai mencari expert yang sesuai dengan
                kebutuhan Anda.
            </p>

            <!-- Features Preview -->
            <div class="text-left bg-gray-50 rounded-xl p-4 mb-8 space-y-3">
                <div class="flex items-center gap-3">
                    <div
                        class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center"
                    >
                        <span class="text-lg">🔍</span>
                    </div>
                    <span class="text-sm text-gray-700"
                        >Temukan expert berdasarkan kategori</span
                    >
                </div>
                <div class="flex items-center gap-3">
                    <div
                        class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center"
                    >
                        <span class="text-lg">📅</span>
                    </div>
                    <span class="text-sm text-gray-700"
                        >Jadwalkan konsultasi dengan mudah</span
                    >
                </div>
                <div class="flex items-center gap-3">
                    <div
                        class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center"
                    >
                        <span class="text-lg">💬</span>
                    </div>
                    <span class="text-sm text-gray-700"
                        >Konsultasi langsung dengan expert</span
                    >
                </div>
            </div>

            <form @submit.prevent="submit">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    class="w-full justify-center py-3"
                >
                    <span class="flex items-center gap-2">
                        Mulai Jelajahi Expert
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"
                            />
                        </svg>
                    </span>
                </PrimaryButton>
            </form>
        </div>
    </GuestCardLayout>
</template>
