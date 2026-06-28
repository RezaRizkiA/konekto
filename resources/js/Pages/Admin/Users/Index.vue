<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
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

const normalizedPaginationLabel = (label: string): string => {
  const labels: Record<string, string> = {
    "&laquo; Previous": "Previous",
    "Next &raquo;": "Next",
  };

  return labels[label] ?? label;
};

const statusClasses = (status: string): string => {
  const normalizedStatus = status.toLowerCase();

  if (["active", "verified", "approved"].includes(normalizedStatus)) {
    return "bg-success/10 text-success";
  }

  if (["pending", "inactive"].includes(normalizedStatus)) {
    return "bg-warning/10 text-warning";
  }

  if (["suspended", "blocked", "rejected"].includes(normalizedStatus)) {
    return "bg-error-container text-on-error-container";
  }

  return "bg-surface-container text-on-surface-variant";
};
</script>

<template>
  <Head title="Admin Users" />

  <AdminLayout>
    <div class="mx-auto max-w-7xl">
      <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
          <p class="text-xs font-medium uppercase tracking-wider text-on-surface-variant">
            User Management
          </p>
          <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
            Users
          </h1>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Kelola akun pengguna, role, status verifikasi, dan jejak pendaftaran platform.
          </p>
        </div>
      </header>

      <section class="mt-6 grid gap-4 md:grid-cols-3">
        <article
          v-for="card in summaryCards"
          :key="card.label"
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
              <p class="text-sm font-medium text-on-surface-variant">
                {{ card.label }}
              </p>
              <p class="mt-2 text-2xl font-semibold tracking-normal text-on-surface">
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

      <section class="mt-6 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
        <form class="grid gap-3 md:grid-cols-[1fr_auto]" @submit.prevent="applyFilters">
          <label class="block">
            <span class="text-sm font-medium text-on-surface-variant">Search</span>
            <span class="mt-2 flex min-h-11 items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-low px-3 text-on-surface transition-colors focus-within:border-primary">
              <Search class="h-4 w-4 shrink-0 text-on-surface-variant" />
              <input
                name="search"
                :value="props.filters.search ?? ''"
                class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-on-surface placeholder:text-on-surface-variant focus:ring-0"
                placeholder="Nama, email, atau username" />
            </span>
          </label>

          <button
            type="submit"
            class="inline-flex min-h-11 items-center justify-center gap-2 self-end rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
            <Search class="h-4 w-4" />
            Filter
          </button>
        </form>
      </section>

      <section class="mt-6 overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-outline-variant text-sm">
            <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              <tr>
                <th class="px-5 py-4">User</th>
                <th class="px-5 py-4">Role</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4">Verified</th>
                <th class="px-5 py-4">Created</th>
                <th class="px-5 py-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
              <tr
                v-for="user in props.users.data"
                :key="user.id"
                class="transition-colors hover:bg-surface-container-low">
                <td class="px-5 py-4">
                  <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                      <UserRoundCheck class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                      <div class="font-semibold text-on-surface">
                        {{ user.name }}
                      </div>
                      <div class="mt-1 truncate text-on-surface-variant">
                        {{ user.email }}
                      </div>
                      <div v-if="user.username" class="mt-1 text-xs text-on-surface-variant">
                        @{{ user.username }}
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-5 py-4 text-on-surface-variant">
                  {{ roleLabel(user.roles) }}
                </td>
                <td class="px-5 py-4">
                  <div class="flex flex-col gap-2">
                    <span
                      :class="[
                        'inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold capitalize',
                        statusClasses(user.status),
                      ]">
                      {{ user.status }}
                    </span>
                    <select
                      :value="user.status"
                      class="min-h-10 rounded-lg border-outline-variant bg-surface-container-low text-sm text-on-surface focus:border-primary focus:ring-primary"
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
                <td class="px-5 py-4 text-on-surface-variant">
                  <span class="inline-flex items-center gap-2">
                    <MailCheck class="h-4 w-4" />
                    {{ user.emailVerifiedAt ?? "-" }}
                  </span>
                </td>
                <td class="px-5 py-4 text-on-surface-variant">
                  <span class="inline-flex items-center gap-2">
                    <CalendarDays class="h-4 w-4" />
                    {{ user.createdAt ?? "-" }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-error/30 px-3 text-error transition-colors hover:bg-error-container hover:text-on-error-container"
                    :aria-label="`Hapus ${user.name}`"
                    @click="deleteUser(user)">
                    <Trash2 class="h-4 w-4" />
                  </button>
                </td>
              </tr>
              <tr v-if="props.users.data.length === 0">
                <td colspan="6" class="px-5 py-12 text-center text-on-surface-variant">
                  Belum ada data user.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav
          v-if="props.users.links.length > 3"
          class="flex flex-wrap items-center justify-end gap-2 border-t border-outline-variant px-5 py-4">
          <template v-for="link in props.users.links" :key="link.label">
            <Link
              v-if="link.url"
              :href="link.url"
              :class="[
                'inline-flex min-h-10 items-center justify-center rounded-lg border px-3 text-sm font-semibold transition-colors',
                link.active
                  ? 'border-primary bg-primary text-on-primary'
                  : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low',
              ]">
              {{ normalizedPaginationLabel(link.label) }}
            </Link>
            <span
              v-else
              class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-semibold text-on-surface-variant">
              {{ normalizedPaginationLabel(link.label) }}
            </span>
          </template>
        </nav>
      </section>
    </div>
  </AdminLayout>
</template>
