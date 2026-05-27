<script setup lang="ts">
import { onClickOutside } from '@vueuse/core';
import { ref } from 'vue';
import { Settings, LogOut, LayoutDashboard, ChevronDown } from 'lucide-vue-next';

interface Props {
  user: {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
  };
  isOpen: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  toggle: [];
  close: [];
  logout: [];
  dashboard: [];
}>();

const dropdownRef = ref<HTMLElement | null>(null);

onClickOutside(dropdownRef, () => {
  if (props.isOpen) emit('close');
});
</script>

<template>
  <div class="relative" ref="dropdownRef">
    <button
      @click="emit('toggle')"
      class="flex items-center gap-2 p-1.5 pr-3 rounded-full hover:bg-bg-secondary transition-colors border border-transparent focus:border-border-bg"
    >
      <div class="h-8 w-8 rounded-full overflow-hidden border border-border-bg bg-bg-tertiary">
        <img v-if="user.avatar" :src="user.avatar" :alt="user.name" class="h-full w-full object-cover" />
        <div v-else class="h-full w-full bg-brand-blue flex items-center justify-center text-sm font-semibold text-white">
          {{ user.name.charAt(0).toUpperCase() }}
        </div>
      </div>
      <span class="text-sm font-medium text-text-primary hidden sm:block">{{ user.name }}</span>
      <ChevronDown class="w-4 h-4 text-text-secondary ml-1" />
    </button>

    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 scale-95 -translate-y-2"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 -translate-y-2"
    >
      <div
        v-if="isOpen"
        class="absolute right-0 mt-2 w-56 bg-bg-primary border border-border-bg shadow-modern-lg rounded-xl z-50 flex flex-col py-2"
      >
        <div class="px-4 py-2 border-b border-border-bg mb-1 flex flex-col">
          <span class="text-sm font-semibold text-text-primary">{{ user.name }}</span>
          <span class="text-xs text-text-secondary truncate">{{ user.email }}</span>
        </div>
        
        <button
          @click="emit('dashboard'); emit('close')"
          class="px-4 py-2 text-left text-sm font-medium text-text-primary hover:bg-bg-secondary flex items-center gap-3 transition-colors"
        >
          <LayoutDashboard class="w-4 h-4 text-text-secondary" />
          Dashboard
        </button>
        <button
          @click="emit('close')"
          class="px-4 py-2 text-left text-sm font-medium text-text-primary hover:bg-bg-secondary flex items-center gap-3 transition-colors"
        >
          <Settings class="w-4 h-4 text-text-secondary" />
          Settings
        </button>
        
        <div class="h-px bg-border-bg my-1"></div>
        
        <button
          @click="emit('logout'); emit('close')"
          class="px-4 py-2 text-left text-sm font-medium text-red-500 hover:bg-bg-secondary hover:text-red-600 flex items-center gap-3 transition-colors"
        >
          <LogOut class="w-4 h-4" />
          Logout
        </button>
      </div>
    </Transition>
  </div>
</template>