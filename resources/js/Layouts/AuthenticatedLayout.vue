<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppNavbar from '@/Components/Layout/App/AppNavbar.vue';
import AppFooter from '@/Components/Layout/App/AppFooter.vue';
import type { AuthenticatedLayoutPageProps, User } from '@/types';

const page = usePage<AuthenticatedLayoutPageProps>();

const searchQuery = ref<string>('');
const isNotificationOpen = ref<boolean>(false);
const isProfileOpen = ref<boolean>(false);

const user = computed<User | null>(() => page.props.auth.user);

const closeDropdowns = (): void => {
    isNotificationOpen.value = false;
    isProfileOpen.value = false;
};

const handleLogout = (): void => {
    router.post(route('logout'));
};

const handleDashboard = (): void => {
    router.visit(route('dashboard'));
};

const handleSearch = (): void => {
    const query = searchQuery.value.trim();

    router.visit(route('experts.index', query !== '' ? { search: query } : {}));
};
</script>

<template>
    <div
        class="min-h-screen font-sans bg-surface text-on-surface selection:bg-primary selection:text-on-primary flex flex-col relative"
    >
        <AppNavbar
            :user="user"
            :search-query="searchQuery"
            :is-notification-open="isNotificationOpen"
            :is-profile-open="isProfileOpen"
            @update:search-query="searchQuery = $event"
            @search="handleSearch"
            @logout="handleLogout"
            @dashboard="handleDashboard"
            @toggle-notification="isNotificationOpen = !isNotificationOpen"
            @toggle-profile="isProfileOpen = !isProfileOpen"
            @close-dropdowns="closeDropdowns"
        />

        <main class="grow">
            <header v-if="$slots.header">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <slot />
        </main>

        <AppFooter />
    </div>
</template>