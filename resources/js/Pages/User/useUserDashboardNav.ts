import { computed } from "vue";
import {
  Calendar,
  Grid2X2,
  Plus,
  User,
  ShieldCheck,
  UserCircle,
} from "lucide-vue-next";
import type {
  DashboardNavItem,
  DashboardNavGroup,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

export function useUserDashboardNav() {
  const navGroups = computed<DashboardNavGroup[]>(() => [
    {
      items: [
        {
          label: "Overview",
          href: route("user.dashboard"),
          icon: Grid2X2,
          active: route().current("user.dashboard"),
        },
        {
          label: "Daftar Konsultasi",
          href: route("user.appointments.index"),
          icon: Calendar,
          active: route().current("user.appointments.*"),
        },
      ],
    },
    {
      labelKey: "dashboard.sidebar.settings",
      collapsible: true,
      items: [
        {
          label: "Informasi Profil",
          href: route("user.profile.edit"),
          icon: User,
          active: route().current("user.profile.edit"),
        },
        {
          label: "Keamanan Akun",
          href: route("user.profile.security"),
          icon: ShieldCheck,
          active: route().current("user.profile.security"),
        },
      ],
    },
  ]);

  const navItems = computed<DashboardNavItem[]>(() => [
    {
      label: "Overview",
      href: route("user.dashboard"),
      icon: Grid2X2,
      active: route().current("user.dashboard"),
    },
    {
      label: "Daftar Konsultasi",
      href: route("user.appointments.index"),
      icon: Calendar,
      active: route().current("user.appointments.*"),
    },
    {
      label: "Profil Saya",
      href: route("user.profile.edit"),
      icon: UserCircle,
      active: route().current("user.profile.edit") || route().current("user.profile.security"),
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction>(() => ({
    label: "Cari Expert",
    href: route("experts.index"),
    icon: Plus,
  }));

  return { navGroups, navItems, primaryAction };
}
