<script setup lang="ts">
import { Icon } from "@iconify/vue";
import { Link } from "@inertiajs/vue3";

interface FooterLink {
    label: string;
    href?: string;
    routeName?: string;
}

const footerGroups: Array<{ title: string; links: FooterLink[] }> = [
    {
        title: "Platform",
        links: [
            { label: "Browse experts", routeName: "experts.index" },
            { label: "How it works", href: "/#how-it-works" },
            { label: "Featured experts", href: "/#experts" },
        ],
    },
    {
        title: "Company",
        links: [
            { label: "Become an expert", routeName: "register.expert" },
            { label: "Client stories", href: "/#testimonials" },
            { label: "Frequently asked questions", href: "/#faq" },
        ],
    },
    {
        title: "Help",
        links: [
            { label: "Help center", href: "/#faq" },
            { label: "Privacy policy", routeName: "privacy" },
            { label: "Terms of service", routeName: "terms" },
        ],
    },
];

const socialLinks = [
    {
        label: "Konekto on X",
        href: "https://x.com/konekto_hq",
        icon: "pajamas:twitter",
    },
    {
        label: "Konekto on LinkedIn",
        href: "https://linkedin.com/company/konekto-hq",
        icon: "mdi:linkedin",
    },
    {
        label: "Konekto on Instagram",
        href: "https://instagram.com/konekto.id",
        icon: "mdi:instagram",
    },
    {
        label: "Konekto on Facebook",
        href: "https://facebook.com/konekto",
        icon: "ri:facebook-fill",
    },
    {
        label: "Konekto website",
        href: "https://konekto.id",
        icon: "mdi:web",
    },
] as const;

const resolveHref = (link: FooterLink): string =>
    link.routeName ? route(link.routeName) : (link.href ?? "/");
</script>

<template>
    <footer class="bg-marketing-ink py-16 font-marketing text-white lg:py-24">
        <div class="app-container">
            <div
                class="grid grid-cols-1 gap-12 md:grid-cols-2 lg:grid-cols-4 lg:gap-8"
            >
                <div class="md:pr-8">
                    <Link
                        href="/"
                        class="inline-flex text-3xl font-normal leading-tight text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                    >
                        Konekto
                    </Link>
                    <p class="mt-5 max-w-sm text-sm leading-6 text-white/65">
                        A consultation platform that connects important
                        decisions with experienced specialists and practical
                        guidance.
                    </p>

                    <nav
                        class="mt-8 flex flex-wrap gap-3"
                        aria-label="Konekto social media"
                    >
                        <a
                            v-for="social in socialLinks"
                            :key="social.label"
                            :href="social.href"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/20 text-white transition-colors hover:border-marketing-peach hover:text-marketing-peach focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            :aria-label="social.label"
                        >
                            <Icon
                                :icon="social.icon"
                                class="h-4 w-4"
                                aria-hidden="true"
                            />
                        </a>
                    </nav>
                </div>

                <nav
                    v-for="group in footerGroups"
                    :key="group.title"
                    :aria-label="`${group.title} footer links`"
                >
                    <h2
                        class="text-sm font-medium uppercase tracking-widest text-white"
                    >
                        {{ group.title }}
                    </h2>
                    <ul class="mt-6 space-y-3">
                        <li v-for="link in group.links" :key="link.label">
                            <Link
                                :href="resolveHref(link)"
                                class="inline-flex min-h-7 items-center text-sm leading-6 text-white/65 transition-colors hover:text-marketing-peach focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="mt-14 border-t border-white/10 pt-8 text-center">
                <p class="text-sm text-white/50">
                    &copy; {{ new Date().getFullYear() }} Konekto. All rights
                    reserved.
                </p>
            </div>
        </div>
    </footer>
</template>
