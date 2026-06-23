<script setup lang="ts">
import { computed } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import {
  ArrowRight,
  Banknote,
  CalendarClock,
  ClipboardList,
  Grid2X2,
  LifeBuoy,
  Settings,
  ShieldCheck,
  Users,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";
import type { DashboardStats } from "@/types/admin";
import type { PageProps, User } from "@/types";
import type { Component } from "vue";

interface StatCard {
  id: string;
  label: string;
  value: string;
  helper: string;
  icon: Component;
  tone: "primary" | "success" | "warning";
}

interface QueueItem {
  id: string;
  label: string;
  value: number;
  helper: string;
  href: string;
  icon: Component;
}

interface OpsLink {
  label: string;
  href: string;
  helper: string;
  icon: Component;
}

const props = defineProps<{
  stats: DashboardStats;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();

const formatCurrency = (value: number): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Dashboard",
    href: route("admin.dashboard"),
    icon: Grid2X2,
    active: route().current("admin.dashboard"),
  },
  {
    label: "Appointments",
    href: route("admin.appointments.index"),
    icon: ClipboardList,
    active: route().current("admin.appointments.*"),
  },
  {
    label: "Support Queue",
    href: route("admin.support-queue.index"),
    icon: LifeBuoy,
    active: route().current("admin.support-queue.*"),
  },
  {
    label: "Experts",
    href: route("admin.experts.index"),
    icon: ShieldCheck,
    active: route().current("admin.experts.*"),
  },
  {
    label: "Users",
    href: route("admin.users.index"),
    icon: Users,
    active: route().current("admin.users.*"),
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
  icon: LifeBuoy,
}));

const statsCards = computed<StatCard[]>(() => [
  {
    id: "users",
    label: "Total Users",
    value: props.stats.totalUsers.toLocaleString("id-ID"),
    helper: "Akun user aktif di platform",
    icon: Users,
    tone: "primary",
  },
  {
    id: "experts",
    label: "Total Experts",
    value: props.stats.totalExperts.toLocaleString("id-ID"),
    helper: "Expert terdaftar dan onboarding",
    icon: ShieldCheck,
    tone: "success",
  },
  {
    id: "appointments",
    label: "Appointment Bulan Ini",
    value: props.stats.monthlyAppointments.toLocaleString("id-ID"),
    helper: "Volume konsultasi bulan berjalan",
    icon: CalendarClock,
    tone: "primary",
  },
  {
    id: "revenue",
    label: "Revenue Bulan Ini",
    value: formatCurrency(props.stats.monthlyRevenue),
    helper: "Transaksi paid pada bulan berjalan",
    icon: Banknote,
    tone: "success",
  },
]);

const queueItems = computed<QueueItem[]>(() => [
  {
    id: "pending-experts",
    label: "Expert Verification",
    value: props.stats.pendingExperts,
    helper:
      props.stats.pendingExperts > 0
        ? "Butuh review dokumen dan profil expert."
        : "Tidak ada expert yang menunggu approval.",
    href: route("admin.experts.index"),
    icon: ShieldCheck,
  },
  {
    id: "pending-clients",
    label: "Client Approval",
    value: props.stats.pendingClients,
    helper:
      props.stats.pendingClients > 0
        ? "Client account menunggu proses approval."
        : "Tidak ada client yang menunggu approval.",
    href: route("admin.clients.index"),
    icon: Users,
  },
]);

const opsLinks: OpsLink[] = [
  {
    label: "Support Queue",
    href: route("admin.support-queue.index"),
    helper: "Kelola refund, reschedule, dan support case aktif.",
    icon: LifeBuoy,
  },
  {
    label: "Appointments",
    href: route("admin.appointments.index"),
    helper: "Pantau lifecycle booking dan sesi konsultasi.",
    icon: ClipboardList,
  },
  {
    label: "Expert Verification",
    href: route("admin.experts.index"),
    helper: "Review expert pending, suspend, atau reactivate.",
    icon: ShieldCheck,
  },
];

const toneClasses = (tone: StatCard["tone"]): string => {
  const classes = {
    primary: "bg-primary/10 text-primary",
    success: "bg-success/10 text-success",
    warning: "bg-warning/10 text-warning",
  };

  return classes[tone];
};

const statTileClasses = (cardId: string): string => {
  const classes: Record<string, string> = {
    users: "xl:col-span-3",
    experts: "xl:col-span-3",
    appointments: "xl:col-span-3",
    revenue: "xl:col-span-3",
  };

  return classes[cardId] ?? "xl:col-span-3";
};

</script>

<template>
  <Head title="Admin Dashboard" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Admin Portal"
    :brand-href="route('admin.dashboard')"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
          <p class="text-xs font-medium uppercase tracking-wider text-on-surface-variant">
            Admin Operations
          </p>
          <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
            Platform Dashboard
          </h1>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Pantau kesehatan operasional Konekto, approval queue, appointment, dan revenue bulan berjalan.
          </p>
        </div>
      </header>

      <section class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-12 xl:items-start">
        <article
          v-for="card in statsCards"
          :key="card.id"
          :class="[
            'rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm',
            statTileClasses(card.id),
          ]">
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
              <p class="text-sm font-medium text-on-surface-variant">
                {{ card.label }}
              </p>
              <p class="mt-2 text-2xl font-semibold tracking-normal text-on-surface">
                {{ card.value }}
              </p>
            </div>
            <span
              :class="[
                'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg',
                toneClasses(card.tone),
              ]">
              <component :is="card.icon" class="h-5 w-5" />
            </span>
          </div>
          <p class="mt-4 text-sm leading-6 text-on-surface-variant">
            {{ card.helper }}
          </p>
        </article>

        <section
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm sm:col-span-2 xl:col-span-8">
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            Review Queue
          </p>
          <h2 class="mt-1 text-lg font-semibold text-on-surface">
            Prioritas approval
          </h2>

          <div class="mt-4 grid gap-3 md:grid-cols-2">
            <Link
              v-for="item in queueItems"
              :key="item.id"
              :href="item.href"
              class="rounded-lg border border-outline-variant bg-surface-container-low p-4 transition-colors hover:border-primary hover:bg-surface-container-lowest">
              <div class="flex items-start gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <component :is="item.icon" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                  <p class="font-semibold text-on-surface">
                    {{ item.label }}
                  </p>
                  <p class="mt-1 text-2xl font-semibold text-on-surface">
                    {{ item.value }}
                  </p>
                </div>
              </div>
              <p class="mt-3 text-sm leading-6 text-on-surface-variant">
                {{ item.helper }}
              </p>
            </Link>
          </div>
        </section>

        <aside class="space-y-6 sm:col-span-2 xl:col-span-4">
          <section
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Action Center
            </p>
            <h2 class="mt-1 text-lg font-semibold text-on-surface">
              Operasi admin
            </h2>

            <div class="mt-4 space-y-3">
              <Link
                v-for="item in opsLinks"
                :key="item.label"
                :href="item.href"
                class="flex min-h-16 items-center gap-3 rounded-lg border border-primary/10 bg-surface-container-lowest/90 p-3 text-on-surface shadow-modern-sm transition-colors hover:bg-surface-container-lowest">
                <span
                  class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <component :is="item.icon" class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold">
                    {{ item.label }}
                  </span>
                  <span class="mt-1 block text-xs leading-5 text-on-surface-variant">
                    {{ item.helper }}
                  </span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-on-surface-variant" />
              </Link>
            </div>
          </section>

          <section
            class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <h3 class="font-semibold text-on-surface">Platform Mix</h3>
            <dl class="mt-4 space-y-3 text-sm">
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">Clients</dt>
                <dd class="font-semibold text-on-surface">
                  {{ props.stats.totalClients.toLocaleString("id-ID") }}
                </dd>
              </div>
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">Experts</dt>
                <dd class="font-semibold text-on-surface">
                  {{ props.stats.totalExperts.toLocaleString("id-ID") }}
                </dd>
              </div>
              <div class="flex items-center justify-between gap-4">
                <dt class="text-on-surface-variant">Pending approval</dt>
                <dd class="font-semibold text-on-surface">
                  {{ (props.stats.pendingClients + props.stats.pendingExperts).toLocaleString("id-ID") }}
                </dd>
              </div>
            </dl>
          </section>
        </aside>
      </section>
    </div>
  </DashboardShell>
</template>
