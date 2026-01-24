<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import { Head, Link } from "@inertiajs/vue3";

interface RegistrationType {
    title: string;
    description: string;
    href: string;
    icon: string;
    color: string;
}

const types: RegistrationType[] = [
    {
        title: "User",
        description:
            "Daftar sebagai individual untuk mencari dan berkonsultasi dengan expert.",
        href: route("register.user"),
        icon: "user",
        color: "blue",
    },
    {
        title: "Perusahaan",
        description:
            "Daftar sebagai pemilik perusahaan untuk mengelola tim dan appointment.",
        href: route("register.client"),
        icon: "building",
        color: "green",
    },
    {
        title: "Expert",
        description: "Daftar sebagai expert untuk menawarkan jasa konsultasi.",
        href: route("register.expert"),
        icon: "academic",
        color: "purple",
    },
];

const colorClasses: Record<string, string> = {
    blue: "bg-blue-50 border-blue-200 hover:border-blue-400 hover:bg-blue-100",
    green: "bg-green-50 border-green-200 hover:border-green-400 hover:bg-green-100",
    purple: "bg-purple-50 border-purple-200 hover:border-purple-400 hover:bg-purple-100",
};

const iconColorClasses: Record<string, string> = {
    blue: "bg-blue-100 text-blue-600",
    green: "bg-green-100 text-green-600",
    purple: "bg-purple-100 text-purple-600",
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar" />

        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-900">Daftar Akun</h2>
            <p class="mt-2 text-sm text-gray-600">
                Pilih tipe akun yang ingin Anda daftarkan
            </p>
        </div>

        <div class="space-y-4">
            <Link
                v-for="type in types"
                :key="type.title"
                :href="type.href"
                :class="[
                    colorClasses[type.color],
                    'block rounded-xl border-2 p-6 transition-all duration-200',
                ]"
            >
                <div class="flex items-start gap-4">
                    <div
                        :class="[
                            iconColorClasses[type.color],
                            'flex h-12 w-12 shrink-0 items-center justify-center rounded-lg',
                        ]"
                    >
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                        >
                            <path
                                v-if="type.icon === 'user'"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                            />
                            <path
                                v-else-if="type.icon === 'building'"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"
                            />
                            <path
                                v-else
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"
                            />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ type.title }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ type.description }}
                        </p>
                    </div>
                    <svg
                        class="h-5 w-5 text-gray-400"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M8.25 4.5l7.5 7.5-7.5 7.5"
                        />
                    </svg>
                </div>
            </Link>
        </div>

        <div class="mt-6 text-center">
            <Link
                :href="route('login')"
                class="text-sm text-gray-600 underline hover:text-gray-900"
            >
                Sudah punya akun? Login
            </Link>
        </div>
    </GuestLayout>
</template>
