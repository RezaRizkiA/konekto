<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onClickOutside } from '@vueuse/core';
import { computed, ref } from 'vue';
import { Settings, LogOut, LayoutDashboard, ChevronDown, CalendarCheck, ShieldCheck, Users } from 'lucide-vue-next';
import type { Component } from 'vue';
import type { User } from '@/types';

interface Props {
  user: User;
  isOpen: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  toggle: [];
  close: [];
  logout: [];
}>();

const dropdownRef = ref<HTMLElement | null>(null);

onClickOutside(dropdownRef, () => {
  if (props.isOpen) emit('close');
});

interface MenuItem {
  label: string;
  href: string;
  icon: Component;
}

const hasRole = (role: string): boolean => props.user.roles.includes(role);
const hasPermission = (permission: string): boolean => (
  hasRole('admin') || props.user.permissions.includes(permission)
);

const menuItems = computed<MenuItem[]>(() => {
  if (hasRole('admin')) {
    return [
      { label: 'Admin Dashboard', href: route('admin.dashboard'), icon: LayoutDashboard },
      { label: 'Expert Verification', href: route('admin.experts.index'), icon: ShieldCheck },
      { label: 'Users', href: route('admin.users.index'), icon: Users },
      { label: 'Settings', href: route('admin.settings.index'), icon: Settings },
    ];
  }

  if (hasRole('operations_admin')) {
    const items: MenuItem[] = [
      { label: 'Admin Dashboard', href: route('admin.dashboard'), icon: LayoutDashboard },
    ];

    if (hasPermission('experts.view')) {
      items.push({ label: 'Expert Verification', href: route('admin.experts.index'), icon: ShieldCheck });
    }

    return items;
  }

  if (hasRole('expert')) {
    return [
      { label: 'Expert Dashboard', href: route('expert.dashboard'), icon: LayoutDashboard },
      { label: 'Availability', href: route('expert.availability.index'), icon: CalendarCheck },
      { label: 'Profile Settings', href: route('expert.profile.edit'), icon: Settings },
    ];
  }

  if (hasRole('user')) {
    return [
      { label: 'Dashboard', href: route('user.dashboard'), icon: LayoutDashboard },
      { label: 'Profile Settings', href: route('user.profile.edit'), icon: Settings },
    ];
  }

  return [
    { label: 'Dashboard', href: route('user.dashboard'), icon: LayoutDashboard },
    { label: 'Profile Settings', href: route('user.profile.edit'), icon: Settings },
  ];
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
  <div class="relative" ref="dropdownRef">
    <button
      type="button"
      @click="emit('toggle')"
      class="flex items-center gap-2 rounded-full border border-transparent p-1.5 pr-3 text-on-surface transition-colors hover:bg-surface-container focus:border-outline-variant focus:outline-none">
      <div class="h-8 w-8 overflow-hidden rounded-full border border-outline-variant bg-surface-container">
        <img v-if="avatarUrl" :src="avatarUrl" :alt="user.name" class="h-full w-full object-cover" />
        <div v-else class="flex h-full w-full items-center justify-center bg-primary text-sm font-bold text-on-primary">
          {{ user.name.charAt(0).toUpperCase() }}
        </div>
      </div>
      <span class="hidden text-sm font-semibold text-on-surface sm:block">{{ user.name }}</span>
      <ChevronDown class="ml-1 h-4 w-4 text-on-surface-variant" />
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
        class="absolute right-0 z-50 mt-2 flex w-60 flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest py-2 shadow-modern-lg">
        <div class="mb-1 flex flex-col border-b border-outline-variant px-4 py-3">
          <span class="truncate text-sm font-black text-on-surface">{{ user.name }}</span>
          <span class="truncate text-xs font-medium text-on-surface-variant">{{ user.email }}</span>
        </div>

        <Link
          v-for="item in menuItems"
          :key="item.label"
          :href="item.href"
          @click="emit('close')"
          class="flex items-center gap-3 px-4 py-2.5 text-left text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:text-primary">
          <component :is="item.icon" class="h-4 w-4 text-on-surface-variant" />
          {{ item.label }}
        </Link>

        <div class="my-1 h-px bg-outline-variant"></div>

        <button
          type="button"
          @click="emit('logout'); emit('close')"
          class="flex items-center gap-3 px-4 py-2.5 text-left text-sm font-semibold text-error transition-colors hover:bg-error-container hover:text-on-error-container">
          <LogOut class="h-4 w-4" />
          Logout
        </button>
      </div>
    </Transition>
  </div>
</template>
