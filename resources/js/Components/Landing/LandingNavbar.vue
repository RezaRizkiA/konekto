<script setup lang="ts">
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import ThemeToggle from "@/Components/UI/ThemeToggle.vue";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();

const isMenuOpen = ref(false);

const navigation = [
    { name: "Find Experts", href: "#experts" },
    { name: "Enterprise Solutions", href: "#enterprise" },
    { name: "About", href: "#about" },
];
</script>

<template>
    <header
        class="sticky top-0 z-50 w-full border-b border-border-primary bg-bg-primary/90 backdrop-blur-md"
    >
        <div
            class="mx-auto flex h-20 max-w-7xl items-center justify-between px-6 lg:px-8"
        >
            <!-- Logo -->
            <Link href="/" class="flex items-center gap-2">
                <img
                    src="/images/darklogo.png"
                    alt="Konekto"
                    class="h-8 w-auto"
                />
            </Link>

            <!-- Desktop Nav -->
            <nav class="hidden md:flex items-center gap-8">
                <a
                    v-for="item in navigation"
                    :key="item.name"
                    :href="item.href"
                    class="text-sm font-medium text-text-primary hover:text-brand transition-colors"
                >
                    {{ item.name }}
                </a>
            </nav>

            <!-- Actions -->
            <div class="flex items-center gap-3">
                <ThemeToggle />
                <Link
                    :href="route('login')"
                    class="hidden sm:inline-flex h-10 items-center justify-center rounded-lg bg-brand px-6 text-sm font-bold text-white shadow-sm transition-all hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Log In
                </Link>

                <!-- Mobile Menu Button -->
                <button
                    class="md:hidden flex h-10 w-10 items-center justify-center rounded-lg text-text-primary hover:bg-bg-secondary"
                    @click="isMenuOpen = !isMenuOpen"
                >
                    <svg
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                    >
                        <path
                            v-if="!isMenuOpen"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                        />
                        <path
                            v-else
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div
            v-if="isMenuOpen"
            class="md:hidden border-t border-border-primary bg-bg-primary px-6 py-4 shadow-lg"
        >
            <div class="flex flex-col space-y-4">
                <a
                    v-for="item in navigation"
                    :key="item.name"
                    :href="item.href"
                    class="text-base font-medium text-text-primary"
                    @click="isMenuOpen = false"
                >
                    {{ item.name }}
                </a>
                <Link
                    :href="route('login')"
                    class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-brand font-bold text-white"
                    @click="isMenuOpen = false"
                >
                    Log In
                </Link>
            </div>
        </div>
    </header>
</template>
