<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { onClickOutside } from "@vueuse/core";
import axios from "axios";
import { Bell } from "lucide-vue-next";
import type { PageProps } from "@/types";

interface Props {
  isOpen: boolean;
}

interface RealtimeNotification {
  id: number;
  type: string;
  title: string;
  message: string;
  actionUrl: string | null;
  actionText: string | null;
  data: Record<string, unknown> | null;
  icon: string | null;
  priority: string;
  isRead: boolean;
  createdAt: string | null;
  createdAtLabel: string | null;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  toggle: [];
  close: [];
}>();

const page = usePage<PageProps>();
const dropdownRef = ref<HTMLElement | null>(null);
const notifications = ref<RealtimeNotification[]>([]);
const unreadCount = ref<number>(0);
const isLoading = ref<boolean>(false);

const userId = computed<number | null>(() => page.props.auth.user?.id ?? null);
const hasUnread = computed<boolean>(() => unreadCount.value > 0);

onClickOutside(dropdownRef, () => {
  if (props.isOpen) {
    emit("close");
  }
});

const fetchNotifications = async (): Promise<void> => {
  if (!userId.value) {
    return;
  }

  isLoading.value = true;

  try {
    const response = await axios.get<{
      notifications: RealtimeNotification[];
      unreadCount: number;
    }>(route("notifications.index"));

    notifications.value = response.data.notifications;
    unreadCount.value = response.data.unreadCount;
  } finally {
    isLoading.value = false;
  }
};

const prependNotification = (notification: RealtimeNotification): void => {
  if (notifications.value.some((item) => item.id === notification.id)) {
    return;
  }

  notifications.value = [notification, ...notifications.value].slice(0, 20);

  if (!notification.isRead) {
    unreadCount.value += 1;
  }
};

const markAsRead = async (notification: RealtimeNotification): Promise<void> => {
  if (!notification.isRead) {
    await axios.patch(route("notifications.read", { notification: notification.id }));
    notification.isRead = true;
    unreadCount.value = Math.max(unreadCount.value - 1, 0);
  }

  if (notification.actionUrl) {
    router.visit(notification.actionUrl);
  }
};

const markAllRead = async (): Promise<void> => {
  await axios.patch(route("notifications.read-all"));
  notifications.value = notifications.value.map((notification) => ({
    ...notification,
    isRead: true,
  }));
  unreadCount.value = 0;
};

onMounted(() => {
  void fetchNotifications();

  if (!userId.value || !window.Echo) {
    return;
  }

  window.Echo
    .private(`user.${userId.value}`)
    .listen(".notification.created", (payload: { notification?: RealtimeNotification }) => {
      if (payload.notification) {
        prependNotification(payload.notification);
      }
    });
});

onUnmounted(() => {
  if (userId.value) {
    window.Echo?.leave(`user.${userId.value}`);
  }
});
</script>

<template>
  <div
    ref="dropdownRef"
    class="relative">
    <button
      type="button"
      class="relative flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
      @click="emit('toggle')">
      <Bell class="h-5 w-5" />
      <span
        v-if="hasUnread"
        class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full border-2 border-surface-container-lowest bg-primary"></span>
    </button>

    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="-translate-y-2 scale-95 opacity-0"
      enter-to-class="translate-y-0 scale-100 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 scale-100 opacity-100"
      leave-to-class="-translate-y-2 scale-95 opacity-0">
      <div
        v-if="isOpen"
        class="absolute right-0 z-50 mt-2 flex w-[min(calc(100vw-2rem),22rem)] flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-lg">
        <div class="flex items-center justify-between gap-3 border-b border-outline-variant bg-surface-container-low px-4 py-3">
          <span class="text-sm font-black text-on-surface">Notifications</span>
          <button
            type="button"
            class="shrink-0 rounded-md px-2 py-1 text-xs font-bold text-primary transition-colors hover:bg-primary/10 disabled:cursor-not-allowed disabled:text-on-surface-variant"
            :disabled="unreadCount === 0"
            @click="markAllRead">
            Mark all read
          </button>
        </div>

        <div class="max-h-80 overflow-y-auto">
          <p
            v-if="isLoading && notifications.length === 0"
            class="px-4 py-8 text-center text-sm font-semibold text-on-surface-variant">
            Loading notifications...
          </p>
          <p
            v-else-if="notifications.length === 0"
            class="px-4 py-8 text-center text-sm font-semibold text-on-surface-variant">
            No notifications yet.
          </p>
          <button
            v-for="notification in notifications"
            :key="notification.id"
            type="button"
            class="relative w-full border-b border-outline-variant px-4 py-3.5 text-left transition-colors last:border-b-0 hover:bg-surface-container"
            :class="!notification.isRead ? 'bg-primary/5' : 'bg-surface-container-lowest'"
            @click="markAsRead(notification)">
            <div
              v-if="!notification.isRead"
              class="absolute bottom-0 left-0 top-0 w-1 bg-primary"></div>
            <div class="mb-1 flex items-start justify-between gap-3">
              <h4 class="min-w-0 text-sm font-bold leading-snug text-on-surface">{{ notification.title }}</h4>
              <span class="shrink-0 text-[10px] font-semibold text-on-surface-variant">{{ notification.createdAtLabel }}</span>
            </div>
            <p class="line-clamp-2 text-xs font-medium leading-relaxed text-on-surface-variant">{{ notification.message }}</p>
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>
