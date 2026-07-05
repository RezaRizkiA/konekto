<script setup lang="ts">
import { computed, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
  Eye,
  KeyRound,
  RotateCcw,
  Search,
  ShieldAlert,
  ShieldCheck,
  Trash2,
  UserPlus,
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
  permissionCount: number;
  delegableCount: number;
}

interface Option {
  value: string;
  label: string;
}

interface DelegablePermission {
  name: string;
  label: string;
  group: string;
}

interface Summary {
  total: number;
  active: number;
  needsAttention: number;
}

interface SummaryCard {
  label: string;
  value: string;
  helper: string;
  icon: Component;
}

interface CreateForm {
  name: string;
  email: string;
  password: string;
  permissions: string[];
}

const props = defineProps<{
  users: Pagination<UserRow>;
  filters: {
    search: string | null;
    deleted: string;
  };
  summary: Summary;
  delegablePermissions: DelegablePermission[];
  roleDefaultPermissions: string[];
  delegableCount: number;
  statusOptions: Option[];
  deletedOptions: Option[];
}>();

const showCreateDialog = ref(false);
const selectedDeleteUser = ref<UserRow | null>(null);
const selectedRestoreUser = ref<UserRow | null>(null);

const createForm = useForm<CreateForm>({
  name: "",
  email: "",
  password: "",
  permissions: [],
});

const summaryCards = computed<SummaryCard[]>(() => [
  {
    label: "Total Admins",
    value: props.summary.total.toLocaleString("id-ID"),
    helper: "Operations admin terdaftar",
    icon: ShieldCheck,
  },
  {
    label: "Active & Verified",
    value: props.summary.active.toLocaleString("id-ID"),
    helper: "Aktif dengan email terverifikasi",
    icon: Users,
  },
  {
    label: "Needs Attention",
    value: props.summary.needsAttention.toLocaleString("id-ID"),
    helper: "Suspended atau banned",
    icon: ShieldAlert,
  },
]);

const permissionGroups = computed(() => {
  const groups: Record<string, DelegablePermission[]> = {};
  for (const permission of props.delegablePermissions) {
    if (!groups[permission.group]) {
      groups[permission.group] = [];
    }
    groups[permission.group].push(permission);
  }
  return Object.entries(groups);
});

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

const resetFilters = (): void => {
  router.get(route("admin.operations-admins.index"), {}, {
    preserveState: true,
    preserveScroll: true,
  });
};

const openCreateDialog = (): void => {
  createForm.reset();
  createForm.clearErrors();
  showCreateDialog.value = true;
};

const closeCreateDialog = (): void => {
  if (createForm.processing) {
    return;
  }

  showCreateDialog.value = false;
  createForm.reset();
  createForm.clearErrors();
};

const togglePermission = (permission: string): void => {
  if (createForm.permissions.includes(permission)) {
    createForm.permissions = createForm.permissions.filter((p) => p !== permission);
  } else {
    createForm.permissions = [...createForm.permissions, permission];
  }
};

const submitCreate = (): void => {
  createForm.post(route("admin.operations-admins.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showCreateDialog.value = false;
      createForm.reset();
    },
  });
};

const deleteUser = (): void => {
  if (selectedDeleteUser.value === null) {
    return;
  }

  router.delete(route("admin.operations-admins.destroy", selectedDeleteUser.value.id), {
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

  router.patch(route("admin.operations-admins.restore", selectedRestoreUser.value.id), {}, {
    preserveScroll: true,
    onFinish: () => {
      selectedRestoreUser.value = null;
    },
  });
};

const statusClasses = (status: string): string => {
  const s = status.toLowerCase();
  if (s === "active") {
    return "bg-success/10 text-success border border-success/20";
  }
  if (s === "inactive") {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  if (["suspended", "banned"].includes(s)) {
    return "bg-error/10 text-error border border-error/20";
  }
  return "bg-surface-container text-on-surface-variant border border-outline-variant/60";
};
</script>

<template>
  <Head title="Operations Admins" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              User Management
            </p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-on-surface">
              Operations Admins
            </h1>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Kelola admin operasional, hak akses, dan lifecycle akun.
            </p>
          </div>
          <div class="flex gap-2">
            <button
              type="button"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
              @click="resetFilters">
              <RotateCcw class="h-4 w-4" />
              Reset
            </button>
            <button
              type="button"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-primary-hover"
              @click="openCreateDialog">
              <UserPlus class="h-4 w-4" />
              Tambah Admin
            </button>
          </div>
        </header>

        <section class="grid gap-4 md:grid-cols-3">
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
          <form class="grid gap-4 lg:grid-cols-3" @change="applyFilters" @submit.prevent="applyFilters">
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
              name="deleted"
              :value="props.filters.deleted"
              class="h-11 rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
              <option v-for="option in props.deletedOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>
          </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant text-sm">
              <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                <tr>
                  <th class="px-6 py-4">Admin</th>
                  <th class="px-6 py-4">Status</th>
                  <th class="px-6 py-4">Permissions</th>
                  <th class="px-6 py-4">Verified</th>
                  <th class="px-6 py-4">Dibuat</th>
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
                        <ShieldCheck class="h-5 w-5" />
                      </span>
                      <div class="min-w-0">
                        <div class="font-bold text-on-surface">
                          {{ user.name }}
                        </div>
                        <div class="mt-0.5 truncate text-xs font-medium text-on-surface-variant">
                          {{ user.email }}
                        </div>
                        <div v-if="user.deletedAt" class="mt-1 text-xs font-semibold text-error">
                          Deleted {{ user.deletedAt }}
                        </div>
                      </div>
                    </div>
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
                  <td class="px-6 py-4">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-low px-2.5 py-0.5 text-xs font-semibold text-on-surface-variant">
                      <KeyRound class="h-3.5 w-3.5" />
                      {{ user.permissionCount }} / {{ user.delegableCount }}
                    </span>
                  </td>
                  <td class="px-6 py-4 font-medium text-on-surface-variant">
                    <span v-if="user.emailVerifiedAt" class="inline-flex items-center gap-1 text-xs font-semibold text-success">
                      <ShieldCheck class="h-4 w-4" />
                      {{ user.emailVerifiedAt }}
                    </span>
                    <span v-else class="inline-flex items-center gap-1 text-xs text-on-surface-variant">
                      <ShieldAlert class="h-4 w-4 text-warning" />
                      Belum
                    </span>
                  </td>
                  <td class="px-6 py-4 font-medium text-on-surface-variant">
                    {{ user.createdAt ?? "-" }}
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex justify-end gap-2">
                      <Link
                        :href="route('admin.operations-admins.show', user.id)"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface transition-colors hover:bg-surface-container-low"
                        :aria-label="`Lihat ${user.name}`">
                        <Eye class="h-4 w-4" />
                      </Link>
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
                    Belum ada operations admin.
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
            item-label="admin"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </section>
      </div>
    </div>

    <!-- Create Dialog -->
    <Teleport to="body">
      <div
        v-if="showCreateDialog"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm sm:items-center"
        role="presentation"
        @click.self="closeCreateDialog">
        <section
          class="w-full max-w-lg overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
          role="dialog"
          aria-modal="true"
          aria-labelledby="create-dialog-title">
          <form @submit.prevent="submitCreate">
            <div class="flex items-start justify-between gap-4 border-b border-outline-variant p-5">
              <div>
                <h2 id="create-dialog-title" class="text-lg font-bold text-on-surface">
                  Tambah Operations Admin
                </h2>
                <p class="mt-1 text-sm text-on-surface-variant">
                  Buat akun admin operasional baru dengan hak akses terpilih.
                </p>
              </div>
              <button
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low"
                @click="closeCreateDialog">
                <X class="h-5 w-5" />
              </button>
            </div>

            <div class="max-h-[60vh] space-y-4 overflow-y-auto p-5">
              <label class="block text-sm font-semibold text-on-surface">
                Nama
                <input
                  v-model="createForm.name"
                  type="text"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                  placeholder="Nama lengkap"
                />
              </label>
              <p v-if="createForm.errors.name" class="text-sm font-medium text-error">
                {{ createForm.errors.name }}
              </p>

              <label class="block text-sm font-semibold text-on-surface">
                Email
                <input
                  v-model="createForm.email"
                  type="email"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                  placeholder="email@example.com"
                />
              </label>
              <p v-if="createForm.errors.email" class="text-sm font-medium text-error">
                {{ createForm.errors.email }}
              </p>

              <label class="block text-sm font-semibold text-on-surface">
                Password
                <input
                  v-model="createForm.password"
                  type="password"
                  class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                  placeholder="Minimal 8 karakter"
                />
              </label>
              <p v-if="createForm.errors.password" class="text-sm font-medium text-error">
                {{ createForm.errors.password }}
              </p>

              <div>
                <p class="text-sm font-semibold text-on-surface">Delegable Permissions</p>
                <p class="mt-1 text-xs text-on-surface-variant">
                  Pilih hak akses yang akan diberikan ke admin ini.
                </p>
                <div class="mt-3 space-y-4">
                  <div v-for="[groupName, permissions] in permissionGroups" :key="groupName">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-primary">
                      {{ groupName }}
                    </p>
                    <div class="grid gap-2 sm:grid-cols-2">
                      <label
                        v-for="permission in permissions"
                        :key="permission.name"
                        :class="[
                          'flex items-start gap-3 rounded-lg border p-3 transition-all',
                          props.roleDefaultPermissions.includes(permission.name)
                            ? 'border-outline-variant bg-surface-container-low opacity-80 cursor-not-allowed'
                            : createForm.permissions.includes(permission.name)
                              ? 'border-primary bg-primary/5 cursor-pointer hover:bg-primary/10'
                              : 'border-outline-variant bg-surface-container-lowest cursor-pointer hover:bg-surface-container-low',
                        ]">
                        <input
                          type="checkbox"
                          :class="[
                            'mt-0.5 rounded border-outline-variant bg-surface-container-lowest text-primary focus:ring-primary',
                            props.roleDefaultPermissions.includes(permission.name) ? 'cursor-not-allowed' : 'cursor-pointer',
                          ]"
                          :checked="props.roleDefaultPermissions.includes(permission.name) || createForm.permissions.includes(permission.name)"
                          :disabled="props.roleDefaultPermissions.includes(permission.name)"
                          @change="togglePermission(permission.name)"
                        />
                        <span>
                          <span class="block text-sm font-bold text-on-surface">
                            {{ permission.label }}
                            <span
                              v-if="props.roleDefaultPermissions.includes(permission.name)"
                              class="ml-1.5 inline-flex items-center rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">
                              Bawaan Peran
                            </span>
                          </span>
                          <span class="mt-0.5 block font-mono text-xs text-on-surface-variant">{{ permission.name }}</span>
                        </span>
                      </label>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end">
              <button
                type="button"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface hover:bg-surface-container"
                :disabled="createForm.processing"
                @click="closeCreateDialog">
                Batal
              </button>
              <button
                type="submit"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="createForm.processing">
                <UserPlus class="h-4 w-4" />
                {{ createForm.processing ? "Menyimpan..." : "Simpan Admin" }}
              </button>
            </div>
          </form>
        </section>
      </div>
    </Teleport>

    <ConfirmDialog
      :open="selectedDeleteUser !== null"
      title="Hapus operations admin?"
      :message="selectedDeleteUser ? `${selectedDeleteUser.name} akan dihapus secara soft delete dan masih dapat dipulihkan.` : ''"
      confirm-label="Hapus"
      variant="danger"
      @close="selectedDeleteUser = null"
      @confirm="deleteUser"
    />

    <ConfirmDialog
      :open="selectedRestoreUser !== null"
      title="Pulihkan operations admin?"
      :message="selectedRestoreUser ? `${selectedRestoreUser.name} akan dikembalikan ke daftar aktif.` : ''"
      confirm-label="Pulihkan"
      variant="primary"
      @close="selectedRestoreUser = null"
      @confirm="restoreUser"
    />
  </AdminLayout>
</template>
