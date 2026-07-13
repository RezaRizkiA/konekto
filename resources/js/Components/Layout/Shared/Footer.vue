<script setup lang="ts">
import { ArrowRight, Podcast } from "lucide-vue-next";
import { Icon } from "@iconify/vue";
import { Link } from "@inertiajs/vue3";

// Footer links matching Footer.tsx structure
const platformLinks = [
    "Browse Experts",
    "How it Works",
    "Enterprise Solutions",
    "Pricing",
    "Success Stories",
];

const companyLinks = [
    "About Us",
    "Careers",
    "Manifesto",
    "Press Kit",
    "Contact",
];

const legalLinks = [
    { label: "Terms of Service", routeName: "terms" },
    { label: "Privacy Policy", routeName: "privacy" },
];
</script>

<template>
    <footer class="bg-secondary text-on-secondary">
        <!-- Top Grid: Links -->
        <div
            class="mx-auto max-w-[1440px] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 border-b border-outline"
        >
            <!-- Brand Column -->
            <div
                class="p-8 lg:p-12 border-b md:border-b-0 md:border-r border-outline flex flex-col justify-between"
            >
                <div>
                    <div class="flex flex-1 mb-6">
                        <Link href="/" class="flex-center gap-2 group">
                            <div
                                class="flex-center h-8 w-8 rounded-lg bg-primary text-on-primary"
                            >
                                <Podcast class="h-4 w-4" />
                            </div>
                            <h1
                                class="text-2xl uppercase font-bold tracking-tight text-on-secondary"
                            >
                                Konekto
                            </h1>
                        </Link>
                    </div>
                    <p
                        class="text-on-secondary text-sm leading-relaxed max-w-xs"
                    >
                        The infrastructure for expertise. We connect ambition
                        with experience to accelerate global innovation.
                    </p>
                </div>
                <div class="mt-8 flex gap-4">
                    <a
                        href="https://x.com/konekto_hq"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 border border-outline flex items-center justify-center hover:bg-secondary-container hover:border-primary hover:text-on-secondary-container transition-colors text-on-secondary"
                    >
                        <Icon icon="pajamas:twitter" class="h-4 w-4" />
                    </a>
                    <a
                        href="https://linkedin.com/company/konekto-hq"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 border border-outline flex items-center justify-center hover:bg-secondary-container hover:border-primary hover:text-on-secondary-container transition-colors text-on-secondary"
                    >
                        <Icon icon="mdi:linkedin" class="h-4 w-4" />
                    </a>
                    <a
                        href="https://instagram.com/konekto.id"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 border border-outline flex items-center justify-center hover:bg-secondary-container hover:border-primary hover:text-on-secondary-container transition-colors text-on-secondary"
                    >
                        <Icon icon="mdi:instagram" class="h-4 w-4" />
                    </a>
                    <a
                        href="https://facebook.com/konekto"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 border border-outline flex items-center justify-center hover:bg-secondary-container hover:border-primary hover:text-on-secondary-container transition-colors text-on-secondary"
                    >
                        <Icon icon="ri:facebook-fill" class="h-4 w-4" />
                    </a>
                    <a
                        href="https://konekto.id"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 border border-outline flex items-center justify-center hover:bg-secondary-container hover:border-primary hover:text-on-secondary-container transition-colors text-on-secondary"
                    >
                        <Icon icon="mdi:web" class="h-4 w-4" />
                    </a>
                </div>
            </div>

            <!-- Links Column 1 -->
            <div
                class="p-8 lg:p-12 border-b md:border-b-0 lg:border-r border-outline"
            >
                <h4
                    class="font-mono text-xs font-bold uppercase tracking-widest text-on-secondary mb-6"
                >
                    Platform
                </h4>
                <ul class="space-y-4">
                    <li v-for="item in platformLinks" :key="item">
                        <a
                            href="#"
                            class="text-sm font-bold uppercase tracking-wide text-on-secondary hover:pl-2 transition-all block"
                        >
                            {{ item }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Links Column 2 -->
            <div
                class="p-8 lg:p-12 border-b md:border-b-0 md:border-r border-white/20"
            >
                <h4
                    class="font-mono text-xs font-bold uppercase tracking-widest text-on-secondary mb-6"
                >
                    Company
                </h4>
                <ul class="space-y-4">
                    <li v-for="item in companyLinks" :key="item">
                        <a
                            href="#"
                            class="text-sm font-bold uppercase tracking-wide text-on-secondary hover:pl-2 transition-all block"
                        >
                            {{ item }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Newsletter / Action -->
            <div class="p-8 lg:p-12">
                <h4
                    class="font-mono text-xs font-bold uppercase tracking-widest text-on-secondary mb-6"
                >
                    Stay Ahead
                </h4>
                <p class="text-xs text-on-secondary mb-4">
                    Weekly insights from industry leaders.
                </p>
                <div class="relative">
                    <input
                        type="email"
                        placeholder="EMAIL ADDRESS"
                        class="w-full bg-transparent border-b border-outline py-3 text-sm font-mono text-on-secondary placeholder:text-on-secondary focus:outline-none focus:border-primary transition-colors"
                    />
                    <button
                        class="absolute right-0 top-2 text-on-secondary hover:text-on-secondary-fixed"
                    >
                        <ArrowRight class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Bottom Massive Text -->
        <div
            class="mx-auto max-w-[1440px] px-6 lg:px-12 py-6 flex flex-col md:flex-row justify-between items-end"
        >
            <div
                class="text-[10px] font-mono text-on-secondary uppercase tracking-widest mb-4 md:mb-1"
            >
                &copy; {{ new Date().getFullYear() }} Konekto Inc. All Systems
                Operational.
            </div>
            <div class="mb-4 flex gap-5 md:mb-1">
                <Link
                    v-for="item in legalLinks"
                    :key="item.routeName"
                    :href="route(item.routeName)"
                    class="text-[10px] font-mono font-bold uppercase tracking-widest text-on-secondary hover:text-tertiary transition-colors"
                >
                    {{ item.label }}
                </Link>
            </div>
            <h1
                class="text-[12vw] leading-none font-black text-on-secondary/50 select-none pointer-events-none"
            >
                KONEKTO
            </h1>
        </div>
    </footer>
</template>
