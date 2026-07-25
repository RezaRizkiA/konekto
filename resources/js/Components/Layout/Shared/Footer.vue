<script setup lang="ts">
import { Icon } from "@iconify/vue";
import { Link, router } from "@inertiajs/vue3";
import { ArrowRight, Podcast } from "lucide-vue-next";

interface FooterLink {
    label: string;
    href?: string;
    routeName?: string;
    anchor?: string;
}

const footerGroups: Array<{ title: string; links: FooterLink[] }> = [
    {
        title: "Platform",
        links: [
            { label: "Browse experts", routeName: "experts.index" },
            { label: "How it works", routeName: "welcome", anchor: "how-it-works" },
            { label: "Featured experts", routeName: "welcome", anchor: "experts" },
        ],
    },
    {
        title: "Company",
        links: [
            { label: "Become an expert", routeName: "register.expert" },
            { label: "Client stories", routeName: "welcome", anchor: "testimonials" },
            { label: "Frequently asked questions", routeName: "welcome", anchor: "faq" },
        ],
    },
    {
        title: "Help",
        links: [
            { label: "Help center", routeName: "welcome", anchor: "faq" },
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

const resolveHref = (link: FooterLink): string => {
    if (link.routeName) {
        const baseRoute = route(link.routeName);
        return link.anchor ? `${baseRoute}#${link.anchor}` : baseRoute;
    }
    return link.href ?? "/";
};

const handleLinkClick = (event: Event, link: FooterLink): void => {
    if (link.anchor && link.routeName) {
        event.preventDefault();
        const targetRoute = route(link.routeName);
        const currentPath = window.location.pathname;
        
        if (currentPath === targetRoute || currentPath === '/') {
            const element = document.getElementById(link.anchor);
            if (element) {
                element.scrollIntoView({ behavior: "smooth", block: "start" });
            }
        } else {
            router.visit(targetRoute, {
                onSuccess: () => {
                    setTimeout(() => {
                        const anchorId = link.anchor;
                        if (anchorId) {
                            const element = document.getElementById(anchorId);
                            if (element) {
                                element.scrollIntoView({ behavior: "smooth", block: "start" });
                            }
                        }
                    }, 100);
                },
            });
        }
    }
};
</script>

<template>
    <footer class="bg-surface-dark py-16 font-sans text-white lg:py-24">
        <div class="app-container">
            <div
                class="grid grid-cols-1 gap-12 md:grid-cols-2 lg:grid-cols-5 lg:gap-8"
            >
                <div class="lg:col-span-2">
                    <Link href="/" class="flex items-center gap-2 group">
                        <div
                            class="flex-center h-8 w-8 rounded-lg bg-primary text-on-primary"
                        >
                            <Podcast class="h-4 w-4" />
                        </div>
                        <h1
                            class="text-2xl uppercase font-bold tracking-tight text-white"
                        >
                            Konekto
                        </h1>
                    </Link>
                    <p class="mt-5 text-sm leading-6 text-white/80">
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
                            class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-white/20 text-white transition-colors hover:border-signature-peach hover:text-signature-peach focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            :aria-label="social.label"
                        >
                            <Icon
                                :icon="social.icon"
                                class="h-5 w-5"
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
                    <ul class="mt-6 space-y-1">
                        <li v-for="link in group.links" :key="link.label">
                            <Link
                                :href="resolveHref(link)"
                                @click="(e) => handleLinkClick(e, link)"
                                class="inline-flex min-h-11 items-center py-2 text-sm leading-6 text-white/80 transition-colors hover:text-signature-peach focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="mt-14 border-t border-white/10 pt-8 text-center">
                <p class="text-sm text-white/70">
                    &copy; {{ new Date().getFullYear() }} Konekto. All rights
                    reserved.
                </p>
            </div>
        </div>
    </footer>
</template>
