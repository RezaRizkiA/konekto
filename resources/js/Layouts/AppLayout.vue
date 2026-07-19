<script setup lang="ts">
import AppNavbar from "@/Components/Layout/App/AppNavbar.vue";
import Footer from "@/Components/Layout/Shared/Footer.vue";
import HelpChatbotWidget from "@/Components/HelpChatbot/HelpChatbotWidget.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
</script>

<template>
  <div
    class="min-h-screen font-jakarta bg-surface text-on-surface selection:bg-primary selection:text-on-primary flex flex-col relative">
    <AppNavbar />

    <InertiaFlashMessage />

    <main class="grow">
      <header v-if="$slots.header">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
          <slot name="header" />
        </div>
      </header>

      <slot />
    </main>

    <Footer />
    <HelpChatbotWidget />
  </div>
</template>
