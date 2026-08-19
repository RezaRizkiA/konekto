<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import DashboardSidebar, {
  type DashboardNavGroup,
  type DashboardNavItem,
  type DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import DashboardTopbar, {
  type DashboardHeaderAction,
  type DashboardUserMenu,
} from "@/Components/Dashboard/DashboardTopbar.vue";
import HelpChatbotWidget from "@/Components/HelpChatbot/HelpChatbotWidget.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
import type { User } from "@/types";

interface Props {
  brandName: string;
  brandHref?: string;
  navItems?: DashboardNavItem[];
  navGroups?: DashboardNavGroup[];
  primaryAction?: DashboardPrimaryAction;
  user: User;
  headerTitle?: string;
  headerDescription?: string;
  userMenu?: DashboardUserMenu;
  headerActions?: DashboardHeaderAction[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
  logout: [];
}>();

const isSidebarOpen = ref<boolean>(false);
const isDesktopSidebarHidden = ref<boolean>(false);
const desktopSidebarStorageKey = "konekto.dashboard.desktopSidebarHidden";
const showPublicHelpChatbot = props.user.roles.includes("user")
  && !props.user.roles.some((role) => ["admin", "expert"].includes(role));

const closeSidebar = (): void => {
  isSidebarOpen.value = false;
};

const toggleSidebar = (): void => {
  if (typeof window !== "undefined" && window.matchMedia("(min-width: 1024px)").matches) {
    isDesktopSidebarHidden.value = !isDesktopSidebarHidden.value;
    return;
  }

  isSidebarOpen.value = true;
};

onMounted(() => {
  if (typeof window === "undefined") {
    return;
  }

  isDesktopSidebarHidden.value = window.localStorage.getItem(desktopSidebarStorageKey) === "true";
});

watch(isDesktopSidebarHidden, (isHidden) => {
  if (typeof window === "undefined") {
    return;
  }

  window.localStorage.setItem(desktopSidebarStorageKey, String(isHidden));
});
</script>

<template>
  <div class="min-h-dvh bg-surface text-on-surface">
    <InertiaFlashMessage />

    <!-- sidebar mobile animasi overlay -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isSidebarOpen"
        class="fixed inset-0 z-40 bg-black/35 lg:hidden"
        @click="closeSidebar"></div>
    </Transition>

    <!-- sidebar versi desktop -->
    <div
      :class="[
        'fixed inset-y-0 left-0 z-50 hidden border-r border-outline-variant transition-[width] duration-200 ease-out lg:block',
        isDesktopSidebarHidden ? 'w-20' : 'w-80',
      ]">
      <DashboardSidebar
        :brand-name="brandName"
        :brand-href="brandHref"
        :nav-items="navItems"
        :nav-groups="navGroups"
        :primary-action="primaryAction"
        :collapsed="isDesktopSidebarHidden"
        @close="closeSidebar"
        @logout="emit('logout')" />
    </div>

    <!-- sidebar versi mobile -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="-translate-x-full"
      enter-to-class="translate-x-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-x-0"
      leave-to-class="-translate-x-full">
      <div
        v-if="isSidebarOpen"
        class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] border-r border-outline-variant lg:hidden">
        <DashboardSidebar
          :brand-name="brandName"
          :brand-href="brandHref"
          :nav-items="navItems"
          :nav-groups="navGroups"
          :primary-action="primaryAction"
          :collapsed="false"
          @close="closeSidebar"
          @logout="emit('logout')" />
      </div>
    </Transition>

    <div
      :class="[
        'transition-[padding] duration-200 ease-out',
        isDesktopSidebarHidden ? 'lg:pl-20' : 'lg:pl-80',
      ]">
      <DashboardTopbar
        :user="user"
        :is-sidebar-hidden="isDesktopSidebarHidden"
        :header-title="headerTitle"
        :header-description="headerDescription"
        :user-menu="userMenu"
        :header-actions="headerActions"
        @toggle-sidebar="toggleSidebar" />

      <main class="min-h-[calc(100dvh-4rem)] bg-surface md:min-h-[calc(100dvh-5rem)]">
        <slot />
      </main>
    </div>
    <HelpChatbotWidget v-if="showPublicHelpChatbot" position="right" />
  </div>
</template>
