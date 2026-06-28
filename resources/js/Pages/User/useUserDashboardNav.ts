import { computed } from "vue";
import {
  Calendar,
  Grid2X2,
  Plus,
  UserCircle,
} from "lucide-vue-next";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

export function useUserDashboardNav() {
  const navItems = computed<DashboardNavItem[]>(() => [
    {
      label: "Overview",
      href: route("user.dashboard"),
      icon: Grid2X2,
      active: route().current("user.dashboard"),
    },
    {
      label: "Daftar Konsultasi",
      href: route("bookings.index"),
      icon: Calendar,
      active: route().current("bookings.*"),
    },
    {
      label: "Profil Saya",
      href: route("user.profile.edit"),
      icon: UserCircle,
      active: route().current("user.profile.*"),
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction>(() => ({
    label: "Cari Expert",
    href: route("experts.index"),
    icon: Plus,
  }));

  return { navItems, primaryAction };
}
