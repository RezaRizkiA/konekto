<script setup lang="ts">
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";

// Placeholder for Phase 2 - Discovery Dashboard
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Welcome Section -->
                <div
                    class="overflow-hidden bg-gradient-to-r from-indigo-500 to-purple-600 shadow-xl sm:rounded-lg mb-6"
                >
                    <div class="p-6 text-white">
                        <h3 class="text-2xl font-bold mb-2">
                            Selamat Datang! 👋
                        </h3>
                        <p class="opacity-90">
                            Temukan expert yang tepat untuk kebutuhan Anda.
                        </p>
                    </div>
                </div>

                <!-- Placeholder Content -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <div class="text-center py-12">
                            <div
                                class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center"
                            >
                                <span class="text-3xl">🚀</span>
                            </div>
                            <h4
                                class="text-lg font-semibold text-gray-700 mb-2"
                            >
                                Discovery Dashboard Coming Soon!
                            </h4>
                            <p class="text-gray-500 text-sm max-w-md mx-auto">
                                Fitur pencarian expert, kategori terpopuler, dan
                                rekomendasi personal akan hadir di Phase 2.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
