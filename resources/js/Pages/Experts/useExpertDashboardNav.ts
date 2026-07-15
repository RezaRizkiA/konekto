import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import type { PageProps } from "@/types";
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
  User,
  ShieldCheck,
  Briefcase,
  ExternalLink
} from "lucide-vue-next";
import type {
  DashboardNavItem,
  DashboardNavGroup,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

export function useExpertDashboardNav() {
  const page = usePage<PageProps>();
  const expertSlug = computed(() => page.props.auth.user?.expert_slug);

  const navGroups = computed<DashboardNavGroup[]>(() => [
    {
      items: [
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
          active: route().current("expert.appointments.*") || route().current("bookings.show"),
        },
      ],
    },
    {
      labelKey: "dashboard.sidebar.services",
      label: "Layanan & Jadwal",
      collapsible: true,
      items: [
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
      ],
    },
    {
      labelKey: "dashboard.sidebar.finance",
      label: "Keuangan & Ulasan",
      collapsible: true,
      items: [
        {
          label: "Pencairan Dana",
          href: route("expert.payouts.index"),
          icon: Banknote,
          active: route().current("expert.payouts.*"),
        },
        {
          label: "Rekening Bank",
          href: route("expert.bank-accounts.index"),
          icon: WalletCards,
          active: route().current("expert.bank-accounts.*"),
        },
        {
          label: "Ulasan Klien",
          href: route("expert.reviews.index"),
          icon: Star,
          active: route().current("expert.reviews.*"),
        },
      ],
    },
    {
      labelKey: "dashboard.sidebar.settings",
      label: "Pengaturan Akun",
      collapsible: true,
      items: [
        {
          label: "Informasi Akun",
          href: route("expert.profile.edit"),
          icon: User,
          active: route().current("expert.profile.edit"),
        },
        {
          label: "Profil Profesional",
          href: route("expert.profile.professional"),
          icon: Briefcase,
          active: route().current("expert.profile.professional"),
        },
        {
          label: "Keamanan Akun",
          href: route("expert.profile.security"),
          icon: ShieldCheck,
          active: route().current("expert.profile.security"),
        },
      ],
    },
  ]);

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
      active: route().current("expert.appointments.*") || route().current("bookings.show"),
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
    {
      label: "Pencairan Dana",
      href: route("expert.payouts.index"),
      icon: Banknote,
      active: route().current("expert.payouts.*"),
    },
    {
      label: "Rekening Bank",
      href: route("expert.bank-accounts.index"),
      icon: WalletCards,
      active: route().current("expert.bank-accounts.*"),
    },
    {
      label: "Ulasan Klien",
      href: route("expert.reviews.index"),
      icon: Star,
      active: route().current("expert.reviews.*"),
    },
    {
      label: "Informasi Akun",
      href: route("expert.profile.edit"),
      icon: User,
      active: route().current("expert.profile.edit"),
    },
    {
      label: "Profil Profesional",
      href: route("expert.profile.professional"),
      icon: Briefcase,
      active: route().current("expert.profile.professional"),
    },
    {
      label: "Keamanan Akun",
      href: route("expert.profile.security"),
      icon: ShieldCheck,
      active: route().current("expert.profile.security"),
    },
  ]);

  const primaryAction = computed<DashboardPrimaryAction>(() => {
    const slug = expertSlug.value || "";
    return {
      label: "Lihat Profil Publik",
      href: slug ? route("experts.show", { expert: slug }) : "#",
      icon: ExternalLink,
    };
  });

  return { navGroups, navItems, primaryAction };
}
