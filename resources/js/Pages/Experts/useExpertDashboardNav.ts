import { computed } from "vue";
import {
  Banknote,
  CalendarCheck,
  ClipboardList,
  Grid2X2,
  Package,
  Sparkles,
  Star,
  UserCircle,
  WalletCards,
} from "lucide-vue-next";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

export function useExpertDashboardNav() {
  const navItems = computed<DashboardNavItem[]>(() => [
    {
      label: "Overview",
      href: route("expert.dashboard"),
      icon: Grid2X2,
      active: route().current("expert.dashboard"),
    },
    {
      label: "Daftar Konsultasi",
      href: route("expert.appointments.index"),
      icon: ClipboardList,
      active: route().current("expert.appointments.*"),
    },
    {
      label: "Availability",
      href: route("expert.availability.index"),
      icon: CalendarCheck,
      active: route().current("expert.availability.*"),
    },
    {
      label: "Paket Layanan",
      href: route("expert.packages.index"),
      icon: Package,
      active: route().current("expert.packages.*"),
    },
    {
      label: "Keahlian Expert",
      href: route("expert.skills.index"),
      icon: Sparkles,
      active: route().current("expert.skills.*"),
    },
    // {
    //   label: "Reviews",
    //   href: route("expert.reviews.index"),
    //   icon: Star,
    //   active: route().current("expert.reviews.*"),
    // },
    // {
    //   label: "Payouts",
    //   href: route("expert.payouts.index"),
    //   icon: Banknote,
    //   active: route().current("expert.payouts.*"),
    // },
    // {
    //   label: "Rekening Bank",
    //   href: route("expert.bank-accounts.index"),
    //   icon: WalletCards,
    //   active: route().current("expert.bank-accounts.*"),
    // },
    {
      label: "Profil Expert",
      href: route("expert.profile.edit"),
      icon: UserCircle,
      active: route().current("expert.profile.*"),
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction>(() => ({
    label: "Atur Jadwal",
    href: route("expert.availability.index"),
    icon: CalendarCheck,
  }));

  return { navItems, primaryAction };
}
