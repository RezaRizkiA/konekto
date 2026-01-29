<script setup lang="ts">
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
                            <svg
                                class="h-5 w-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84"
                                />
                            </svg>
                        </a>
                        <a
                            class="text-slate-400 hover:text-white"
                            href="#"
                            aria-label="LinkedIn"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    clip-rule="evenodd"
                                    d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"
                                    fill-rule="evenodd"
                                />
                            </svg>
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
