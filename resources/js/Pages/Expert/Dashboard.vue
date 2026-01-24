<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
</script>

<template>
    <Head title="Expert Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Expert Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold mb-4">
                            Selamat Datang, Expert!
                        </h3>
                        <p class="text-gray-600 mb-4">
                            Status akun Anda sedang menunggu verifikasi admin.
                        </p>
                        <div
                            class="rounded-lg bg-yellow-50 border border-yellow-200 p-4"
                        >
                            <div class="flex">
                                <svg
                                    class="h-5 w-5 text-yellow-400"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.5"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"
                                    />
                                </svg>
                                <div class="ml-3">
                                    <h4
                                        class="text-sm font-medium text-yellow-800"
                                    >
                                        Menunggu Verifikasi
                                    </h4>
                                    <p class="mt-1 text-sm text-yellow-700">
                                        Tim kami akan memverifikasi akun Anda
                                        dalam 1-2 hari kerja. Anda akan menerima
                                        email notifikasi setelah akun
                                        diverifikasi.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
