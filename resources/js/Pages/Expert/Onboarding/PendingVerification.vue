<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import { Head } from "@inertiajs/vue3";

interface Props {
    expert: {
        name: string;
        status: string;
        created_at: string;
    };
}

defineProps<Props>();
</script>

<template>
    <GuestLayout>
        <Head title="Menunggu Verifikasi" />

        <div class="text-center py-8">
            <!-- Icon -->
            <div
                class="w-20 h-20 mx-auto mb-6 bg-purple-100 rounded-full flex items-center justify-center"
            >
                <svg
                    class="w-10 h-10 text-purple-600"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
            </div>

            <h2 class="text-2xl font-bold text-gray-900 mb-2">
                Profil Anda Sedang Ditinjau
            </h2>
            <p class="text-gray-600 mb-6 max-w-md mx-auto">
                Terima kasih telah mendaftar sebagai Expert di Konekto! Tim kami
                sedang meninjau profil Anda. Proses ini biasanya memakan waktu
                1-2 hari kerja.
            </p>

            <!-- Status Card -->
            <div
                class="bg-purple-50 border border-purple-100 rounded-xl p-6 max-w-sm mx-auto"
            >
                <div class="flex items-center justify-between mb-4">
                    <span class="text-sm text-gray-600">Status</span>
                    <span
                        class="px-3 py-1 bg-yellow-100 text-yellow-800 text-sm font-medium rounded-full"
                    >
                        Menunggu Verifikasi
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600">Didaftarkan</span>
                    <span class="text-sm font-medium text-gray-900">{{
                        expert.created_at
                    }}</span>
                </div>
            </div>

            <!-- What's Next -->
            <div class="mt-8 text-left max-w-md mx-auto">
                <h3 class="font-semibold text-gray-900 mb-3">
                    Apa yang terjadi selanjutnya?
                </h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-purple-100 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                        >
                            <span class="text-xs font-semibold text-purple-600"
                                >1</span
                            >
                        </div>
                        <p class="text-sm text-gray-600">
                            Tim kami akan meninjau informasi profil Anda
                        </p>
                    </li>
                    <li class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-purple-100 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                        >
                            <span class="text-xs font-semibold text-purple-600"
                                >2</span
                            >
                        </div>
                        <p class="text-sm text-gray-600">
                            Anda akan menerima email notifikasi saat profil
                            disetujui
                        </p>
                    </li>
                    <li class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-purple-100 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                        >
                            <span class="text-xs font-semibold text-purple-600"
                                >3</span
                            >
                        </div>
                        <p class="text-sm text-gray-600">
                            Setelah disetujui, profil Anda akan tampil di
                            platform dan siap menerima booking
                        </p>
                    </li>
                </ul>
            </div>

            <!-- Contact Support -->
            <p class="mt-8 text-sm text-gray-500">
                Ada pertanyaan?
                <a
                    href="mailto:support@konekto.id"
                    class="text-purple-600 hover:underline"
                    >Hubungi tim support kami</a
                >
            </p>
        </div>
    </GuestLayout>
</template>
