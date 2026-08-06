<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import { Menu, X } from "lucide-vue-next";
import MarketingDesktopNavigation from "@/Components/Layout/Guest/GuestDesktopNavigation.vue";
import MarketingMobileNavigation from "@/Components/Layout/Guest/GuestMobileNavigation.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import BrandLogo from "@/Components/Layout/Shared/BrandLogo.vue";
import NavbarAuthActions from "@/Components/Layout/Shared/NavbarAuthActions.vue";
import ThemeToggle from "@/Components/Layout/Shared/ThemeToggle.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type { MarketingLayoutPageProps, User } from "@/types";

interface Props {
  canLogin: boolean;
  canRegister: boolean;
}

defineProps<Props>();

const page = usePage<MarketingLayoutPageProps>();
const isMenuOpen = ref<boolean>(false);
const manualLoginOpen = ref<boolean>(false);
const loginModalDismissed = ref<boolean>(false);
const isProfileOpen = ref<boolean>(false);

const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const shouldOpenLoginFromServer = computed<boolean>(() => (
  page.props.showLoginModal === true ||
  typeof page.props.errors.email === "string" ||
  typeof page.props.errors.password === "string" ||
  typeof page.props.errors.throttle === "string"
));
const isLoginModalOpen = computed<boolean>(() => (
  manualLoginOpen.value ||
  (shouldOpenLoginFromServer.value && !loginModalDismissed.value)
));

const openLoginModal = (): void => {
  manualLoginOpen.value = true;
  loginModalDismissed.value = false;
};

const closeLoginModal = (): void => {
  manualLoginOpen.value = false;
  loginModalDismissed.value = true;
};

const closeMobileMenu = (): void => {
  isMenuOpen.value = false;
};

const toggleMobileMenu = (): void => {
  isMenuOpen.value = !isMenuOpen.value;
};

onMounted(() => {
  const urlParams = new URLSearchParams(window.location.search);

  if (urlParams.get("login") === "true") {
    openLoginModal();
    window.history.replaceState({}, "", window.location.pathname);
  }
});

watch(
  shouldOpenLoginFromServer,
  (shouldOpen) => {
    if (shouldOpen) {
      loginModalDismissed.value = false;
    }
  },
  { immediate: true },
);

watch(
  () => page.props.auth.user,
  (nextUser) => {
    if (nextUser) {
      manualLoginOpen.value = false;
      loginModalDismissed.value = false;
    }
  }
);
</script>

<template>
  <header
    v-bind="$attrs"
    class="sticky top-0 z-50 h-16 border-b border-hairline bg-canvas font-sans text-ink">
    <div
      class="app-container flex h-full items-center justify-between">
      <div class="flex flex-1">
        <BrandLogo href="/" />
      </div>

      <MarketingDesktopNavigation />

      <div class="flex flex-1 items-center justify-end gap-4">
        <ThemeToggle />

        <div class="hidden lg:flex items-center gap-3">
          <NavbarAuthActions
            :user="user"
            :can-login="canLogin"
            :can-register="canRegister"
            :is-profile-open="isProfileOpen"
            @login="openLoginModal"
            @logout="logout"
            @toggle-profile="isProfileOpen = !isProfileOpen"
            @close-dropdowns="isProfileOpen = false" />
        </div>

        <button
          type="button"
          class="flex-center h-10 w-10 rounded-full text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 lg:hidden!"
          :aria-expanded="isMenuOpen"
          aria-label="Toggle navigation menu"
          @click="toggleMobileMenu">
          <X v-if="isMenuOpen" class="h-6 w-6" />
          <Menu v-else class="h-6 w-6" />
        </button>
      </div>
    </div>

    <MarketingMobileNavigation
      :show="isMenuOpen"
      :user="user"
      :can-login="canLogin"
      :can-register="canRegister"
      @login="openLoginModal"
      @logout="logout"
      @close="closeMobileMenu" />
  </header>

  <LoginModal
    :show="isLoginModalOpen"
    @close="closeLoginModal" />
</template>
