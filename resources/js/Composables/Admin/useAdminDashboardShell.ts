import { computed } from "vue";
import {
  Banknote,
  CalendarClock,
  ClipboardList,
  Grid2X2,
  LifeBuoy,
  ListChecks,
  MessageCircleQuestion,
  Settings,
  Settings2,
  ShieldCheck,
  Users,
} from "lucide-vue-next";
import { usePage } from "@inertiajs/vue3";
import { useLogout } from "@/composables/auth/useLogout";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import type { PageProps, User } from "@/types";

export function useAdminDashboardShell() {
  const page = usePage<PageProps>();
  const user = computed<User | null>(() => page.props.auth.user);
  const { logout } = useLogout();

  const navItems = computed<DashboardNavItem[]>(() => [
    {
      label: "Dashboard",
      href: route("admin.dashboard"),
      icon: Grid2X2,
      active: route().current("admin.dashboard"),
    },
    {
      label: "Users",
      href: route("admin.users.index"),
      icon: Users,
      active: route().current("admin.users.*"),
    },
    {
      label: "Operations Admin",
      href: route("admin.operations-admins.index"),
      icon: Users,
      active: route().current("admin.operations-admins.*"),
    },
    {
      label: "Experts",
      href: route("admin.experts.index"),
      icon: ShieldCheck,
      active: route().current("admin.experts.*"),
    },
    {
      label: "Skills",
      href: route("admin.skills.index"),
      icon: ListChecks,
      active: route().current("admin.skills.*") || route().current("admin.categories.*"),
    },
    {
      label: "Appointments",
      href: route("admin.appointments.index"),
      icon: ClipboardList,
      active: route().current("admin.appointments.*"),
    },
    {
      label: "Transactions",
      href: route("admin.transactions.index"),
      icon: Banknote,
      active: route().current("admin.transactions.*"),
    },
    {
      label: "Reports",
      href: route("admin.reports.consultations.index"),
      icon: ClipboardList,
      active: route().current("admin.reports.*"),
    },
    {
      label: "Role Access",
      href: route("admin.roles.index"),
      icon: Settings2,
      active: route().current("admin.roles.*"),
    },
    {
      label: "Support Queue",
      href: route("admin.support-queue.index"),
      icon: LifeBuoy,
      active: route().current("admin.support-queue.*"),
    },
    {
      label: "Help Chatbot",
      href: route("admin.help-chatbot.index"),
      icon: MessageCircleQuestion,
      active: route().current("admin.help-chatbot.*"),
    },
    {
      label: "Settings",
      href: route("admin.settings.index"),
      icon: Settings,
      active: route().current("admin.settings.*"),
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction>(() => ({
    label: "Review Support",
    href: route("admin.support-queue.index"),
    icon: CalendarClock,
  }));

  return {
    brandHref: route("admin.dashboard"),
    brandName: "Konekto",
    logout,
    navItems,
    primaryAction,
    user,
  };
}
