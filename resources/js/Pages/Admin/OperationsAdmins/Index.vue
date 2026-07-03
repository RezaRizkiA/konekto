<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { Search, ShieldAlert, Key, UserCheck, ShieldCheck } from "lucide-vue-next";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";

interface UserRow {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  status: string;
  emailVerifiedAt: string | null;
  createdAt: string | null;
}

interface Props {
  users: {
    data: UserRow[];
    links: any[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
  };
  filters: {
    search: string | null;
    role: string | null;
  };
}

const props = defineProps<Props>();

const applyFilters = (event: Event): void => {
  const form = event.currentTarget;

  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  router.get(route("admin.operations-admins.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};

const statusClasses = (status: string): string => {
  const s = status.toLowerCase();
  if (["active", "verified", "approved"].includes(s)) {
    return "bg-success/10 text-success border border-success/20";
  }
  if (["pending", "inactive"].includes(s)) {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  return "bg-error/10 text-error border border-error/20";
};
</script>

<template>
  <Head title="Operations Admins" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Operations Admins</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Pantau admin operasional dan kelola hak aksesnya.
            </p>
          </div>
          <Link
            :href="route('admin.roles.index')"
            class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm"
          >
            <Key class="h-4 w-4" />
            Hak Akses Role
          </Link>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <form class="relative" @submit.prevent="applyFilters" @change="applyFilters">
            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
            <input
              name="search"
              :value="props.filters.search ?? ''"
              class="w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
              placeholder="Cari operations admin berdasarkan nama atau email..."
            />
          </form>
        </div>

        <!-- Table Container -->
        <div class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
              <thead class="bg-surface-container-low">
                <tr>
                  <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Admin</th>
                  <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Email</th>
                  <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Status</th>
                  <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Verification</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant">
                <tr
                  v-for="admin in props.users.data"
                  :key="admin.id"
                  class="transition-colors hover:bg-surface-container-low/50"
                >
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="font-bold text-on-surface flex items-center gap-2">
                      <ShieldCheck class="h-4 w-4 text-primary" />
                      {{ admin.name }}
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-on-surface font-medium">
                    {{ admin.email }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', statusClasses(admin.status)]">
                      {{ admin.status }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-on-surface-variant font-medium">
                    <span v-if="admin.emailVerifiedAt" class="inline-flex items-center gap-1 text-success text-xs font-semibold">
                      <UserCheck class="h-4 w-4" />
                      {{ admin.emailVerifiedAt }}
                    </span>
                    <span v-else class="inline-flex items-center gap-1 text-on-surface-variant text-xs">
                      <ShieldAlert class="h-4 w-4 text-warning" />
                      Belum Verified
                    </span>
                  </td>
                </tr>
                <tr v-if="props.users.data.length === 0">
                  <td colspan="4" class="px-6 py-12 text-center text-on-surface-variant">
                    Belum ada operations admin.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <DataTablePagination
            v-if="props.users.last_page > 1"
            :current-page="props.users.current_page"
            :last-page="props.users.last_page"
            :per-page="props.users.per_page"
            :total="props.users.total"
            :previous-page-url="props.users.prev_page_url"
            :next-page-url="props.users.next_page_url"
            item-label="admin"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
