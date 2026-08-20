<script setup lang="ts">
import { computed, nextTick, ref, onMounted, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { CircleHelp, LogOut, ChevronDown } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import BrandLogo from "@/Components/Layout/Shared/BrandLogo.vue";
import type { Component } from "vue";
import type { PageProps } from "@/types";

export interface DashboardNavItem {
  label?: string;
  labelKey?: string;
  href: string;
  icon: Component;
  active?: boolean;
  permission?: string;
}

export interface DashboardNavGroup {
  label?: string;
  labelKey?: string;
  items: DashboardNavItem[];
  collapsible?: boolean;
}

export interface DashboardPrimaryAction {
  label: string;
  href: string;
  icon: Component;
}

interface Props {
  brandName: string;
  brandHref?: string;
  navItems?: DashboardNavItem[];
  navGroups?: DashboardNavGroup[];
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

const page = usePage<PageProps>();

const userPermissions = computed<string[]>(() => page.props.auth?.user?.permissions ?? []);
const userRoles = computed<string[]>(() => page.props.auth?.user?.roles ?? []);
const isSuperAdmin = computed(() => userRoles.value.includes("admin"));

const normalizedGroups = computed<DashboardNavGroup[]>(() => {
  if (props.navGroups && props.navGroups.length > 0) {
    return props.navGroups;
  }
  if (props.navItems && props.navItems.length > 0) {
    return [
      {
        items: props.navItems,
      },
    ];
  }
  return [];
});

const filteredGroups = computed(() => {
  return normalizedGroups.value
    .map((group) => {
      const allowedItems = group.items.filter((item) => {
        if (!item.permission) return true;
        if (isSuperAdmin.value) return true;
        return userPermissions.value.includes(item.permission);
      });
      return {
        ...group,
        items: allowedItems,
      };
    })
    .filter((group) => group.items.length > 0);
});

const collapsedGroups = ref<Record<string, boolean>>({});

const getGroupKey = (group: DashboardNavGroup, index: number): string => {
  return group.labelKey || `group-${index}`;
};

const toggleGroup = (group: DashboardNavGroup, index: number): void => {
  if (!group.collapsible || props.collapsed) return;
  const key = getGroupKey(group, index);
  collapsedGroups.value[key] = !collapsedGroups.value[key];
};

const isGroupCollapsed = (group: DashboardNavGroup, index: number): boolean => {
  if (props.collapsed) return false;
  const hasActiveItem = group.items.some((item) => item.active);
  if (hasActiveItem) return false;

  const key = getGroupKey(group, index);
  return !!collapsedGroups.value[key];
};

const navRef = ref<HTMLElement | null>(null);
const sidebarStorageKey = "konekto.dashboard.collapsedGroups";
const scrollStorageKey = "konekto.dashboard.sidebarScrollTop";

const saveSidebarScroll = (): void => {
  if (navRef.value && typeof window !== "undefined") {
    sessionStorage.setItem(scrollStorageKey, String(navRef.value.scrollTop));
  }
};

const handleScroll = (): void => {
  saveSidebarScroll();
};

const restoreScroll = (): void => {
  nextTick(() => {
    if (!navRef.value || typeof window === "undefined") return;
    const savedScroll = sessionStorage.getItem(scrollStorageKey);
    if (savedScroll !== null) {
      navRef.value.scrollTop = parseInt(savedScroll, 10);
    }
    const activeEl = navRef.value.querySelector(".bg-tertiary-container") as HTMLElement | null;
    if (activeEl) {
      activeEl.scrollIntoView({ block: "nearest" });
    }
  });
};

const handleItemClick = (e: MouseEvent, item: DashboardNavItem): void => {
  saveSidebarScroll();
  if (item.active) {
    e.preventDefault();
  }
  emit("close");
};

const handleHelpCenterClick = (e: MouseEvent): void => {
  e.preventDefault();
  emit("close");
};

onMounted(() => {
  if (typeof window !== "undefined") {
    try {
      const stored = window.localStorage.getItem(sidebarStorageKey);
      if (stored) {
        collapsedGroups.value = JSON.parse(stored);
      }
    } catch (e) {
      console.error("Failed to parse collapsed groups from localStorage", e);
    }
  }
  restoreScroll();
});

watch(
  () => page.url,
  () => {
    restoreScroll();
  }
);

watch(
  collapsedGroups,
  (newVal) => {
    if (typeof window !== "undefined") {
      window.localStorage.setItem(sidebarStorageKey, JSON.stringify(newVal));
    }
  },
  { deep: true }
);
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
    </div>

    <nav
      ref="navRef"
      scroll-region
      @scroll="handleScroll"
      :class="[
        'flex-1 overflow-y-auto py-8 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]',
        props.collapsed ? 'px-3' : 'px-5',
      ]">
      <div class="space-y-6">
        <div v-for="(group, groupIdx) in filteredGroups" :key="groupIdx" class="space-y-2">
          <!-- Group Header -->
          <div
            v-if="group.labelKey || group.label"
            :class="[
              'flex items-center justify-between text-xs font-bold uppercase tracking-wider text-on-surface-variant/70 transition-colors',
              props.collapsed ? 'px-0 py-2 justify-center' : 'px-5 py-2',
              group.collapsible && !props.collapsed ? 'cursor-pointer hover:text-primary' : '',
            ]"
            @click="toggleGroup(group, groupIdx)">
            <span v-if="!props.collapsed">{{ group.labelKey ? t(group.labelKey) : group.label }}</span>
            <ChevronDown
              v-if="group.collapsible && !props.collapsed"
              :class="[
                'h-4 w-4 transition-transform duration-200',
                isGroupCollapsed(group, groupIdx) ? '-rotate-90' : '',
              ]" />
            <div v-if="props.collapsed" class="w-full h-px bg-outline-variant"></div>
          </div>

          <!-- Group Items with Collapsible Transition -->
          <div
            :class="[
              'grid transition-[grid-template-rows,opacity] duration-200 ease-in-out',
              isGroupCollapsed(group, groupIdx) ? 'grid-rows-[0fr] opacity-0 pointer-events-none' : 'grid-rows-[1fr] opacity-100'
            ]">
            <div class="overflow-hidden">
              <ul class="space-y-1.5">
                <li v-for="item in group.items" :key="item.labelKey || item.label">
                  <Link
                    :href="item.href"
                    :class="[
                      'flex items-center rounded-lg py-3 text-sm font-semibold tracking-wide transition-colors',
                      props.collapsed ? 'justify-center px-0' : 'gap-4 px-5',
                      item.active
                        ? 'bg-tertiary-container text-primary'
                        : 'text-on-surface hover:bg-surface-container hover:text-primary',
                    ]"
                    :title="props.collapsed ? (item.labelKey ? t(item.labelKey) : item.label) : undefined"
                    @click="(e) => handleItemClick(e, item)">
                    <component :is="item.icon" class="h-5 w-5 shrink-0" />
                    <span v-if="!props.collapsed">
                      {{ item.labelKey ? t(item.labelKey) : item.label }}
                    </span>
                  </Link>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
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
          @click="handleHelpCenterClick">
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
