<script setup lang="ts">
import { ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
  ArrowLeft,
  History,
  KeyRound,
  Save,
  ShieldAlert,
  ShieldCheck,
  Trash2,
  UserRound,
} from "lucide-vue-next";

interface UserDetail {
  id: number;
  name: string;
  username: string | null;
  email: string;
  phone: string | null;
  status: string;
  roles: string[];
  emailVerifiedAt: string | null;
  lastLoginAt: string | null;
  createdAt: string | null;
  deletedAt: string | null;
  inactiveAt: string | null;
  suspendedAt: string | null;
  suspensionReason: string | null;
  bannedAt: string | null;
  bannedReason: string | null;
  timezone: string;
  locale: "id" | "en";
}

interface DelegablePermission {
  name: string;
  label: string;
  group: string;
}

interface AuditEventRow {
  id: number;
  action: string;
  reason: string | null;
  actorName: string;
  actorEmail: string | null;
  occurredAt: string | null;
}

interface Option {
  value: string;
  label: string;
}

interface ProfileForm {
  name: string;
  phone: string;
  timezone: string;
  locale: "id" | "en";
}

interface StatusForm {
  status: string;
  reason: string;
}

interface PermissionsForm {
  permissions: string[];
}

const props = defineProps<{
  user: UserDetail;
  permissions: {
    current: string[];
    roleDefault: string[];
    delegable: DelegablePermission[];
  };
  auditEvents: AuditEventRow[];
  statusOptions: Option[];
  localeOptions: Option[];
}>();

const showDeleteDialog = ref(false);

const profileForm = useForm<ProfileForm>({
  name: props.user.name,
  phone: props.user.phone ?? "",
  timezone: props.user.timezone,
  locale: props.user.locale,
});

const statusForm = useForm<StatusForm>({
  status: props.user.status,
  reason: "",
});

const permissionsForm = useForm<PermissionsForm>({
  permissions: [...props.permissions.current],
});

const isDeleted = props.user.deletedAt !== null;

const permissionGroups = (() => {
  const groups: Record<string, DelegablePermission[]> = {};
  for (const permission of props.permissions.delegable) {
    if (!groups[permission.group]) {
      groups[permission.group] = [];
    }
    groups[permission.group].push(permission);
  }
  return Object.entries(groups);
})();

const submitProfile = (): void => {
  profileForm.patch(route("admin.operations-admins.update", props.user.id), {
    preserveScroll: true,
  });
};

const submitStatus = (): void => {
  statusForm.patch(route("admin.operations-admins.status.update", props.user.id), {
    preserveScroll: true,
    onSuccess: () => {
      statusForm.reason = "";
    },
  });
};

const togglePermission = (permission: string): void => {
  if (permissionsForm.permissions.includes(permission)) {
    permissionsForm.permissions = permissionsForm.permissions.filter((p) => p !== permission);
  } else {
    permissionsForm.permissions = [...permissionsForm.permissions, permission];
  }
};

const submitPermissions = (): void => {
  permissionsForm.patch(route("admin.operations-admins.permissions.update", props.user.id), {
    preserveScroll: true,
  });
};

const deleteUser = (): void => {
  router.delete(route("admin.operations-admins.destroy", props.user.id), {
    preserveScroll: true,
    onFinish: () => {
      showDeleteDialog.value = false;
    },
  });
};

const restoreUser = (): void => {
  router.patch(route("admin.operations-admins.restore", props.user.id), {}, {
    preserveScroll: true,
  });
};

const statusClasses = (status: string): string => {
  if (status === "active") {
    return "bg-success/10 text-success border-success/20";
  }
  if (status === "inactive") {
    return "bg-warning/10 text-warning border-warning/20";
  }
  return "bg-error/10 text-error border-error/20";
};

const needsReason = (status: string): boolean =>
  ["inactive", "suspended", "banned"].includes(status);
</script>

<template>
  <Head :title="`Admin - ${props.user.name}`" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <Link
              :href="route('admin.operations-admins.index')"
              class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-primary-hover">
              <ArrowLeft class="h-4 w-4" />
              Back to operations admins
            </Link>
            <div class="mt-4 flex items-start gap-4">
              <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <ShieldCheck class="h-7 w-7" />
              </span>
              <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Operations Admin Detail
                </p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-on-surface">
                  {{ props.user.name }}
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                  {{ props.user.email }}<span v-if="props.user.username"> - @{{ props.user.username }}</span>
                </p>
              </div>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <span
              :class="[
                'inline-flex rounded-full border px-3 py-1 text-xs font-semibold capitalize',
                statusClasses(props.user.status),
              ]">
              {{ props.user.status }}
            </span>
            <span
              v-if="props.user.deletedAt"
              class="inline-flex rounded-full border border-error/20 bg-error/10 px-3 py-1 text-xs font-semibold text-error">
              Deleted {{ props.user.deletedAt }}
            </span>
          </div>
        </header>

        <section class="grid gap-6 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
          <!-- Left Column -->
          <div class="space-y-6">
            <!-- Account Lifecycle -->
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Account Lifecycle</h2>
              <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Email verified</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.emailVerifiedAt ?? "-" }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Last login</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.lastLoginAt ?? "-" }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Registered</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.createdAt ?? "-" }}</dd>
                </div>
                <div v-if="props.user.inactiveAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Inactive at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.inactiveAt }}</dd>
                </div>
                <div v-if="props.user.suspendedAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Suspended at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.suspendedAt }}</dd>
                </div>
                <div v-if="props.user.bannedAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Banned at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.bannedAt }}</dd>
                </div>
              </dl>
              <div
                v-if="props.user.suspensionReason || props.user.bannedReason"
                class="mt-4 rounded-lg border border-warning/20 bg-warning/10 p-4 text-sm text-on-surface">
                <div class="flex items-start gap-2">
                  <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0 text-warning" />
                  <p>{{ props.user.suspensionReason ?? props.user.bannedReason }}</p>
                </div>
              </div>
            </section>

            <!-- Limited Edit -->
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Limited Edit</h2>
              <form class="mt-4 space-y-4" @submit.prevent="submitProfile">
                <label class="block text-sm font-semibold text-on-surface">
                  Name
                  <input
                    v-model="profileForm.name"
                    class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    :disabled="isDeleted"
                  />
                </label>
                <p v-if="profileForm.errors.name" class="text-sm font-medium text-error">{{ profileForm.errors.name }}</p>

                <label class="block text-sm font-semibold text-on-surface">
                  Phone
                  <input
                    v-model="profileForm.phone"
                    class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    :disabled="isDeleted"
                  />
                </label>
                <p v-if="profileForm.errors.phone" class="text-sm font-medium text-error">{{ profileForm.errors.phone }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                  <label class="block text-sm font-semibold text-on-surface">
                    Timezone
                    <input
                      v-model="profileForm.timezone"
                      class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                      :disabled="isDeleted"
                    />
                  </label>
                  <label class="block text-sm font-semibold text-on-surface">
                    Locale
                    <select
                      v-model="profileForm.locale"
                      class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                      :disabled="isDeleted">
                      <option v-for="option in props.localeOptions" :key="option.value" :value="option.value">
                        {{ option.label }}
                      </option>
                    </select>
                  </label>
                </div>

                <button
                  type="submit"
                  class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="profileForm.processing || isDeleted">
                  <Save class="h-4 w-4" />
                  {{ profileForm.processing ? "Menyimpan..." : "Simpan Profil" }}
                </button>
              </form>
            </section>

            <!-- Status Management -->
            <section v-if="!isDeleted" class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Status Management</h2>
              <form class="mt-4 space-y-4" @submit.prevent="submitStatus">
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

                <label v-if="needsReason(statusForm.status)" class="block text-sm font-semibold text-on-surface">
                  Reason
                  <textarea
                    v-model="statusForm.reason"
                    rows="3"
                    class="mt-1 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Wajib untuk inactive, suspended, atau banned."
                  />
                </label>
                <p v-if="statusForm.errors.reason" class="text-sm font-medium text-error">
                  {{ statusForm.errors.reason }}
                </p>

                <button
                  type="submit"
                  class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="statusForm.processing">
                  {{ statusForm.processing ? "Menyimpan..." : "Update Status" }}
                </button>
              </form>
            </section>

            <!-- Danger Zone -->
            <section v-if="!isDeleted" class="rounded-xl border border-error/20 bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-error">Danger Zone</h2>
              <p class="mt-2 text-sm text-on-surface-variant">
                Menghapus admin ini akan menonaktifkan aksesnya ke panel admin. Data tetap tersimpan dan dapat dipulihkan.
              </p>
              <button
                type="button"
                class="mt-4 inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-error bg-error/5 px-4 text-sm font-semibold text-error transition-colors hover:bg-error/10"
                @click="showDeleteDialog = true">
                <Trash2 class="h-4 w-4" />
                Hapus Operations Admin
              </button>
            </section>

            <!-- Restore -->
            <section v-if="isDeleted" class="rounded-xl border border-success/20 bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-success">Akun Dihapus</h2>
              <p class="mt-2 text-sm text-on-surface-variant">
                Admin ini telah dihapus pada {{ props.user.deletedAt }}. Anda dapat memulihkannya.
              </p>
              <button
                type="button"
                class="mt-4 inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-success px-4 text-sm font-semibold text-white transition-colors hover:bg-success/90"
                @click="restoreUser">
                Pulihkan Admin
              </button>
            </section>
          </div>

          <!-- Right Column -->
          <div class="space-y-6">
            <!-- Permissions Editor -->
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
              <div class="flex items-center justify-between border-b border-outline-variant p-5">
                <div class="flex items-center gap-3">
                  <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <KeyRound class="h-5 w-5" />
                  </div>
                  <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                      Hak Akses
                    </p>
                    <p class="text-lg font-bold text-on-surface">
                      Delegable Permissions
                    </p>
                  </div>
                </div>
                <div class="text-right">
                  <p class="text-2xl font-extrabold text-primary">
                    {{ permissionsForm.permissions.length }}
                  </p>
                  <p class="text-xs text-on-surface-variant">
                    dari {{ props.permissions.delegable.length }}
                  </p>
                </div>
              </div>

              <div class="space-y-6 p-5">
                <section v-for="[groupName, permissions] in permissionGroups" :key="groupName">
                  <h3 class="mb-3 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-primary">
                    <ShieldCheck class="h-4 w-4" />
                    {{ groupName }}
                  </h3>
                  <div class="grid gap-3 md:grid-cols-2">
                    <label
                      v-for="permission in permissions"
                      :key="permission.name"
                      :class="[
                        'flex items-start gap-3 rounded-xl border p-4 transition-all',
                        isDeleted || props.permissions.roleDefault.includes(permission.name)
                          ? 'border-outline-variant bg-surface-container-low opacity-80 cursor-not-allowed'
                          : permissionsForm.permissions.includes(permission.name)
                            ? 'border-primary bg-primary/5 cursor-pointer hover:bg-primary/10'
                            : 'border-outline-variant bg-surface-container-lowest cursor-pointer hover:bg-surface-container-low',
                      ]">
                      <input
                        type="checkbox"
                        :class="[
                          'mt-1 rounded border-outline-variant bg-surface-container-lowest text-primary focus:ring-primary',
                          isDeleted || props.permissions.roleDefault.includes(permission.name) ? 'cursor-not-allowed' : 'cursor-pointer',
                        ]"
                        :checked="props.permissions.roleDefault.includes(permission.name) || permissionsForm.permissions.includes(permission.name)"
                        :disabled="isDeleted || props.permissions.roleDefault.includes(permission.name)"
                        @change="togglePermission(permission.name)"
                      />
                      <span>
                        <span class="block text-sm font-bold text-on-surface">
                          {{ permission.label }}
                          <span
                            v-if="props.permissions.roleDefault.includes(permission.name)"
                            class="ml-1.5 inline-flex items-center rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">
                            Bawaan Peran
                          </span>
                        </span>
                        <span class="mt-0.5 block font-mono text-xs text-on-surface-variant">{{ permission.name }}</span>
                      </span>
                    </label>
                  </div>
                </section>
              </div>

              <div v-if="!isDeleted" class="flex justify-end border-t border-outline-variant p-5">
                <button
                  type="button"
                  class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="permissionsForm.processing"
                  @click="submitPermissions">
                  <Save class="h-4 w-4" />
                  {{ permissionsForm.processing ? "Menyimpan..." : "Simpan Permissions" }}
                </button>
              </div>
            </section>

            <!-- Audit Timeline -->
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <div class="flex items-center gap-2">
                <History class="h-5 w-5 text-primary" />
                <h2 class="text-lg font-bold text-on-surface">Admin Audit Timeline</h2>
              </div>
              <div class="mt-4 space-y-3">
                <div v-for="event in props.auditEvents" :key="event.id" class="rounded-lg bg-surface-container-low p-4">
                  <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <p class="font-semibold text-on-surface">{{ event.action.replaceAll("_", " ") }}</p>
                    <p class="text-xs font-semibold text-on-surface-variant">{{ event.occurredAt ?? "-" }}</p>
                  </div>
                  <p class="mt-1 text-sm text-on-surface-variant">
                    {{ event.actorName }}<span v-if="event.actorEmail"> - {{ event.actorEmail }}</span>
                  </p>
                  <p v-if="event.reason" class="mt-2 text-sm text-on-surface">{{ event.reason }}</p>
                </div>
                <p v-if="props.auditEvents.length === 0" class="text-sm font-medium text-on-surface-variant">
                  Belum ada audit event.
                </p>
              </div>
            </section>
          </div>
        </section>
      </div>
    </div>

    <ConfirmDialog
      :open="showDeleteDialog"
      title="Hapus operations admin?"
      :message="`${props.user.name} akan dihapus secara soft delete dan kehilangan akses ke admin panel.`"
      confirm-label="Hapus"
      variant="danger"
      @close="showDeleteDialog = false"
      @confirm="deleteUser"
    />
  </AdminLayout>
</template>
