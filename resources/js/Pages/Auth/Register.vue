<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import {
    User,
    Building2,
    Award,
    ChevronRight,
    ArrowLeft,
} from "lucide-vue-next";

interface RoleOption {
    id: string;
    title: string;
    subtitle: string;
    description: string;
    href: string;
    icon: "user" | "building" | "expert";
    features: string[];
}

const roles: RoleOption[] = [
    {
        id: "user",
        title: "As a User",
        subtitle: "Individual",
        description:
            "I want to find experts and book 1-on-1 consultations instantly.",
        href: route("register.user"),
        icon: "user",
        features: [
            "Browse 1000+ Experts",
            "Instant Booking",
            "Secure Payments",
        ],
    },
    {
        id: "client",
        title: "As a Client",
        subtitle: "Company / SME",
        description:
            "I need to manage bookings for my team and access enterprise features.",
        href: route("register.client"),
        icon: "building",
        features: [
            "Team Dashboard",
            "Centralized Billing",
            "Talent Management",
        ],
    },
    {
        id: "expert",
        title: "As an Expert",
        subtitle: "Professional",
        description:
            "I want to offer my expertise, manage my schedule, and earn income.",
        href: route("register.expert"),
        icon: "expert",
        features: ["Set Availability", "Video Tools", "Monetize Skills"],
    },
];
</script>

<template>
    <Head title="Get Started" />

    <div class="min-h-screen bg-bg-secondary flex flex-col">
        <!-- Minimal Header -->
        <header
            class="w-full py-6 px-6 flex items-center justify-between border-b border-border-primary bg-bg-primary"
        >
            <Link href="/" class="flex items-center gap-2">
                <img
                    src="/images/darklogo.png"
                    alt="Konekto"
                    class="h-8 w-auto"
                />
            </Link>
            <Link
                href="/"
                class="flex items-center gap-1 text-sm font-medium text-text-secondary hover:text-text-primary transition-colors"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to Home
            </Link>
        </header>

        <!-- Main Content -->
        <main class="grow flex items-center justify-center p-6">
            <div class="max-w-5xl w-full">
                <!-- Hero Text -->
                <div class="text-center mb-12">
                    <h2
                        class="text-3xl md:text-4xl font-bold text-text-primary mb-4"
                    >
                        How will you use Konekto?
                    </h2>
                    <p
                        class="text-lg text-text-secondary max-w-2xl mx-auto leading-relaxed"
                    >
                        Choose your role to get a personalized experience. You
                        can always add more roles later.
                    </p>
                </div>

                <!-- Role Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                    <Link
                        v-for="role in roles"
                        :key="role.id"
                        :href="role.href"
                        class="group relative cursor-pointer rounded-2xl p-8 border-2 transition-all duration-300 ease-in-out bg-bg-primary border-border-primary hover:border-brand hover:shadow-xl hover:shadow-brand/10 hover:scale-[1.02]"
                    >
                        <!-- Icon -->
                        <div
                            class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-bg-tertiary text-text-secondary group-hover:bg-brand group-hover:text-white transition-colors"
                        >
                            <User v-if="role.icon === 'user'" class="h-7 w-7" />
                            <Building2
                                v-else-if="role.icon === 'building'"
                                class="h-7 w-7"
                            />
                            <Award v-else class="h-7 w-7" />
                        </div>

                        <!-- Content -->
                        <div
                            class="mb-2 text-xs font-bold uppercase tracking-wider text-brand"
                        >
                            {{ role.subtitle }}
                        </div>
                        <h3
                            class="mb-3 text-xl font-bold text-text-primary flex items-center gap-2"
                        >
                            {{ role.title }}
                            <ChevronRight
                                class="h-5 w-5 text-text-secondary opacity-0 -translate-x-2 group-hover:opacity-100 group-hover:translate-x-0 transition-all"
                            />
                        </h3>
                        <p
                            class="text-sm text-text-secondary leading-relaxed mb-6 min-h-[48px]"
                        >
                            {{ role.description }}
                        </p>

                        <!-- Features List -->
                        <div
                            class="space-y-2 pt-6 border-t border-border-primary"
                        >
                            <div
                                v-for="(feature, idx) in role.features"
                                :key="idx"
                                class="flex items-center gap-2 text-xs font-medium text-text-secondary"
                            >
                                <div
                                    class="w-1.5 h-1.5 rounded-full bg-text-secondary group-hover:bg-brand transition-colors"
                                />
                                {{ feature }}
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Footer -->
                <div class="flex justify-center">
                    <p class="text-sm text-text-secondary">
                        Already have an account?
                        <Link
                            href="/?login=true"
                            class="font-semibold text-brand hover:underline"
                        >
                            Log in
                        </Link>
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
