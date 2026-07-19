<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import GuestNavbar from "@/Components/Layout/Guest/GuestNavbar.vue";
import Footer from "@/Components/Layout/Shared/Footer.vue";
import HelpChatbotWidget from "@/Components/HelpChatbot/HelpChatbotWidget.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
import { useSmoothScroll } from "@/Composables/useSmoothScroll";
import type { MarketingLayoutPageProps } from "@/types";

const page = usePage<MarketingLayoutPageProps>();

const canLogin = computed<boolean>(() => page.props.canLogin ?? false);
const canRegister = computed<boolean>(() => page.props.canRegister ?? false);

useSmoothScroll();
</script>

<template>
  <div
    class="relative min-h-screen flex flex-col bg-background text-on-background font-jakarta tracking-wide selection:bg-primary selection:text-on-primary transition-colors duration-300">
    <GuestNavbar
      :can-login="canLogin"
      :can-register="canRegister" />

    <InertiaFlashMessage />

    <main class="grow">
      <slot />
    </main>

    <Footer />
    <HelpChatbotWidget />
  </div>
</template>
