<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import LandingNavbar from "@/Components/Landing/LandingNavbar.vue";
import LandingHero from "@/Components/Landing/LandingHero.vue";
import LandingTrustBar from "@/Components/Landing/LandingTrustBar.vue";
import LandingFeatures from "@/Components/Landing/LandingFeatures.vue";
import LandingConsultants from "@/Components/Landing/LandingConsultants.vue";
import LandingEnterprise from "@/Components/Landing/LandingEnterprise.vue";
import LandingFooter from "@/Components/Landing/LandingFooter.vue";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <Head title="Konekto - Connect with World-Class Industry Experts" />

    <div
        class="min-h-screen flex flex-col bg-[#FDFCF8] text-text-primary font-sans selection:bg-primary selection:text-white"
    >
        <LandingNavbar :can-login="canLogin" :can-register="canRegister" />

        <main class="grow">
            <LandingHero />
            <LandingTrustBar />
            <LandingFeatures />
            <LandingConsultants />
            <LandingEnterprise />
        </main>

        <LandingFooter />
    </div>
</template>
