<script setup lang="ts">
import { computed, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
  CalendarDays,
  Eye,
  Filter,
  MailCheck,
  RotateCcw,
  Search,
  ShieldAlert,
  Trash2,
  UserRoundCheck,
  Users,
  X,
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
  deletedAt: string | null;
}

interface Option {
  value: string;
  label: string;
}

interface Summary {
  total: number;
  verified: number;
  unverified: number;
  suspended: number;
  banned: number;
  deleted: number;
}

interface SummaryCard {
  label: string;
  value: string;
  helper: string;
  icon: Component;
}

interface StatusForm {
  status: string;
  reason: string;
}

const props = defineProps<{
  users: Pagination<UserRow>;
  filters: {
    search: string | null;
    status: string | null;
    email_verified: string | null;
    deleted: string;
    registered_from: string | null;
    registered_to: string | null;
  };
  summary: Summary;
  statusOptions: Option[];
  deletedOptions: Option[];
  emailVerifiedOptions: Option[];
}>();

const selectedStatusUser = ref<UserRow | null>(null);
const selectedDeleteUser = ref<UserRow | null>(null);
const selectedRestoreUser = ref<UserRow | null>(null);

const statusForm = useForm<StatusForm>({
  status: "",
  reason: "",
});

const summaryCards = computed<SummaryCard[]>(() => [
  {
    label: "B2C users",
    value: props.summary.total.toLocaleString("id-ID"),
    helper: "Total sesuai filter saat ini",
    icon: Users,
  },
  {
    label: "Verified email",
    value: props.summary.verified.toLocaleString("id-ID"),
    helper: "Akun dengan email terverifikasi",
    icon: MailCheck,
  },
  {
    label: "Needs attention",
    value: (props.summary.suspended + props.summary.banned).toLocaleString("id-ID"),
    helper: "Suspended atau banned",
    icon: ShieldAlert,
  },
  {
    label: "Deleted",
    value: props.summary.deleted.toLocaleString("id-ID"),
    helper: "Soft-deleted matching users",
    icon: Trash2,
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

const resetFilters = (): void => {
  router.get(route("admin.users.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};

const openStatusDialog = (user: UserRow): void => {
  selectedStatusUser.value = user;
  statusForm.clearErrors();
  statusForm.status = user.status;
  statusForm.reason = "";
};

const closeStatusDialog = (): void => {
  if (statusForm.processing) {
    return;
  }

  selectedStatusUser.value = null;
  statusForm.reset();
  statusForm.clearErrors();
};

const submitStatus = (): void => {
  if (selectedStatusUser.value === null) {
    return;
  }

  statusForm.patch(route("admin.users.status.update", selectedStatusUser.value.id), {
    preserveScroll: true,
    onSuccess: closeStatusDialog,
  });
};

const deleteUser = (): void => {
  if (selectedDeleteUser.value === null) {
    return;
  }

  router.delete(route("admin.users.destroy", selectedDeleteUser.value.id), {
    preserveScroll: true,
    onFinish: () => {
      selectedDeleteUser.value = null;
    },
  });
};

const restoreUser = (): void => {
  if (selectedRestoreUser.value === null) {
    return;
  }

  router.patch(route("admin.users.restore", selectedRestoreUser.value.id), {}, {
    preserveScroll: true,
    onFinish: () => {
      selectedRestoreUser.value = null;
    },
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

  if (normalizedStatus === "active") {
    return "bg-success/10 text-success border border-success/20";
  }

  if (normalizedStatus === "inactive") {
    return "bg-warning/10 text-warning border border-warning/20";
  }

  if (["suspended", "banned"].includes(normalizedStatus)) {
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
        <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              User Management
            </p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-on-surface">
              B2C Users
            </h1>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Kelola lifecycle akun B2C, status verifikasi, dan akses pengguna platform.
            </p>
          </div>
          <button
            type="button"
            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
            @click="resetFilters">
            <RotateCcw class="h-4 w-4" />
            Reset Filter
          </button>
        </header>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
          <article
            v-for="card in summaryCards"
            :key="card.label"
            class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <div class="flex items-start justify-between gap-4">
              <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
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

        <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <form class="grid gap-4 lg:grid-cols-6" @change="applyFilters" @submit.prevent="applyFilters">
            <div class="relative lg:col-span-2">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
              <input
                name="search"
                type="text"
                :value="props.filters.search ?? ''"
                placeholder="Cari nama, email, atau username..."
                class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-4 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
              />
            </div>

            <select
              name="status"
              :value="props.filters.status ?? ''"
              class="h-11 rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
              <option value="">Semua status</option>
              <option v-for="status in props.statusOptions" :key="status.value" :value="status.value">
                {{ status.label }}
              </option>
            </select>

            <select
              name="email_verified"
              :value="props.filters.email_verified ?? ''"
              class="h-11 rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
              <option value="">Semua email</option>
              <option v-for="option in props.emailVerifiedOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>

            <select
              name="deleted"
              :value="props.filters.deleted"
              class="h-11 rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
              <option v-for="option in props.deletedOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>

            <button
              type="submit"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-primary-hover">
              <Filter class="h-4 w-4" />
              Filter
            </button>

            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-6">
              <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Registered From
                <input
                  name="registered_from"
                  type="date"
                  :value="props.filters.registered_from ?? ''"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm normal-case tracking-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                />
              </label>
              <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Registered To
                <input
                  name="registered_to"
                  type="date"
                  :value="props.filters.registered_to ?? ''"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm normal-case tracking-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                />
              </label>
            </div>
          </form>
        </section>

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
                  :class="[
                    'transition-colors hover:bg-surface-container-low/50',
                    user.deletedAt !== null ? 'opacity-70' : '',
                  ]">
                  <td class="px-6 py-4">
                    <div class="flex items-start gap-3">
                      <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <UserRoundCheck class="h-5 w-5" />
                      </span>
                      <div class="min-w-0">
                        <div class="font-bold text-on-surface">
                          {{ user.name }}
                        </div>
                        <div class="mt-0.5 truncate text-xs font-medium text-on-surface-variant">
                          {{ user.email }}
                        </div>
                        <div v-if="user.username" class="mt-0.5 text-xs font-mono text-on-surface-variant">
                          @{{ user.username }}
                        </div>
                        <div v-if="user.deletedAt" class="mt-1 text-xs font-semibold text-error">
                          Deleted {{ user.deletedAt }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 font-semibold text-on-surface-variant">
                    {{ roleLabel(user.roles) }}
                  </td>
                  <td class="px-6 py-4">
                    <span
                      :class="[
                        'inline-flex w-fit rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize',
                        statusClasses(user.status),
                      ]">
                      {{ user.status }}
                    </span>
                  </td>
                  <td class="px-6 py-4 font-medium text-on-surface-variant">
                    <span class="inline-flex items-center gap-1.5">
                      <MailCheck class="h-4 w-4 text-on-surface-variant/70" />
                      {{ user.emailVerifiedAt ?? "-" }}
                    </span>
                  </td>
                  <td class="px-6 py-4 font-medium text-on-surface-variant">
                    <span class="inline-flex items-center gap-1.5">
                      <CalendarDays class="h-4 w-4 text-on-surface-variant/70" />
                      {{ user.createdAt ?? "-" }}
                    </span>
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex justify-end gap-2">
                      <Link
                        :href="route('admin.users.show', user.id)"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface transition-colors hover:bg-surface-container-low"
                        :aria-label="`Lihat ${user.name}`">
                        <Eye class="h-4 w-4" />
                      </Link>
                      <button
                        v-if="user.deletedAt === null"
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                        @click="openStatusDialog(user)">
                        Status
                      </button>
                      <button
                        v-if="user.deletedAt === null"
                        type="button"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-error/20 bg-error/5 text-error transition-colors hover:bg-error/10"
                        :aria-label="`Hapus ${user.name}`"
                        @click="selectedDeleteUser = user">
                        <Trash2 class="h-4 w-4" />
                      </button>
                      <button
                        v-else
                        type="button"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-success/20 bg-success/5 px-3 text-xs font-semibold text-success transition-colors hover:bg-success/10"
                        @click="selectedRestoreUser = user">
                        <RotateCcw class="h-4 w-4" />
                        Restore
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="props.users.data.length === 0">
                  <td colspan="6" class="px-6 py-12 text-center font-semibold text-on-surface-variant">
                    Belum ada data user.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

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

    <Teleport to="body">
      <div
        v-if="selectedStatusUser"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm sm:items-center"
        role="presentation"
        @click.self="closeStatusDialog">
        <section
          class="w-full max-w-lg overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
          role="dialog"
          aria-modal="true"
          aria-labelledby="status-dialog-title">
          <form @submit.prevent="submitStatus">
            <div class="flex items-start justify-between gap-4 border-b border-outline-variant p-5">
              <div>
                <h2 id="status-dialog-title" class="text-lg font-bold text-on-surface">
                  Update Status
                </h2>
                <p class="mt-1 text-sm text-on-surface-variant">
                  {{ selectedStatusUser.name }} - {{ selectedStatusUser.email }}
                </p>
              </div>
              <button
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low"
                @click="closeStatusDialog">
                <X class="h-5 w-5" />
              </button>
            </div>

            <div class="space-y-4 p-5">
              <label class="block text-sm font-semibold text-on-surface">
                Status
                <select
                  v-model="statusForm.status"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                  <option v-for="status in props.statusOptions" :key="status.value" :value="status.value">
                    {{ status.label }}
                  </option>
                </select>
              </label>
              <p v-if="statusForm.errors.status" class="text-sm font-medium text-error">
                {{ statusForm.errors.status }}
              </p>

              <label class="block text-sm font-semibold text-on-surface">
                Reason
                <textarea
                  v-model="statusForm.reason"
                  rows="4"
                  class="mt-1 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                  placeholder="Wajib untuk inactive, suspended, atau banned."
                />
              </label>
              <p v-if="statusForm.errors.reason" class="text-sm font-medium text-error">
                {{ statusForm.errors.reason }}
              </p>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end">
              <button
                type="button"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface hover:bg-surface-container"
                :disabled="statusForm.processing"
                @click="closeStatusDialog">
                Batal
              </button>
              <button
                type="submit"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="statusForm.processing">
                {{ statusForm.processing ? "Menyimpan..." : "Simpan Status" }}
              </button>
            </div>
          </form>
        </section>
      </div>
    </Teleport>

    <ConfirmDialog
      :open="selectedDeleteUser !== null"
      title="Hapus user?"
      :message="selectedDeleteUser ? `User ${selectedDeleteUser.name} akan dihapus secara soft delete dan masih dapat dipulihkan.` : ''"
      confirm-label="Hapus"
      variant="danger"
      @close="selectedDeleteUser = null"
      @confirm="deleteUser"
    />

    <ConfirmDialog
      :open="selectedRestoreUser !== null"
      title="Pulihkan user?"
      :message="selectedRestoreUser ? `User ${selectedRestoreUser.name} akan dikembalikan ke daftar aktif.` : ''"
      confirm-label="Pulihkan"
      variant="primary"
      @close="selectedRestoreUser = null"
      @confirm="restoreUser"
    />
  </AdminLayout>
</template>
