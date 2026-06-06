<script setup lang="ts">
import BaseButton from "@/Components/UI/BaseButton.vue";
import NotificationDropdown from "@/Components/Shared/NotificationDropdown.vue";
import ProfileDropdown from "@/Components/Shared/ProfileDropdown.vue";
import type { User } from "@/types";

interface Props {
  user: User | null;
  canLogin?: boolean;
  canRegister?: boolean;
  isNotificationOpen?: boolean;
  isProfileOpen?: boolean;
  showNotifications?: boolean;
}

withDefaults(defineProps<Props>(), {
  canLogin: true,
  canRegister: true,
  isNotificationOpen: false,
  isProfileOpen: false,
  showNotifications: false,
});

const emit = defineEmits<{
  login: [];
  logout: [];
  "toggle-notification": [];
  "toggle-profile": [];
  "close-dropdowns": [];
}>();

const getCurrentRedirectPath = (): string => {
  if (typeof window === "undefined") {
    return "/experts";
  }

  return window.location.pathname + window.location.search;
};
</script>

<template>
  <template v-if="user">
    <NotificationDropdown
      v-if="showNotifications"
      :is-open="isNotificationOpen"
      @toggle="emit('toggle-notification')"
      @close="emit('close-dropdowns')" />

    <ProfileDropdown
      :user="user"
      :is-open="isProfileOpen"
      @toggle="emit('toggle-profile')"
      @close="emit('close-dropdowns')"
      @logout="emit('logout')" />
  </template>

  <template v-else>
    <BaseButton
      v-if="canLogin"
      variant="outlined"
      class="px-3! py-1.5! lg:px-5! lg:py-2! xl:px-6! xl:py-2.5! text-xs lg:text-sm whitespace-nowrap"
      @click="emit('login')">
      Log In
    </BaseButton>

    <BaseButton
      v-if="canRegister"
      :href="route('register', { redirect_to: getCurrentRedirectPath() })"
      variant="primary"
      class="px-3! py-1.5! lg:px-5! lg:py-2! xl:px-6! xl:py-2.5! text-xs lg:text-sm whitespace-nowrap">
      Sign Up
    </BaseButton>
  </template>
</template>
