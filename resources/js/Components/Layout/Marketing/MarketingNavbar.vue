<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { Menu, X } from "lucide-vue-next";
import MarketingDesktopNavigation from "@/Components/Layout/Guest/GuestDesktopNavigation.vue";
import MarketingMobileNavigation from "@/Components/Layout/Guest/GuestMobileNavigation.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import BrandLogo from "@/Components/Layout/Shared/BrandLogo.vue";
import NavbarAuthActions from "@/Components/Layout/Shared/NavbarAuthActions.vue";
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
const shouldOpenLoginFromServer = computed<boolean>(() => (
  page.props.showLoginModal === true ||
  typeof page.props.errors.email === "string" ||
  typeof page.props.errors.password === "string"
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

const handleLogout = (): void => {
  router.post(route("logout"));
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
    class="app-container sticky top-0 z-50 h-16 transition-all duration-300">
    <div
      class="flex-between h-full px-4 md:px-6 bg-surface/70 backdrop-blur-sm border border-outline-variant rounded-full shadow-glow-primary">
      <div class="flex flex-1">
        <BrandLogo href="/" />
      </div>

      <MarketingDesktopNavigation />

      <div class="flex flex-1 items-center justify-end gap-4">
        <div class="hidden lg:flex items-center gap-3">
          <NavbarAuthActions
            :user="user"
            :can-login="canLogin"
            :can-register="canRegister"
            :is-profile-open="isProfileOpen"
            @login="openLoginModal"
            @logout="handleLogout"
            @toggle-profile="isProfileOpen = !isProfileOpen"
            @close-dropdowns="isProfileOpen = false" />
        </div>

        <button
          type="button"
          class="flex-center h-10 w-10 rounded-lg text-secondary transition-all lg:hidden!"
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
      @logout="handleLogout"
      @close="closeMobileMenu" />
  </header>

  <LoginModal
    :show="isLoginModalOpen"
    @close="closeLoginModal" />
</template>
