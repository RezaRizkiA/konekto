<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import { Head, router } from "@inertiajs/vue3";
import {
  CalendarDays,
  MailCheck,
  Search,
  ShieldCheck,
  Trash2,
  UserRoundCheck,
  Users,
} from "lucide-vue-next";
import type { Component } from "vue";

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

interface Pagination<T> {
  data: T[];
  links: PaginationLink[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  prev_page_url: string | null;
  next_page_url: string | null;
}

interface UserRow {
  id: number;
  name: string;
  username: string | null;
  email: string;
  phone: string | null;
  status: string;
  roles: string[];
  emailVerifiedAt: string | null;
  createdAt: string | null;
}

interface StatusOption {
  value: string;
  label: string;
}

interface SummaryCard {
  label: string;
  value: string;
  helper: string;
  icon: Component;
}

const props = defineProps<{
  users: Pagination<UserRow>;
  filters: {
    search: string | null;
    role: string | null;
  };
  statusOptions: StatusOption[];
}>();

const rowsCount = computed<number>(() => props.users.data.length);
const verifiedCount = computed<number>(() =>
  props.users.data.filter((user) => user.emailVerifiedAt !== null).length,
);
const adminCount = computed<number>(() =>
  props.users.data.filter((user) => user.roles.includes("admin")).length,
);

const summaryCards = computed<SummaryCard[]>(() => [
  {
    label: "Rows loaded",
    value: rowsCount.value.toLocaleString("id-ID"),
    helper: "Jumlah user pada halaman ini",
    icon: Users,
  },
  {
    label: "Verified email",
    value: verifiedCount.value.toLocaleString("id-ID"),
    helper: "Akun dengan email terverifikasi",
    icon: MailCheck,
  },
  {
    label: "Admin role",
    value: adminCount.value.toLocaleString("id-ID"),
    helper: "User dengan akses admin",
    icon: ShieldCheck,
  },
]);

const applyFilters = (event: Event): void => {
  const form = event.currentTarget;

  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  router.get(route("admin.users.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};

const updateStatus = (user: UserRow, event: Event): void => {
  const select = event.currentTarget;

  if (!(select instanceof HTMLSelectElement) || select.value === user.status) {
    return;
  }

  router.patch(
    route("admin.users.status.update", user.id),
    { status: select.value },
    {
      preserveScroll: true,
      onError: () => {
        select.value = user.status;
      },
    },
  );
};

const deleteUser = (user: UserRow): void => {
  if (!window.confirm(`Hapus user ${user.name}?`)) {
    return;
  }

  router.delete(route("admin.users.destroy", user.id), {
    preserveScroll: true,
  });
};

const roleLabel = (roles: string[]): string => {
  if (roles.length === 0) {
    return "No role";
  }

  return roles.join(", ");
};

const statusClasses = (status: string): string => {
  const normalizedStatus = status.toLowerCase();

  if (["active", "verified", "approved"].includes(normalizedStatus)) {
    return "bg-success/10 text-success border border-success/20";
  }

  if (["pending", "inactive"].includes(normalizedStatus)) {
    return "bg-warning/10 text-warning border border-warning/20";
  }

  if (["suspended", "blocked", "rejected"].includes(normalizedStatus)) {
    return "bg-error/10 text-error border border-error/20";
  }

  return "bg-surface-container text-on-surface-variant border border-outline-variant/60";
};
</script>

<template>
  <Head title="Admin Users" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              User Management
            </p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-on-surface">
              Users
            </h1>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Kelola akun pengguna, role, status verifikasi, dan jejak pendaftaran platform.
            </p>
          </div>
        </header>

        <!-- Summary Statistics -->
        <section class="grid gap-4 md:grid-cols-3">
          <article
            v-for="card in summaryCards"
            :key="card.label"
            class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex items-start justify-between gap-4">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                  {{ card.label }}
                </p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-on-surface">
                  {{ card.value }}
                </p>
              </div>
              <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <component :is="card.icon" class="h-5 w-5" />
              </span>
            </div>
            <p class="mt-4 text-sm leading-6 text-on-surface-variant">
              {{ card.helper }}
            </p>
          </article>
        </section>

        <!-- Filters -->
        <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <form class="grid gap-4 sm:grid-cols-[1fr_auto]" @submit.prevent="applyFilters">
            <div class="relative flex-1">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
              <input
                name="search"
                type="text"
                :value="props.filters.search ?? ''"
                placeholder="Cari nama, email, atau username..."
                class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-4 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
              />
            </div>

            <button
              type="submit"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-primary-hover">
              <Search class="h-4 w-4" />
              Filter
            </button>
          </form>
        </section>

        <!-- Users Table Container -->
        <section class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant text-sm">
              <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                <tr>
                  <th class="px-6 py-4">User</th>
                  <th class="px-6 py-4">Role</th>
                  <th class="px-6 py-4">Status</th>
                  <th class="px-6 py-4">Verified At</th>
                  <th class="px-6 py-4">Created At</th>
                  <th class="px-6 py-4 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant bg-surface-container-lowest">
                <tr
                  v-for="user in props.users.data"
                  :key="user.id"
                  class="transition-colors hover:bg-surface-container-low/50">
                  <td class="px-6 py-4">
                    <div class="flex items-start gap-3">
                      <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <UserRoundCheck class="h-5 w-5" />
                      </span>
                      <div class="min-w-0">
                        <div class="font-bold text-on-surface">
                          {{ user.name }}
                        </div>
                        <div class="mt-0.5 truncate text-xs text-on-surface-variant font-medium">
                          {{ user.email }}
                        </div>
                        <div v-if="user.username" class="mt-0.5 text-xs text-on-surface-variant font-mono">
                          @{{ user.username }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-on-surface-variant font-semibold">
                    {{ roleLabel(user.roles) }}
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex flex-col gap-2">
                      <span
                        :class="[
                          'inline-flex w-fit rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize',
                          statusClasses(user.status),
                        ]">
                        {{ user.status }}
                      </span>
                      <select
                        :value="user.status"
                        class="h-9 rounded-lg border border-outline-variant bg-surface-container-lowest text-xs text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                        @change="updateStatus(user, $event)">
                        <option
                          v-for="status in props.statusOptions"
                          :key="status.value"
                          :value="status.value">
                          {{ status.label }}
                        </option>
                      </select>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-on-surface-variant font-medium">
                    <span class="inline-flex items-center gap-1.5">
                      <MailCheck class="h-4 w-4 text-on-surface-variant/70" />
                      {{ user.emailVerifiedAt ?? "-" }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-on-surface-variant font-medium">
                    <span class="inline-flex items-center gap-1.5">
                      <CalendarDays class="h-4 w-4 text-on-surface-variant/70" />
                      {{ user.createdAt ?? "-" }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-right">
                    <button
                      type="button"
                      class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-error/20 bg-error/5 text-error transition-colors hover:bg-error/10"
                      :aria-label="`Hapus ${user.name}`"
                      @click="deleteUser(user)">
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </td>
                </tr>
                <tr v-if="props.users.data.length === 0">
                  <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant font-semibold">
                    Belum ada data user.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <DataTablePagination
            v-if="users.last_page > 1"
            :current-page="users.current_page"
            :last-page="users.last_page"
            :per-page="users.per_page"
            :total="users.total"
            :previous-page-url="users.prev_page_url"
            :next-page-url="users.next_page_url"
            item-label="user"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </section>
      </div>
    </div>
  </AdminLayout>
</template>
