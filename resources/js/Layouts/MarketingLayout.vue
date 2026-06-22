<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import MarketingNavbar from "@/Components/Layout/Marketing/MarketingNavbar.vue";
import GuestFooter from "@/Components/Layout/Guest/GuestFooter.vue";
import HelpChatbotWidget from "@/Components/HelpChatbot/HelpChatbotWidget.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
import type { MarketingLayoutPageProps } from "@/types";

const page = usePage<MarketingLayoutPageProps>();

const canLogin = computed<boolean>(() => page.props.canLogin ?? false);
const canRegister = computed<boolean>(() => page.props.canRegister ?? false);
</script>

<template>
  <div
    class="relative min-h-screen flex flex-col bg-background text-on-background font-jakarta tracking-wide selection:bg-primary selection:text-on-primary transition-colors duration-300">
    <MarketingNavbar
      :can-login="canLogin"
      :can-register="canRegister"
      class="bg-transparent" />

    <InertiaFlashMessage />

    <main class="grow">
      <slot />
    </main>

    <GuestFooter />
    <HelpChatbotWidget />
  </div>
</template>
