<script setup lang="ts">
import { computed, ref } from "vue";
import type { Component } from "vue";
import { Link } from "@inertiajs/vue3";
import { Mail, Menu, PanelLeftClose, PanelLeftOpen, User as UserIcon, ShieldCheck, LogOut, ChevronDown } from "lucide-vue-next";
import { onClickOutside } from "@vueuse/core";
import { useI18n } from "vue-i18n";
import NotificationDropdown from "@/Components/Shared/NotificationDropdown.vue";
import type { User } from "@/types";

export interface DashboardUserMenu {
  name: string;
  email: string;
  avatar?: string | null;
  profileHref?: string;
  profileLabel?: string;
  securityHref?: string;
  securityLabel?: string;
  logoutLabel?: string;
  onLogout?: () => void;
}

export interface DashboardHeaderAction {
  key: string;
  label: string;
  href: string;
  icon: Component;
}

interface Props {
  user: User;
  isSidebarHidden?: boolean;
  headerTitle?: string;
  headerDescription?: string;
  userMenu?: DashboardUserMenu;
  headerActions?: DashboardHeaderAction[];
}

const props = withDefaults(defineProps<Props>(), {
  isSidebarHidden: false,
});
const { t } = useI18n();

const emit = defineEmits<{
  "toggle-sidebar": [];
}>();

const isNotificationOpen = ref<boolean>(false);
const isUserMenuOpen = ref<boolean>(false);
const userMenuRef = ref<HTMLElement | null>(null);

onClickOutside(userMenuRef, () => {
  isUserMenuOpen.value = false;
});

const avatarUrl = computed(() => {
  if (!props.user.avatar) return null;
  if (props.user.avatar.startsWith('http') || props.user.avatar.startsWith('/')) {
    return props.user.avatar;
  }
  return `/storage/${props.user.avatar}`;
});
</script>

<template>
  <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-outline-variant bg-surface-container-lowest px-4 md:h-20 md:px-8">
    <div class="flex min-w-0 items-center gap-3 md:gap-4">
      <button
        type="button"
        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
        :aria-label="t('dashboard.topbar.openNavigation')"
        @click="emit('toggle-sidebar')">
        <Menu class="h-5 w-5 lg:hidden" />
        <PanelLeftOpen
          v-if="props.isSidebarHidden"
          class="hidden h-5 w-5 lg:block" />
        <PanelLeftClose
          v-else
          class="hidden h-5 w-5 lg:block" />
      </button>

      <div v-if="headerTitle" class="min-w-0">
        <h1 class="truncate text-base font-semibold leading-6 text-on-surface md:text-lg">
          {{ headerTitle }}
        </h1>
        <p
          v-if="headerDescription"
          class="hidden truncate text-xs text-on-surface-variant md:block">
          {{ headerDescription }}
        </p>
      </div>
    </div>

    <div class="flex items-center gap-2 md:gap-4">
      <template v-if="headerActions?.length">
        <Link
          v-for="action in headerActions"
          :key="action.key"
          :href="action.href"
          :aria-label="action.label"
          class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">
          <component :is="action.icon" class="h-5 w-5" />
        </Link>
      </template>

      <NotificationDropdown
        :is-open="isNotificationOpen"
        @toggle="isNotificationOpen = !isNotificationOpen"
        @close="isNotificationOpen = false" />

      <button
        type="button"
        class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
        :aria-label="t('dashboard.topbar.messages')">
        <Mail class="h-5 w-5" />
      </button>

      <div class="hidden h-8 w-px bg-outline-variant md:block"></div>

      <div ref="userMenuRef" class="relative">
        <button
          type="button"
          class="relative flex h-11 w-11 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container transition-colors hover:border-primary/40"
          :aria-label="props.userMenu?.name ?? user.name"
          :aria-expanded="isUserMenuOpen"
          @click="isUserMenuOpen = !isUserMenuOpen">
          <img
            v-if="avatarUrl"
            :src="avatarUrl"
            :alt="user.name"
            class="h-full w-full object-cover" />
          <span
            v-else
            class="flex h-full w-full items-center justify-center bg-primary text-sm font-bold text-on-primary">
            {{ user.name.charAt(0).toUpperCase() }}
          </span>
          <ChevronDown
            v-if="userMenu"
            class="absolute right-0 top-0 h-3 w-3 rounded-bl-md bg-surface-container-lowest text-on-surface-variant" />
        </button>

        <Transition
          enter-active-class="transition duration-150 ease-out"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="transition duration-100 ease-in"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95">
          <div
            v-if="isUserMenuOpen && userMenu"
            class="absolute right-0 top-full z-50 mt-2 w-60 overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern">
            <div class="border-b border-outline-variant px-4 py-3">
              <p class="truncate text-sm font-semibold text-on-surface">
                {{ userMenu.name }}
              </p>
              <p class="truncate text-xs text-on-surface-variant">
                {{ userMenu.email }}
              </p>
            </div>

            <div class="p-1.5">
              <Link
                v-if="userMenu.profileHref"
                :href="userMenu.profileHref"
                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-on-surface transition-colors hover:bg-surface-container"
                @click="isUserMenuOpen = false">
                <UserIcon class="h-4 w-4 shrink-0 text-on-surface-variant" />
                {{ userMenu.profileLabel }}
              </Link>

              <Link
                v-if="userMenu.securityHref"
                :href="userMenu.securityHref"
                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-on-surface transition-colors hover:bg-surface-container"
                @click="isUserMenuOpen = false">
                <ShieldCheck class="h-4 w-4 shrink-0 text-on-surface-variant" />
                {{ userMenu.securityLabel }}
              </Link>

              <button
                v-if="userMenu.onLogout"
                type="button"
                class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm text-error transition-colors hover:bg-error-container"
                @click="userMenu.onLogout()">
                <LogOut class="h-4 w-4 shrink-0" />
                {{ userMenu.logoutLabel }}
              </button>
            </div>
          </div>
        </Transition>
      </div>
    </div>
  </header>
</template>
