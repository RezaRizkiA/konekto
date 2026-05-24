<script setup lang="ts">
import GuestNavbar from "@/Components/Layout/Guest/GuestNavbar.vue";
import GuestFooter from "@/Components/Layout/Guest/GuestFooter.vue";
import { usePage } from "@inertiajs/vue3";

const page = usePage();
const canLogin = page.props.canLogin as boolean | undefined;
const canRegister = page.props.canRegister as boolean | undefined;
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


