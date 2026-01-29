<script setup lang="ts">
// 1. Vue imports
import { ref } from "vue";

// 2. Inertia imports
import { Link } from "@inertiajs/vue3";

// 3. Component imports
import KButton from "@/Components/UI/KButton.vue";

// Props
defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();

// Reactive state
const isMobileMenuOpen = ref(false);

// Methods
const toggleMobileMenu = () => {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
};

const closeMobileMenu = () => {
    isMobileMenuOpen.value = false;
};
</script>

<template>
    <nav
        class="fixed w-full z-50 bg-white/90 backdrop-blur-md border-b border-gray-100"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <Link href="/" class="flex items-center">
                    <img
                        src="/images/darklogo.png"
                        alt="Konekto"
                        class="h-12 w-auto"
                    />
                </Link>

                <!-- Desktop Nav -->
                <div class="hidden md:flex items-center space-x-8">
                    <a
                        href="#experts"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    >
                        Find Experts
                    </a>
                    <a
                        href="#enterprise"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    >
                        Enterprise
                    </a>
                    <a
                        href="#about"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    >
                        About
                    </a>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <template v-if="canLogin">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="text-gray-900 font-medium text-sm"
                        >
                            Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="text-gray-900 font-medium text-sm"
                            >
                                Log In
                            </Link>
                            <KButton
                                v-if="canRegister"
                                variant="primary"
                                size="sm"
                                :href="route('register')"
                            >
                                Sign Up
                            </KButton>
                        </template>
                    </template>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden">
                    <button
                        type="button"
                        class="text-gray-500 hover:text-gray-900 transition-colors"
                        aria-label="Toggle menu"
                        @click="toggleMobileMenu"
                    >
                        <!-- Hamburger icon -->
                        <svg
                            v-if="!isMobileMenuOpen"
                            class="w-6 h-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"
                            />
                        </svg>
                        <!-- Close icon -->
                        <svg
                            v-else
                            class="w-6 h-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div
            v-show="isMobileMenuOpen"
            class="md:hidden bg-white border-t border-gray-100"
        >
            <div class="px-4 py-4 space-y-4">
                <!-- Nav Links -->
                <a
                    href="#experts"
                    class="block text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    @click="closeMobileMenu"
                >
                    Find Experts
                </a>
                <a
                    href="#enterprise"
                    class="block text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    @click="closeMobileMenu"
                >
                    Enterprise
                </a>
                <a
                    href="#about"
                    class="block text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                    @click="closeMobileMenu"
                >
                    About
                </a>

                <!-- Auth Links -->
                <template v-if="canLogin">
                    <div
                        v-if="!$page.props.auth.user"
                        class="pt-4 border-t border-gray-100 space-y-3"
                    >
                        <Link
                            :href="route('login')"
                            class="block text-gray-900 font-medium text-sm"
                            @click="closeMobileMenu"
                        >
                            Log In
                        </Link>
                        <KButton
                            v-if="canRegister"
                            variant="primary"
                            size="sm"
                            :href="route('register')"
                            class="w-full"
                            @click="closeMobileMenu"
                        >
                            Sign Up
                        </KButton>
                    </div>
                    <div v-else class="pt-4 border-t border-gray-100">
                        <Link
                            :href="route('dashboard')"
                            class="block text-gray-900 font-medium text-sm"
                            @click="closeMobileMenu"
                        >
                            Dashboard
                        </Link>
                    </div>
                </template>
            </div>
        </div>
    </nav>
</template>
