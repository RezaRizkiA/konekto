<script setup lang="ts">
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppNavbar from '@/Components/Layout/App/AppNavbar.vue';
import AppFooter from '@/Components/Layout/App/AppFooter.vue';

// State for Navbar
const searchQuery = ref('');
const isNotificationOpen = ref(false);
const isProfileOpen = ref(false);

const page = usePage();

// Reactive user — automatically updates when Inertia props change (e.g. after login)
const user = computed(() => page.props.auth?.user || null);

// Handlers
const handleLogout = () => {
    router.post(route('logout'));
};

const handleDashboard = () => {
    router.visit(route('dashboard'));
};

const handleSearch = () => {
    router.visit(route('experts.index', { search: searchQuery.value }));
};
</script>

<template>
    <div class="min-h-screen font-sans bg-surface text-on-surface selection:bg-primary selection:text-on-primary flex flex-col relative">
        <!-- Navbar -->
        <AppNavbar
            :user="user"
            :search-query="searchQuery"
            @update:search-query="searchQuery = $event"
            @search="handleSearch"
            @logout="handleLogout"
            @dashboard="handleDashboard"
            @toggle-notification="isNotificationOpen = !isNotificationOpen"
            @toggle-profile="isProfileOpen = !isProfileOpen"
            :is-notification-open="isNotificationOpen"
            :is-profile-open="isProfileOpen"
            @close-dropdowns="isNotificationOpen = false; isProfileOpen = false"
        />

        <!-- Main Content -->
        <main class="grow">
            <!-- Page Heading (optional, if any page still uses the #header slot) -->
            <header class="" v-if="$slots.header">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <slot />
        </main>

        <!-- Footer -->
        <AppFooter />
    </div>
</template>
