<script setup lang="ts">
import { computed, ref } from "vue";
import { Mail, Menu, PanelLeftClose, PanelLeftOpen } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import NotificationDropdown from "@/Components/Shared/NotificationDropdown.vue";
import type { User } from "@/types";

interface Props {
  user: User;
  isSidebarHidden?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  isSidebarHidden: false,
});
const { t } = useI18n();

const emit = defineEmits<{
  "toggle-sidebar": [];
}>();

const isNotificationOpen = ref<boolean>(false);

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
    <button
      type="button"
      class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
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

    <div class="flex items-center gap-3 md:gap-5">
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

      <div class="h-8 w-px bg-outline-variant"></div>

      <div class="h-11 w-11 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
        <img
          v-if="avatarUrl"
          :src="avatarUrl"
          :alt="user.name"
          class="h-full w-full object-cover" />
        <div
          v-else
          class="flex h-full w-full items-center justify-center bg-primary text-sm font-bold text-on-primary">
          {{ user.name.charAt(0).toUpperCase() }}
        </div>
      </div>
    </div>
  </header>
</template>
