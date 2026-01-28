<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import KButton from "@/Components/UI/KButton.vue";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <nav
        class="fixed w-full z-50 bg-white/90 backdrop-blur-md border-b border-gray-100"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <a href="/" class="flex items-center gap-2">
                    <img
                        src="/images/logo.png"
                        alt="Konekto"
                        class="h-16 w-auto"
                    />
                </a>

                <!-- Desktop Nav -->
                <div class="hidden md:flex items-center space-x-8">
                    <a
                        href="#experts"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                        >Find Experts</a
                    >
                    <a
                        href="#enterprise"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                        >Enterprise</a
                    >
                    <a
                        href="#about"
                        class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors"
                        >About</a
                    >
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
                    <button class="text-gray-500 hover:text-gray-900">
                        <svg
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
                    </button>
                </div>
            </div>
        </div>
    </nav>
</template>
