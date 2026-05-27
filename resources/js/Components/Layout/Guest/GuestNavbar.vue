<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Menu, Podcast, X } from 'lucide-vue-next';
import GuestDesktopNavigation from '@/Components/Layout/Guest/GuestDesktopNavigation.vue';
import GuestMobileNavigation from '@/Components/Layout/Guest/GuestMobileNavigation.vue';
import LoginModal from '@/Components/Auth/LoginModal.vue';
import BaseButton from '@/Components/UI/BaseButton.vue';
import type { GuestNavigation } from '@/types';

interface Props {
    canLogin: boolean;
    canRegister: boolean;
}

defineProps<Props>();

const isMenuOpen = ref<boolean>(false);
const isLoginModalOpen = ref<boolean>(false);

const navigation: GuestNavigation = {
    solutions: [
        {
            name: 'For Individuals',
            sub: 'Personal scheduling',
            icon: 'solar:user-bold-duotone',
            href: '#',
        },
        {
            name: 'For Teams',
            sub: 'Collaborative scheduling',
            icon: 'solar:users-group-two-rounded-bold-duotone',
            href: '#',
        },
        {
            name: 'For Organizations',
            sub: 'Larger teams control',
            icon: 'solar:structure-bold-duotone',
            href: '#',
        },
        {
            name: 'For Enterprises',
            sub: 'Enterprise solutions',
            icon: 'solar:city-bold-duotone',
            href: '#',
        },
    ],
    partners: [
        {
            name: 'Become an Expert',
            sub: 'Join our network',
            icon: 'mdi:handshake',
            href: '/partner',
        },
    ],
    resources: [
        {
            name: 'Blog',
            sub: 'Insights and updates',
            icon: 'solar:document-text-bold-duotone',
            href: '/blog',
        },
        {
            name: 'Privacy',
            sub: 'Your data matters',
            icon: 'solar:shield-user-bold-duotone',
            href: '/privacy',
        },
        {
            name: 'Terms',
            sub: 'Rules of the platform',
            icon: 'solar:letter-bold-duotone',
            href: '/terms',
        },
    ],
};

const openLoginModal = (): void => {
    isLoginModalOpen.value = true;
};

const closeMobileMenu = (): void => {
    isMenuOpen.value = false;
};

const toggleMobileMenu = (): void => {
    isMenuOpen.value = !isMenuOpen.value;
};

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);

    if (urlParams.get('login') === 'true') {
        isLoginModalOpen.value = true;
        window.history.replaceState({}, '', '/');
    }
});
</script>

<template>
    <header
        v-bind="$attrs"
        class="app-container sticky top-0 z-50 h-16 transition-all duration-300"
    >
        <div
            class="flex-between h-full px-4 md:px-6 bg-surface/70 backdrop-blur-sm border border-outline-variant rounded-full shadow-glow-primary"
        >
            <div class="flex flex-1">
                <Link href="/" class="flex-center gap-2 group">
                    <div class="flex-center h-8 w-8 rounded-lg bg-primary text-on-primary">
                        <Podcast class="h-4 w-4" />
                    </div>

                    <h1 class="text-2xl uppercase font-bold tracking-tight text-primary">
                        Konekto
                    </h1>
                </Link>
            </div>

            <GuestDesktopNavigation :navigation="navigation" />

            <div class="flex flex-1 items-center justify-end gap-4">
                <div class="hidden lg:flex items-center gap-3">
                    <BaseButton
                        v-if="canLogin"
                        variant="outlined"
                        class="px-5! py-2.5!"
                        @click="openLoginModal"
                    >
                        Log In
                    </BaseButton>

                    <BaseButton
                        v-if="canRegister"
                        :href="route('register')"
                        variant="primary"
                        class="py-2.5! px-5!"
                    >
                        Sign Up
                    </BaseButton>
                </div>

                <button
                    type="button"
                    class="flex-center h-10 w-10 rounded-lg text-secondary transition-all lg:hidden!"
                    @click="toggleMobileMenu"
                >
                    <X v-if="isMenuOpen" class="h-6 w-6" />
                    <Menu v-else class="h-6 w-6" />
                </button>
            </div>
        </div>

        <GuestMobileNavigation
            :show="isMenuOpen"
            :navigation="navigation"
            :can-login="canLogin"
            :can-register="canRegister"
            @login="openLoginModal"
            @close="closeMobileMenu"
        />
    </header>

    <LoginModal
        :show="isLoginModalOpen"
        @close="isLoginModalOpen = false"
    />
</template>