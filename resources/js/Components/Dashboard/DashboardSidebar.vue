<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { CircleHelp, LogOut } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import type { Component } from "vue";

export interface DashboardNavItem {
  label: string;
  href: string;
  icon: Component;
  active?: boolean;
}

export interface DashboardPrimaryAction {
  label: string;
  href: string;
  icon: Component;
}

interface Props {
  brandName: string;
  portalLabel: string;
  navItems: DashboardNavItem[];
  primaryAction?: DashboardPrimaryAction;
}

defineProps<Props>();
const { t } = useI18n();

const emit = defineEmits<{
  close: [];
  logout: [];
}>();
</script>

<template>
  <aside class="flex h-full flex-col bg-surface-container-low px-5 py-8 text-on-surface">
    <div class="px-3">
      <Link :href="route('user.dashboard')" class="block" @click="emit('close')">
        <p class="text-2xl font-bold tracking-normal text-primary">{{ brandName }}</p>
        <p class="mt-1 text-sm font-bold tracking-wide text-on-surface-variant">{{ portalLabel }}</p>
      </Link>
    </div>

    <nav class="mt-12 flex-1">
      <ul class="space-y-3">
        <li v-for="item in navItems" :key="item.label">
          <Link
            :href="item.href"
            :class="[
              'flex items-center gap-4 rounded-lg px-5 py-4 text-sm font-semibold tracking-wide transition-colors',
              item.active
                ? 'bg-tertiary-container text-primary'
                : 'text-on-surface hover:bg-surface-container hover:text-primary',
            ]"
            @click="emit('close')">
            <component :is="item.icon" class="h-5 w-5 shrink-0" />
            <span>{{ item.label }}</span>
          </Link>
        </li>
      </ul>
    </nav>

    <div class="space-y-6">
      <Link
        v-if="primaryAction"
        :href="primaryAction.href"
        class="flex items-center justify-center gap-3 rounded-lg bg-primary px-5 py-4 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
        @click="emit('close')">
        <component :is="primaryAction.icon" class="h-5 w-5" />
        <span>{{ primaryAction.label }}</span>
      </Link>

      <div class="h-px bg-outline-variant"></div>

      <div class="space-y-3">
        <Link
          href="#help-center"
          class="flex items-center gap-4 rounded-lg px-5 py-3 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:text-primary"
          @click="emit('close')">
          <CircleHelp class="h-5 w-5" />
          <span>{{ t("dashboard.sidebar.helpCenter") }}</span>
        </Link>

        <button
          type="button"
          class="flex w-full items-center gap-4 rounded-lg px-5 py-3 text-left text-sm font-semibold text-on-surface transition-colors hover:bg-error-container hover:text-on-error-container"
          @click="emit('logout')">
          <LogOut class="h-5 w-5" />
          <span>{{ t("dashboard.sidebar.logout") }}</span>
        </button>
      </div>
    </div>
  </aside>
</template>
