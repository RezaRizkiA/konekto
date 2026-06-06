<script setup lang="ts">
import { Bell, Mail, Menu } from "lucide-vue-next";
import type { User } from "@/types";

interface Props {
  user: User;
}

defineProps<Props>();

const emit = defineEmits<{
  "toggle-sidebar": [];
}>();
</script>

<template>
  <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-outline-variant bg-surface-container-lowest px-4 md:h-20 md:px-8 lg:justify-end">
    <button
      type="button"
      class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary lg:hidden"
      aria-label="Buka navigasi dashboard"
      @click="emit('toggle-sidebar')">
      <Menu class="h-5 w-5" />
    </button>

    <div class="flex items-center gap-3 md:gap-5">
      <button
        type="button"
        class="relative flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
        aria-label="Notifikasi">
        <Bell class="h-5 w-5" />
        <span class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-error ring-2 ring-surface-container-lowest"></span>
      </button>

      <button
        type="button"
        class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
        aria-label="Pesan">
        <Mail class="h-5 w-5" />
      </button>

      <div class="h-8 w-px bg-outline-variant"></div>

      <div class="h-11 w-11 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
        <img
          v-if="user.avatar"
          :src="user.avatar"
          :alt="user.name"
          class="h-full w-full object-cover" />
        <div
          v-else
          class="flex h-full w-full items-center justify-center bg-primary text-sm font-black text-on-primary">
          {{ user.name.charAt(0).toUpperCase() }}
        </div>
      </div>
    </div>
  </header>
</template>
