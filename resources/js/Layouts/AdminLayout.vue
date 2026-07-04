<script setup lang="ts">
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useAdminDashboardShell } from "@/Composables/Admin/useAdminDashboardShell";

const {
  brandHref,
  brandName,
  logout,
  navGroups,
  primaryAction,
  user,
} = useAdminDashboardShell();
</script>

<template>
  <DashboardShell
    v-if="user"
    :brand-name="brandName"
    :brand-href="brandHref"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <header v-if="$slots.header" class="mb-8">
        <slot name="header" />
      </header>

      <slot />
    </div>
  </DashboardShell>
</template>
