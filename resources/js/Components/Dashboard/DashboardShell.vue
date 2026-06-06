<script setup lang="ts">
import { ref } from "vue";
import DashboardSidebar, {
  type DashboardNavItem,
  type DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import DashboardTopbar from "@/Components/Dashboard/DashboardTopbar.vue";
import type { User } from "@/types";

interface Props {
  brandName: string;
  portalLabel: string;
  navItems: DashboardNavItem[];
  primaryAction?: DashboardPrimaryAction;
  user: User;
}

defineProps<Props>();

const emit = defineEmits<{
  logout: [];
}>();

const isSidebarOpen = ref<boolean>(false);

const closeSidebar = (): void => {
  isSidebarOpen.value = false;
};
</script>

<template>
  <div class="min-h-dvh bg-surface text-on-surface">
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

    <div class="fixed inset-y-0 left-0 z-50 hidden w-80 border-r border-outline-variant lg:block">
      <DashboardSidebar
        :brand-name="brandName"
        :portal-label="portalLabel"
        :nav-items="navItems"
        :primary-action="primaryAction"
        @close="closeSidebar"
        @logout="emit('logout')" />
    </div>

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
          :portal-label="portalLabel"
          :nav-items="navItems"
          :primary-action="primaryAction"
          @close="closeSidebar"
          @logout="emit('logout')" />
      </div>
    </Transition>

    <div class="lg:pl-80">
      <DashboardTopbar
        :user="user"
        @toggle-sidebar="isSidebarOpen = true" />

      <main class="px-5 py-10 sm:px-8 md:py-16 lg:px-20">
        <div class="mx-auto max-w-7xl">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
