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
  DashboardNavGroup,
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import type { PageProps, User } from "@/types";

export function useAdminDashboardShell() {
  const page = usePage<PageProps>();
  const user = computed<User | null>(() => page.props.auth.user);
  const { logout } = useLogout();
  const isSuperAdmin = computed(() => user.value?.roles.includes("admin") ?? false);
  const hasPermission = (permission: string): boolean => (
    isSuperAdmin.value || (user.value?.permissions.includes(permission) ?? false)
  );

  const navGroups = computed<DashboardNavGroup[]>(() => [
    {
      items: [
        {
          labelKey: "adminSidebar.items.dashboard",
          href: route("admin.dashboard"),
          icon: Grid2X2,
          active: route().current("admin.dashboard"),
        },
      ],
    },
    {
      labelKey: "adminSidebar.groups.userManagement",
      collapsible: true,
      items: [
        {
          labelKey: "adminSidebar.items.users",
          href: route("admin.users.index"),
          icon: Users,
          active: route().current("admin.users.*"),
          permission: "users.view",
        },
        {
          labelKey: "adminSidebar.items.operationsAdmin",
          href: route("admin.operations-admins.index"),
          icon: Users,
          active: route().current("admin.operations-admins.*"),
          permission: "users.view",
        },
        {
          labelKey: "adminSidebar.items.experts",
          href: route("admin.experts.index"),
          icon: ShieldCheck,
          active: route().current("admin.experts.*"),
          permission: "experts.view",
        },
        {
          labelKey: "adminSidebar.items.roleAccess",
          href: route("admin.roles.index"),
          icon: Settings2,
          active: route().current("admin.roles.*"),
          permission: "roles.view",
        },
      ],
    },
    {
      labelKey: "adminSidebar.groups.operations",
      collapsible: true,
      items: [
        {
          labelKey: "adminSidebar.items.skills",
          href: route("admin.skills.index"),
          icon: ListChecks,
          active: route().current("admin.skills.*") || route().current("admin.categories.*"),
          permission: "categories.view",
        },
        {
          labelKey: "adminSidebar.items.appointments",
          href: route("admin.appointments.index"),
          icon: ClipboardList,
          active: route().current("admin.appointments.*"),
          permission: "appointments.view",
        },
        {
          labelKey: "adminSidebar.items.transactions",
          href: route("admin.transactions.index"),
          icon: Banknote,
          active: route().current("admin.transactions.*"),
          permission: "transactions.view",
        },
        {
          labelKey: "adminSidebar.items.reports",
          href: route("admin.reports.consultations.index"),
          icon: ClipboardList,
          active: route().current("admin.reports.*"),
          permission: "reports.view",
        },
      ],
    },
    {
      labelKey: "adminSidebar.groups.contentSupport",
      collapsible: true,
      items: [
        {
          labelKey: "adminSidebar.items.supportQueue",
          href: route("admin.support-queue.index"),
          icon: LifeBuoy,
          active: route().current("admin.support-queue.*"),
          permission: "appointments.view",
        },
        {
          labelKey: "adminSidebar.items.helpChatbot",
          href: route("admin.help-chatbot.index"),
          icon: MessageCircleQuestion,
          active: route().current("admin.help-chatbot.*"),
          permission: "settings.view",
        },
        {
          labelKey: "adminSidebar.items.settings",
          href: route("admin.settings.index"),
          icon: Settings,
          active: route().current("admin.settings.*"),
          permission: "settings.view",
        },
      ],
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction | undefined>(() => {
    if (!hasPermission("appointments.view")) {
      return undefined;
    }

    return {
      label: "Review Support",
      href: route("admin.support-queue.index"),
      icon: CalendarClock,
    };
  });

  return {
    brandHref: route("admin.dashboard"),
    brandName: "Konekto",
    logout,
    navGroups,
    primaryAction,
    user,
  };
}
