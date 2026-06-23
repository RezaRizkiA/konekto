<script setup lang="ts">
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import AppNavbar from "@/Components/Layout/App/AppNavbar.vue";
import AppFooter from "@/Components/Layout/App/AppFooter.vue";
import HelpChatbotWidget from "@/Components/HelpChatbot/HelpChatbotWidget.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type { AppLayoutPageProps, User } from "@/types";

const page = usePage<AppLayoutPageProps>();

const isNotificationOpen = ref<boolean>(false);
const isProfileOpen = ref<boolean>(false);

const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();

const closeDropdowns = (): void => {
  isNotificationOpen.value = false;
  isProfileOpen.value = false;
};

</script>

<template>
  <div
    class="min-h-screen font-jakarta bg-surface text-on-surface selection:bg-primary selection:text-on-primary flex flex-col relative">
    <AppNavbar
      :user="user"
      :is-notification-open="isNotificationOpen"
      :is-profile-open="isProfileOpen"
      @logout="logout"
      @toggle-notification="isNotificationOpen = !isNotificationOpen"
      @toggle-profile="isProfileOpen = !isProfileOpen"
      @close-dropdowns="closeDropdowns" />

    <InertiaFlashMessage />

    <main class="grow">
      <header v-if="$slots.header">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
          <slot name="header" />
        </div>
      </header>

      <slot />
    </main>

    <AppFooter />
    <HelpChatbotWidget />
  </div>
</template>
