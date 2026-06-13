<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { CircleHelp, LogOut } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import BrandLogo from "@/Components/Layout/Shared/BrandLogo.vue";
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
  brandHref?: string;
  navItems: DashboardNavItem[];
  primaryAction?: DashboardPrimaryAction;
  collapsed?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  collapsed: false,
});
const { t } = useI18n();

const emit = defineEmits<{
  close: [];
  logout: [];
}>();
</script>

<template>
  <aside
    :class="[
      'flex h-full flex-col bg-surface-container-lowest text-on-surface transition-[width] duration-200 ease-out',
      props.collapsed ? 'w-20' : 'w-80',
    ]">
    <div
      :class="[
        'flex h-16 shrink-0 flex-col justify-center border-b border-outline-variant md:h-20',
        props.collapsed ? 'items-center px-0' : 'px-5',
      ]">
      <BrandLogo
        :href="props.brandHref ?? route('user.dashboard')"
        compact
        :icon-only="props.collapsed"
        @click="emit('close')" />
      <p
        v-if="!props.collapsed"
        class="mt-0.5 pl-9 text-xs font-medium tracking-wide text-on-surface-variant sm:pl-10">
        {{ portalLabel }}
      </p>
    </div>

    <nav
      :class="[
        'flex-1 py-8',
        props.collapsed ? 'px-3' : 'px-5',
      ]">
      <ul class="space-y-3">
        <li v-for="item in navItems" :key="item.label">
          <Link
            :href="item.href"
            :class="[
              'flex items-center rounded-lg py-4 text-sm font-semibold tracking-wide transition-colors',
              props.collapsed ? 'justify-center px-0' : 'gap-4 px-5',
              item.active
                ? 'bg-tertiary-container text-primary'
                : 'text-on-surface hover:bg-surface-container hover:text-primary',
            ]"
            :title="props.collapsed ? item.label : undefined"
            @click="emit('close')">
            <component :is="item.icon" class="h-5 w-5 shrink-0" />
            <span v-if="!props.collapsed">{{ item.label }}</span>
          </Link>
        </li>
      </ul>
    </nav>

    <div
      :class="[
        'space-y-6 pb-8',
        props.collapsed ? 'px-3' : 'px-5',
      ]">
      <Link
        v-if="primaryAction"
        :href="primaryAction.href"
        :class="[
          'flex items-center justify-center rounded-lg bg-primary py-4 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary',
          props.collapsed ? 'px-0' : 'gap-3 px-5',
        ]"
        :title="props.collapsed ? primaryAction.label : undefined"
        @click="emit('close')">
        <component :is="primaryAction.icon" class="h-5 w-5" />
        <span v-if="!props.collapsed">{{ primaryAction.label }}</span>
      </Link>

      <div class="h-px bg-outline-variant"></div>

      <div class="space-y-3">
        <Link
          href="#help-center"
          :class="[
            'flex items-center rounded-lg py-3 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:text-primary',
            props.collapsed ? 'justify-center px-0' : 'gap-4 px-5',
          ]"
          :title="props.collapsed ? t('dashboard.sidebar.helpCenter') : undefined"
          @click="emit('close')">
          <CircleHelp class="h-5 w-5" />
          <span v-if="!props.collapsed">{{ t("dashboard.sidebar.helpCenter") }}</span>
        </Link>

        <button
          type="button"
          :class="[
            'flex w-full items-center rounded-lg py-3 text-left text-sm font-semibold text-on-surface transition-colors hover:bg-error-container hover:text-on-error-container',
            props.collapsed ? 'justify-center px-0' : 'gap-4 px-5',
          ]"
          :title="props.collapsed ? t('dashboard.sidebar.logout') : undefined"
          @click="emit('logout')">
          <LogOut class="h-5 w-5" />
          <span v-if="!props.collapsed">{{ t("dashboard.sidebar.logout") }}</span>
        </button>
      </div>
    </div>
  </aside>
</template>
