<script setup lang="ts">
import { ref } from 'vue';
import { onClickOutside } from '@vueuse/core';
import { Bell } from 'lucide-vue-next';

interface Props {
  isOpen: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  toggle: [];
  close: [];
}>();

const dropdownRef = ref<HTMLElement | null>(null);

onClickOutside(dropdownRef, () => {
  if (props.isOpen) emit('close');
});

const MOCK_NOTIFICATIONS = [
  { id: 1, title: 'Session Confirmed', message: 'Your session with David Lin is confirmed for tomorrow at 10:00 AM.', time: '2 hours ago', unread: true },
  { id: 2, title: 'New Message', message: 'Sarah Jenkins sent you a new message regarding your upcoming consultation.', time: '5 hours ago', unread: true },
  { id: 3, title: 'Payment Successful', message: 'Receipt for your recent session has been generated.', time: '1 day ago', unread: false },
];
</script>

<template>
  <div class="relative" ref="dropdownRef">
    <button
      @click="emit('toggle')"
      class="relative flex items-center justify-center w-10 h-10 rounded-full hover:bg-bg-secondary transition-colors text-text-secondary hover:text-text-primary"
    >
      <Bell class="w-5 h-5" />
      <span v-if="MOCK_NOTIFICATIONS.some(n => n.unread)" class="absolute top-2 right-2 w-2 h-2 bg-brand-orange border-2 border-bg-primary rounded-full"></span>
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
        class="absolute right-0 mt-2 w-80 bg-bg-primary border border-border-bg shadow-modern-lg rounded-xl z-50 flex flex-col overflow-hidden"
      >
        <div class="px-4 py-3 border-b border-border-bg flex justify-between items-center bg-bg-secondary/50">
          <span class="font-semibold text-sm text-text-primary">Notifications</span>
          <button class="text-xs font-medium text-brand-blue hover:text-primary-dark transition-colors">Mark all read</button>
        </div>
        <div class="max-h-80 overflow-y-auto">
          <div
            v-for="notification in MOCK_NOTIFICATIONS"
            :key="notification.id"
            class="p-4 border-b border-border-bg hover:bg-bg-secondary transition-colors cursor-pointer relative"
          >
            <div v-if="notification.unread" class="absolute left-0 top-0 bottom-0 w-1 bg-brand-blue"></div>
            <div class="flex justify-between items-start mb-1">
              <h4 class="text-sm font-semibold text-text-primary">{{ notification.title }}</h4>
              <span class="text-[10px] font-medium text-text-tertiary">{{ notification.time }}</span>
            </div>
            <p class="text-xs text-text-secondary line-clamp-2 leading-relaxed">{{ notification.message }}</p>
          </div>
        </div>
        <button class="px-4 py-3 text-center text-sm font-medium text-text-primary hover:bg-bg-secondary transition-colors">
          View All
        </button>
      </div>
    </Transition>
  </div>
</template>