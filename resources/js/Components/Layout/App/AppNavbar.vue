<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { Icon } from "@iconify/vue";
import BaseButton from "@/Components/UI/BaseButton.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import BrandLogo from "@/Components/Layout/Shared/BrandLogo.vue";
import ThemeToggle from "@/Components/Layout/Shared/ThemeToggle.vue";
import NavbarAuthActions from "@/Components/Layout/Shared/NavbarAuthActions.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type { AppLayoutPageProps, User } from "@/types";

const page = usePage<AppLayoutPageProps>();

const isNotificationOpen = ref<boolean>(false);
const isProfileOpen = ref<boolean>(false);
const isLoginModalOpen = ref<boolean>(false);
const isMenuOpen = ref<boolean>(false);

const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();

const closeDropdowns = (): void => {
  isNotificationOpen.value = false;
  isProfileOpen.value = false;
};

const getCurrentRedirectPath = (): string => {
    if (typeof window === "undefined") {
        return "/experts";
    }

    return window.location.pathname + window.location.search;
};

</script>

<template>
  <header
    class="app-container sticky top-4 z-50 h-14 sm:h-16 transition-all duration-300">
    <div
      class="flex-between h-full px-3 sm:px-4 md:px-6 bg-surface/70 dark:bg-surface-container/80 backdrop-blur-sm border border-outline-variant rounded-full shadow-glow-primary">
      <!-- Logo -->
      <div class="flex flex-1 justify-start">
        <BrandLogo href="/experts" compact />
      </div>

      <!-- Right Actions -->
      <div class="flex flex-1 items-center justify-end gap-2 sm:gap-3 lg:gap-4">
        <!-- Theme Toggle -->
        <ThemeToggle />

        <!-- Authenticated: Notification + Profile -->
        <div class="hidden lg:flex items-center gap-2 lg:gap-3">
          <NavbarAuthActions
            :user="user"
            :is-notification-open="isNotificationOpen"
            :is-profile-open="isProfileOpen"
            show-notifications
            @login="isLoginModalOpen = true"
            @logout="logout"
            @toggle-notification="isNotificationOpen = !isNotificationOpen"
            @toggle-profile="isProfileOpen = !isProfileOpen"
            @close-dropdowns="closeDropdowns" />
        </div>

        <button
          class="lg:hidden flex h-8 w-8 sm:h-10 sm:w-10 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container transition-all"
          @click="isMenuOpen = !isMenuOpen">
          <Icon
            icon="material-symbols:close-rounded"
            v-if="isMenuOpen"
            class="h-6 w-6 sm:h-7 sm:w-7" />
          <Icon
            icon="material-symbols:menu-rounded"
            v-else
            class="h-6 w-6 sm:h-7 sm:w-7" />
        </button>
      </div>
    </div>

    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 -translate-y-4"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 -translate-y-4">
      <div
        v-if="isMenuOpen"
        class="absolute top-[calc(100%+0.5rem)] left-0 w-full lg:hidden overflow-hidden z-60">
        <div
          class="p-4 sm:p-6 max-h-[80vh] overflow-y-auto bg-surface/90 dark:bg-surface-container/90 backdrop-blur-md border border-outline-variant shadow-glow-primary rounded-2xl sm:rounded-3xl">
          <div class="flex flex-col gap-3">
            <Link
              :href="route('experts.index')"
              class="rounded-lg px-3 py-2 text-sm font-semibold text-on-surface hover:bg-surface-container">
              Browse Experts
            </Link>

            <BaseButton
              v-if="!user"
              @click="
                isLoginModalOpen = true;
                isMenuOpen = false;
              "
              variant="outlined"
              class="w-full justify-center py-2.5! sm:py-3!"
              >Log In</BaseButton
            >
            <BaseButton
              v-if="!user"
              :href="
                route('register', { redirect_to: getCurrentRedirectPath() })
              "
              variant="primary"
              class="w-full justify-center py-2.5! sm:py-3!">
              Get Started
            </BaseButton>
            <BaseButton
              v-if="user"
              :href="route('dashboard')"
              variant="outlined"
              class="w-full justify-center py-2.5! sm:py-3!">
              Dashboard
            </BaseButton>
            <BaseButton
              v-if="user"
              :href="route('profile.edit')"
              variant="outlined"
              class="w-full justify-center py-2.5! sm:py-3!">
              Profile
            </BaseButton>
            <BaseButton
              v-if="user"
              variant="primary"
              class="w-full justify-center py-2.5! sm:py-3!"
              @click="logout">
              Logout
            </BaseButton>
          </div>
        </div>
      </div>
    </Transition>
  </header>

  <!-- Login Modal (only rendered for guest users) -->
  <LoginModal
    v-if="!user"
    :show="isLoginModalOpen"
    @close="isLoginModalOpen = false" />
</template>
