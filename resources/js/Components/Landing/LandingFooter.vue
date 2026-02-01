<script setup lang="ts">
import { ArrowRight, Twitter, Linkedin, Globe, Podcast } from "lucide-vue-next";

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
</script>

<template>
    <footer class="bg-black text-white border-t-2 border-black">
        <!-- Top Grid: Links -->
        <div
            class="mx-auto max-w-[1440px] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 border-b border-white/20"
        >
            <!-- Brand Column -->
            <div
                class="p-8 lg:p-12 border-b md:border-b-0 md:border-r border-white/20 flex flex-col justify-between"
            >
                <div>
                    <div class="flex items-center gap-2 mb-6">
                        <div
                            class="w-8 h-8 bg-primary border border-white flex items-center justify-center"
                        >
                            <Podcast class="h-6 w-6" />
                        </div>
                        <span
                            class="font-bold text-xl uppercase tracking-widest"
                            >Konekto</span
                        >
                    </div>
                    <p class="text-gray-400 text-sm leading-relaxed max-w-xs">
                        The infrastructure for expertise. We connect ambition
                        with experience to accelerate global innovation.
                    </p>
                </div>
                <div class="mt-8 flex gap-4">
                    <a
                        href="#"
                        class="w-10 h-10 border border-white/30 flex items-center justify-center hover:bg-primary hover:border-primary hover:text-white transition-colors text-gray-400"
                    >
                        <Twitter class="h-4 w-4" />
                    </a>
                    <a
                        href="#"
                        class="w-10 h-10 border border-white/30 flex items-center justify-center hover:bg-primary hover:border-primary hover:text-white transition-colors text-gray-400"
                    >
                        <Linkedin class="h-4 w-4" />
                    </a>
                    <a
                        href="#"
                        class="w-10 h-10 border border-white/30 flex items-center justify-center hover:bg-primary hover:border-primary hover:text-white transition-colors text-gray-400"
                    >
                        <Globe class="h-4 w-4" />
                    </a>
                </div>
            </div>

            <!-- Links Column 1 -->
            <div
                class="p-8 lg:p-12 border-b md:border-b-0 lg:border-r border-white/20"
            >
                <h4
                    class="font-mono text-xs font-bold uppercase tracking-widest text-primary mb-6"
                >
                    Platform
                </h4>
                <ul class="space-y-4">
                    <li v-for="item in platformLinks" :key="item">
                        <a
                            href="#"
                            class="text-sm font-bold uppercase tracking-wide text-gray-400 hover:text-white hover:pl-2 transition-all block"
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
                    class="font-mono text-xs font-bold uppercase tracking-widest text-primary mb-6"
                >
                    Company
                </h4>
                <ul class="space-y-4">
                    <li v-for="item in companyLinks" :key="item">
                        <a
                            href="#"
                            class="text-sm font-bold uppercase tracking-wide text-gray-400 hover:text-white hover:pl-2 transition-all block"
                        >
                            {{ item }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Newsletter / Action -->
            <div class="p-8 lg:p-12">
                <h4
                    class="font-mono text-xs font-bold uppercase tracking-widest text-primary mb-6"
                >
                    Stay Ahead
                </h4>
                <p class="text-xs text-gray-400 mb-4">
                    Weekly insights from industry leaders.
                </p>
                <div class="relative">
                    <input
                        type="email"
                        placeholder="EMAIL ADDRESS"
                        class="w-full bg-transparent border-b border-white/30 py-3 text-sm font-mono text-white placeholder:text-gray-600 focus:outline-none focus:border-primary transition-colors"
                    />
                    <button
                        class="absolute right-0 top-2 text-gray-400 hover:text-primary"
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
                class="text-[10px] font-mono text-gray-500 uppercase tracking-widest mb-4 md:mb-1"
            >
                &copy; {{ new Date().getFullYear() }} Konekto Inc. All Systems
                Operational.
            </div>
            <h1
                class="text-[12vw] leading-none font-black text-[#1a1a1a] select-none pointer-events-none"
            >
                KONEKTO
            </h1>
        </div>
    </footer>
</template>
