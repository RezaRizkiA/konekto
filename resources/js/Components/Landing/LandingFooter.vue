<script setup lang="ts">
import { Twitter, Linkedin } from "lucide-vue-next";

// Footer links organized by section
const platformLinks = [
    { name: "Browse Experts", href: "#experts" },
    { name: "How it Works", href: "#" },
    { name: "Pricing", href: "#" },
    { name: "Enterprise", href: "#enterprise" },
];

const companyLinks = [
    { name: "About Us", href: "#about" },
    { name: "Careers", href: "#" },
    { name: "Blog", href: "#" },
    { name: "Become an Expert", href: "#" },
];

const legalLinks = [
    { name: "Privacy Policy", href: "#" },
    { name: "Terms of Service", href: "#" },
    { name: "Cookie Policy", href: "#" },
    { name: "Dispute Resolution", href: "#" },
];
</script>

<template>
    <footer class="bg-slate-900 py-12 text-slate-400">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
                <!-- Brand & Socials -->
                <div class="pr-8">
                    <div class="mb-4 flex items-center gap-2 text-white">
                        <img
                            src="/images/darklogo.png"
                            alt="Konekto"
                            class="h-8 w-auto invert"
                        />
                    </div>
                    <p class="text-sm leading-6">
                        Connecting you with the world's best minds. Accelerate
                        your growth with on-demand expertise.
                    </p>
                    <div class="mt-6 flex gap-4">
                        <a
                            class="text-slate-400 hover:text-white"
                            href="#"
                            aria-label="Twitter"
                        >
                            <Twitter class="h-5 w-5" />
                        </a>
                        <a
                            class="text-slate-400 hover:text-white"
                            href="#"
                            aria-label="LinkedIn"
                        >
                            <Linkedin class="h-5 w-5" />
                        </a>
                    </div>
                </div>

                <!-- Platform Links -->
                <div class="mt-8 lg:mt-0">
                    <h3 class="text-sm font-semibold text-white">Platform</h3>
                    <ul class="mt-4 space-y-3 text-sm" role="list">
                        <li v-for="link in platformLinks" :key="link.name">
                            <a class="hover:text-white" :href="link.href">{{
                                link.name
                            }}</a>
                        </li>
                    </ul>
                </div>

                <!-- Company Links -->
                <div class="mt-8 lg:mt-0">
                    <h3 class="text-sm font-semibold text-white">Company</h3>
                    <ul class="mt-4 space-y-3 text-sm" role="list">
                        <li v-for="link in companyLinks" :key="link.name">
                            <a class="hover:text-white" :href="link.href">{{
                                link.name
                            }}</a>
                        </li>
                    </ul>
                </div>

                <!-- Legal Links -->
                <div class="mt-8 lg:mt-0">
                    <h3 class="text-sm font-semibold text-white">Legal</h3>
                    <ul class="mt-4 space-y-3 text-sm" role="list">
                        <li v-for="link in legalLinks" :key="link.name">
                            <a class="hover:text-white" :href="link.href">{{
                                link.name
                            }}</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div
                class="mt-12 border-t border-slate-800 pt-8 text-xs text-slate-500"
            >
                <p>
                    &copy; {{ new Date().getFullYear() }} Konekto Inc. All
                    rights reserved.
                </p>
            </div>
        </div>
    </footer>
</template>
