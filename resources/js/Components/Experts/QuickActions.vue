<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { Component } from "vue";
import { Banknote, CalendarCheck, Star, UserCircle, WalletCards } from "lucide-vue-next";

interface QuickAction {
  label: string;
  description: string;
  href: string;
  icon: Component;
}

const quickActions: QuickAction[] = [
  {
    label: "Atur Jadwal",
    description: "Kelola slot konsultasi",
    href: route("expert.availability.index"),
    icon: CalendarCheck,
  },
  {
    label: "Review",
    description: "Lihat feedback user",
    href: route("expert.reviews.index"),
    icon: Star,
  },
  {
    label: "Rekening Bank",
    description: "Atur akun payout",
    href: route("expert.bank-accounts.index"),
    icon: WalletCards,
  },
  {
    label: "Pencairan",
    description: "Riwayat payout",
    href: route("expert.payouts.index"),
    icon: Banknote,
  },
  {
    label: "Profil",
    description: "Update profil expert",
    href: route("expert.profile.edit"),
    icon: UserCircle,
  },
];
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
      Tools
    </p>
    <h2 class="mt-1 text-lg font-semibold text-on-surface">Aksi cepat</h2>

    <div class="mt-4 grid gap-2">
      <Link
        v-for="action in quickActions"
        :key="action.href"
        :href="action.href"
        class="flex items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest p-3 text-on-surface transition-colors hover:bg-surface-container-low hover:text-primary">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
          <component :is="action.icon" class="h-5 w-5" />
        </span>
        <span class="min-w-0">
          <span class="block text-sm font-semibold">{{ action.label }}</span>
          <span class="mt-0.5 block truncate text-xs text-on-surface-variant">
            {{ action.description }}
          </span>
        </span>
      </Link>
    </div>
  </section>
</template>
