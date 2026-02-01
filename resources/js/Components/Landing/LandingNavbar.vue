<script setup lang="ts">
import { ref, onMounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { Menu, X, Workflow } from "lucide-vue-next";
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
    { name: "Enterprise", href: "#enterprise" },
    { name: "Community", href: "#community" },
    { name: "Pricing", href: "#pricing" },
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
    <!-- Navbar with bottom border in neo-brutalist style -->
    <header class="relative w-full z-50 bg-[#FDFCF8] border-b-2 border-black">
        <div class="w-full flex flex-col desktop:flex-row">
            <!-- LEFT COLUMN: Logo + Main Navigation (60%) -->
            <div
                class="w-full desktop:w-[60%] px-6 desktop:px-12 h-20 md:h-24 flex items-center justify-between desktop:justify-start desktop:gap-12 2xl:gap-16"
            >
                <!-- Logo -->
                <Link href="/" class="flex items-center gap-2 shrink-0">
                    <div
                        class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
                    >
                        <Workflow class="h-6 w-6" />
                    </div>
                    <h1
                        class="text-xl md:text-2xl font-black tracking-tight uppercase text-black"
                    >
                        Konekto.
                    </h1>
                </Link>

                <!-- Desktop Navigation - Uses custom breakpoint -->
                <nav class="hidden desktop:flex items-center gap-4 2xl:gap-6">
                    <a
                        v-for="item in navigation"
                        :key="item.name"
                        :href="item.href"
                        class="text-sm font-bold uppercase tracking-wide text-black hover:text-primary transition-colors whitespace-nowrap"
                    >
                        {{ item.name }}
                    </a>
                </nav>

                <!-- Mobile/Tablet Menu Toggle -->
                <button
                    class="desktop:hidden flex h-10 w-10 items-center justify-center text-black hover:bg-gray-100 border border-black"
                    @click="isMenuOpen = !isMenuOpen"
                >
                    <X v-if="isMenuOpen" class="h-6 w-6" />
                    <Menu v-else class="h-6 w-6" />
                </button>
            </div>

            <!-- RIGHT COLUMN: Actions (40%) - Uses custom breakpoint -->
            <div
                class="hidden desktop:flex w-full desktop:w-[40%] h-24 items-center justify-end px-6 desktop:px-12 bg-[#FDFCF8]"
            >
                <div class="flex items-center gap-3">
                    <ThemeToggle />
                    <button
                        @click="isLoginModalOpen = true"
                        class="inline-flex h-10 items-center justify-center bg-black px-6 text-sm font-bold uppercase tracking-widest text-white transition-all hover:bg-primary hover:shadow-[4px_4px_0px_0px_rgba(0,0,0,0.2)]"
                    >
                        Log In
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile/Tablet Menu Dropdown -->
        <div
            v-if="isMenuOpen"
            class="desktop:hidden border-t-2 border-black bg-white px-6 py-4 shadow-xl"
        >
            <div class="flex flex-col space-y-4">
                <a
                    v-for="item in navigation"
                    :key="item.name"
                    :href="item.href"
                    class="text-lg font-bold uppercase text-black hover:text-primary transition-colors"
                    @click="isMenuOpen = false"
                >
                    {{ item.name }}
                </a>
                <div
                    class="pt-4 border-t border-gray-200 flex items-center gap-3"
                >
                    <ThemeToggle />
                    <button
                        @click="
                            isMenuOpen = false;
                            isLoginModalOpen = true;
                        "
                        class="inline-flex h-12 grow items-center justify-center bg-primary font-bold uppercase tracking-widest text-white border border-black shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]"
                    >
                        Log In
                    </button>
                </div>
            </div>
        </div>
    </header>

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
</template>
