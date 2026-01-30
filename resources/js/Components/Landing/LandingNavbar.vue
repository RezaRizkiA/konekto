<script setup lang="ts">
import { ref, onMounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { Menu, X } from "lucide-vue-next";
import ThemeToggle from "@/Components/UI/ThemeToggle.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();

const isMenuOpen = ref(false);
const isLoginModalOpen = ref(false);

const navigation = [
    { name: "Find Experts", href: "#experts" },
    { name: "Enterprise Solutions", href: "#enterprise" },
    { name: "About", href: "#about" },
];

// Check for login query param on mount
onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("login") === "true") {
        isLoginModalOpen.value = true;
        // Clean up the URL without triggering navigation
        window.history.replaceState({}, "", "/");
    }
});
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
                <button
                    @click="isLoginModalOpen = true"
                    class="hidden md:inline-flex h-10 items-center justify-center rounded-lg bg-brand px-6 text-sm font-bold text-white shadow-sm transition-all hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Log In
                </button>

                <!-- Mobile Menu Button -->
                <button
                    class="md:hidden flex h-10 w-10 items-center justify-center rounded-lg text-text-primary hover:bg-bg-secondary"
                    @click="isMenuOpen = !isMenuOpen"
                >
                    <X v-if="isMenuOpen" class="h-6 w-6" />
                    <Menu v-else class="h-6 w-6" />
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
                <button
                    @click="
                        isMenuOpen = false;
                        isLoginModalOpen = true;
                    "
                    class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-brand font-bold text-white"
                >
                    Log In
                </button>
            </div>
        </div>
    </header>

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
</template>
