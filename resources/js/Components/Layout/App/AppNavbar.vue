<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { Podcast } from "lucide-vue-next";
import { Icon } from "@iconify/vue";
import NotificationDropdown from "@/Components/Shared/NotificationDropdown.vue";
import ProfileDropdown from "@/Components/Shared/ProfileDropdown.vue";
import BaseButton from "@/Components/UI/BaseButton.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import { useTheme } from "@/Composables/useTheme";

interface Props {
    user?: {
        id: number;
        name: string;
        email: string;
        avatar?: string | null;
    } | null;
    searchQuery: string;
    isNotificationOpen: boolean;
    isProfileOpen: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    "update:search-query": [value: string];
    search: [];
    logout: [];
    dashboard: [];
    "toggle-notification": [];
    "toggle-profile": [];
    "close-dropdowns": [];
}>();

const localSearch = ref(props.searchQuery);

watch(
    () => props.searchQuery,
    (val) => {
        localSearch.value = val;
    },
);

const handleSearch = () => {
    emit("update:search-query", localSearch.value);
    emit("search");
};

// Theme Toggle Logic
const { isDark, toggleTheme } = useTheme();

// Login Modal (for guest users)
const isLoginModalOpen = ref(false);

const isMenuOpen = ref(false);
</script>

<template>
    <header
        class="app-container sticky top-4 z-50 h-14 sm:h-16 transition-all duration-300"
    >
        <div class="flex-between h-full px-3 sm:px-4 md:px-6 bg-surface/70 dark:bg-surface-container/80 backdrop-blur-sm border border-outline-variant rounded-full shadow-glow-primary">
            <!-- Logo -->
            <div class="flex flex-1 justify-start">
                <Link href="/experts" class="flex items-center gap-1.5 sm:gap-2 group">
                    <div
                        class="flex-center h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-primary text-on-primary"
                    >
                        <Podcast class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                    </div>
                    <h1
                        class="text-lg sm:text-xl lg:text-2xl uppercase font-bold tracking-tight text-primary"
                    >
                        Konekto
                    </h1>
                </Link>
            </div>

            <!-- Search Input -->
            <div class="flex-2 max-w-md lg:max-w-lg xl:max-w-2xl px-2 sm:px-4 hidden sm:block">
                <div class="relative w-full flex items-center">
                    <input
                        type="text"
                        v-model="localSearch"
                        @keyup.enter="handleSearch"
                        placeholder="Search for experts, skills, or topics..."
                        class="w-full bg-surface-container-low dark:bg-surface-container border border-outline-variant rounded-full py-1.5 sm:py-2 pl-4 sm:pl-5 pr-10 sm:pr-12 text-xs sm:text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary transition-colors"
                    />
                    <button
                        @click="handleSearch"
                        class="absolute right-3 sm:right-4 text-on-surface-variant hover:text-primary transition-colors"
                    >
                        <Icon icon="lucide:search" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </button>
                </div>
            </div>

            <!-- Right Actions -->
            <div class="flex flex-1 items-center justify-end gap-2 sm:gap-3 lg:gap-4">
                <!-- Theme Toggle -->
                <button
                    @click="toggleTheme"
                    class="flex h-8 w-8 sm:h-9 sm:w-9 lg:h-10 lg:w-10 items-center justify-center rounded-full bg-surface-container-low dark:bg-surface-container text-on-surface-variant hover:text-primary hover:bg-primary/10 transition-colors"
                    aria-label="Toggle Theme"
                >
                    <Icon
                        :icon="
                            isDark
                                ? 'solar:sun-bold-duotone'
                                : 'solar:moon-bold-duotone'
                        "
                        class="h-4 w-4 sm:h-5 sm:w-5"
                    />
                </button>

                <!-- Authenticated: Notification + Profile -->
                <template v-if="user">
                    <NotificationDropdown
                        :is-open="isNotificationOpen"
                        @toggle="$emit('toggle-notification')"
                        @close="$emit('close-dropdowns')"
                    />

                    <ProfileDropdown
                        :user="user"
                        :is-open="isProfileOpen"
                        @toggle="$emit('toggle-profile')"
                        @close="$emit('close-dropdowns')"
                        @logout="$emit('logout')"
                        @dashboard="$emit('dashboard')"
                    />
                </template>

                <!-- Guest: Login + Sign Up -->
                <template v-else>
                    <div class="hidden lg:flex items-center gap-2 lg:gap-3">
                        <BaseButton
                            variant="outlined"
                            @click="isLoginModalOpen = true"
                            class="px-3! py-1.5! lg:px-5! lg:py-2! xl:px-6! xl:py-2.5! text-xs lg:text-sm whitespace-nowrap"
                        >
                            Log In
                        </BaseButton>
                        <BaseButton
                            :href="route('register')"
                            variant="primary"
                            class="px-3! py-1.5! lg:px-5! lg:py-2! xl:px-6! xl:py-2.5! text-xs lg:text-sm whitespace-nowrap"
                        >
                            Sign Up
                        </BaseButton>
                    </div>
                    <button
                        class="lg:hidden flex h-8 w-8 sm:h-10 sm:w-10 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container transition-all"
                        @click="isMenuOpen = !isMenuOpen"
                    >
                        <Icon
                            icon="material-symbols:close-rounded"
                            v-if="isMenuOpen"
                            class="h-6 w-6 sm:h-7 sm:w-7"
                        />
                        <Icon
                            icon="material-symbols:menu-rounded"
                            v-else
                            class="h-6 w-6 sm:h-7 sm:w-7"
                        />
                    </button>
                </template>
            </div>
        </div>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-4"
        >
            <div
                v-if="isMenuOpen"
                class="absolute top-[calc(100%+0.5rem)] left-0 w-full lg:hidden overflow-hidden z-60"
            >
                <div class="p-4 sm:p-6 max-h-[80vh] overflow-y-auto bg-surface/90 dark:bg-surface-container/90 backdrop-blur-md border border-outline-variant shadow-glow-primary rounded-2xl sm:rounded-3xl">
                    <!-- Mobile search -->
                    <div class="sm:hidden mb-4">
                        <div class="relative w-full flex items-center">
                            <input
                                type="text"
                                v-model="localSearch"
                                @keyup.enter="handleSearch; isMenuOpen = false"
                                placeholder="Search experts..."
                                class="w-full bg-surface-container-low dark:bg-surface-container border border-outline-variant rounded-full py-2 pl-4 pr-10 text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary transition-colors"
                            />
                            <button
                                @click="handleSearch(); isMenuOpen = false"
                                class="absolute right-3 text-on-surface-variant hover:text-primary transition-colors"
                            >
                                <Icon icon="lucide:search" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <BaseButton
                            @click="
                                isLoginModalOpen = true;
                                isMenuOpen = false;
                            "
                            variant="outlined"
                            class="w-full justify-center py-2.5! sm:py-3!"
                            >Log In</BaseButton
                        >
                        <BaseButton
                            :href="route('register')"
                            variant="primary"
                            class="w-full justify-center py-2.5! sm:py-3!"
                            >Get Started</BaseButton
                        >
                    </div>
                </div>
            </div>
        </Transition>
    </header>

    <!-- Login Modal (only rendered for guest users) -->
    <LoginModal
        v-if="!user"
        :show="isLoginModalOpen"
        @close="isLoginModalOpen = false"
    />
</template>
