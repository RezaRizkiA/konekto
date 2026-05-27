<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import GuestNavbar from '@/Components/Layout/Guest/GuestNavbar.vue';
import GuestFooter from '@/Components/Layout/Guest/GuestFooter.vue';
import type { GuestLayoutPageProps } from '@/types';

const page = usePage<GuestLayoutPageProps>();

const canLogin = computed<boolean>(() => page.props.canLogin ?? false);
const canRegister = computed<boolean>(() => page.props.canRegister ?? false);
</script>

<template>
    <div
        class="relative min-h-screen flex flex-col bg-background text-on-background font-jakarta tracking-wide selection:bg-primary selection:text-on-primary transition-colors duration-300"
    >
        <GuestNavbar
            :can-login="canLogin"
            :can-register="canRegister"
            class="bg-transparent"
        />

        <main class="grow">
            <slot />
        </main>

        <GuestFooter />
    </div>
</template>