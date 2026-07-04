<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import {
  Info,
  Save,
  Shield,
  ShieldCheck,
  Users,
} from "lucide-vue-next";

interface RoleItem {
  name: string;
  permissionCount: number;
}

interface PermissionOption {
  name: string;
  label: string;
}

const props = defineProps<{
  roles: RoleItem[];
  selectedRole: {
    name: string;
    permissions: string[];
  } | null;
  permissionGroups: Record<string, PermissionOption[]>;
}>();

const selectedPermissions = ref<string[]>([...(props.selectedRole?.permissions ?? [])]);
const permissionGroups = computed<[string, PermissionOption[]][]>(() => Object.entries(props.permissionGroups));

const isAdminRole = computed<boolean>(() => props.selectedRole?.name === "admin");

const totalPermissions = computed<number>(() =>
  Object.values(props.permissionGroups).reduce((sum, group) => sum + group.length, 0),
);

const hasChanges = computed<boolean>(() => {
  if (!props.selectedRole) return false;
  const original = [...props.selectedRole.permissions].sort();
  const current = [...selectedPermissions.value].sort();
  if (original.length !== current.length) return true;
  return original.some((item, index) => item !== current[index]);
});

watch(
  () => props.selectedRole,
  (role) => {
    selectedPermissions.value = [...(role?.permissions ?? [])];
  },
);

const selectRole = (roleName: string): void => {
  router.get(
    route("admin.roles.index"),
    { role: roleName },
    { preserveState: true, preserveScroll: true },
  );
};

const togglePermission = (permission: string): void => {
  if (isAdminRole.value) return;

  if (selectedPermissions.value.includes(permission)) {
    selectedPermissions.value = selectedPermissions.value.filter((item) => item !== permission);
    return;
  }

  selectedPermissions.value = [...selectedPermissions.value, permission];
};

const toggleGroup = (permissions: PermissionOption[]): void => {
  if (isAdminRole.value) return;

  const groupNames = permissions.map((p) => p.name);
  const allChecked = groupNames.every((name) => selectedPermissions.value.includes(name));

  if (allChecked) {
    selectedPermissions.value = selectedPermissions.value.filter((item) => !groupNames.includes(item));
  } else {
    const toAdd = groupNames.filter((name) => !selectedPermissions.value.includes(name));
    selectedPermissions.value = [...selectedPermissions.value, ...toAdd];
  }
};

const isGroupAllChecked = (permissions: PermissionOption[]): boolean =>
  permissions.every((p) => selectedPermissions.value.includes(p.name));

const isGroupPartiallyChecked = (permissions: PermissionOption[]): boolean =>
  permissions.some((p) => selectedPermissions.value.includes(p.name)) && !isGroupAllChecked(permissions);

const formatRoleName = (name: string): string =>
  name.replace(/_/g, " ").replace(/\b\w/g, (char) => char.toUpperCase());

const save = (): void => {
  if (!props.selectedRole || isAdminRole.value) return;

  router.put(
    route("admin.roles.update", props.selectedRole.name),
    { permissions: selectedPermissions.value },
    { preserveScroll: true },
  );
};
</script>

<template>
  <Head title="Role Access Management" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <Shield class="h-6 w-6" />
            </div>
            <div>
              <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Role Access</h1>
              <p class="mt-1 text-sm text-on-surface-variant">
                Kelola permission untuk setiap role di sistem.
              </p>
            </div>
          </div>
          <button
            v-if="selectedRole && !isAdminRole"
            type="button"
            :disabled="!hasChanges"
            :class="[
              'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all shadow-modern-sm',
              hasChanges
                ? 'bg-primary text-on-primary hover:bg-primary-hover cursor-pointer'
                : 'bg-surface-container-high text-on-surface-variant cursor-not-allowed opacity-60',
            ]"
            @click="save"
          >
            <Save class="h-4 w-4" />
            Simpan Hak Akses
          </button>
        </div>

        <!-- Two-panel Layout -->
        <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
          <!-- Left Panel — Role List -->
          <div class="space-y-2">
            <p class="px-1 text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Pilih Role
            </p>
            <div class="space-y-1.5">
              <button
                v-for="role in props.roles"
                :key="role.name"
                type="button"
                :class="[
                  'flex w-full items-center gap-3 rounded-xl border p-4 text-left transition-all',
                  selectedRole?.name === role.name
                    ? 'border-primary bg-primary/5 shadow-modern-sm'
                    : 'border-outline-variant bg-surface-container-lowest hover:bg-surface-container-low',
                ]"
                @click="selectRole(role.name)"
              >
                <div
                  :class="[
                    'rounded-lg p-2',
                    selectedRole?.name === role.name
                      ? 'bg-primary/10 text-primary'
                      : 'bg-surface-container-low text-on-surface-variant',
                  ]"
                >
                  <Users class="h-4 w-4" />
                </div>
                <div class="min-w-0 flex-1">
                  <p
                    :class="[
                      'text-sm font-bold',
                      selectedRole?.name === role.name ? 'text-primary' : 'text-on-surface',
                    ]"
                  >
                    {{ formatRoleName(role.name) }}
                  </p>
                  <p class="text-xs text-on-surface-variant">
                    {{ role.permissionCount }} permission{{ role.permissionCount !== 1 ? 's' : '' }}
                  </p>
                </div>
                <div
                  v-if="selectedRole?.name === role.name"
                  class="h-2 w-2 rounded-full bg-primary"
                />
              </button>
            </div>
          </div>

          <!-- Right Panel — Permission Editor -->
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
            <template v-if="selectedRole">
              <!-- Role Header -->
              <div class="flex items-center justify-between border-b border-outline-variant p-6">
                <div class="flex items-center gap-3">
                  <div class="rounded-xl bg-primary/10 p-3 text-primary">
                    <ShieldCheck class="h-6 w-6" />
                  </div>
                  <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                      Mengatur Permission
                    </p>
                    <p class="text-lg font-bold text-on-surface">
                      {{ formatRoleName(selectedRole.name) }}
                    </p>
                  </div>
                </div>
                <div class="text-right">
                  <p class="text-2xl font-extrabold text-primary">
                    {{ selectedPermissions.length }}
                  </p>
                  <p class="text-xs text-on-surface-variant">
                    dari {{ totalPermissions }}
                  </p>
                </div>
              </div>

              <!-- Admin Role Info Banner -->
              <div
                v-if="isAdminRole"
                class="mx-6 mt-6 flex items-start gap-3 rounded-lg border border-primary/20 bg-primary/5 p-4"
              >
                <Info class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                <div>
                  <p class="text-sm font-bold text-on-surface">Role Admin memiliki semua permission</p>
                  <p class="mt-1 text-xs text-on-surface-variant">
                    Role admin secara otomatis mendapatkan seluruh permission yang ada di sistem.
                    Permission role ini tidak dapat diubah dari halaman ini untuk mencegah admin
                    terkunci dari sistem.
                  </p>
                </div>
              </div>

              <!-- Permission Groups -->
              <div class="space-y-6 p-6">
                <section v-for="[groupName, permissions] in permissionGroups" :key="groupName">
                  <!-- Group Header with Toggle All -->
                  <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-primary inline-flex items-center gap-1.5">
                      <ShieldCheck class="h-4 w-4" />
                      {{ groupName }}
                    </h2>
                    <button
                      v-if="!isAdminRole"
                      type="button"
                      class="text-xs font-semibold text-primary hover:text-primary-hover transition-colors"
                      @click="toggleGroup(permissions)"
                    >
                      {{ isGroupAllChecked(permissions) ? 'Hapus Semua' : 'Pilih Semua' }}
                    </button>
                  </div>

                  <!-- Permission Checkboxes Grid -->
                  <div class="grid gap-3 md:grid-cols-2">
                    <label
                      v-for="permission in permissions"
                      :key="permission.name"
                      :class="[
                        'flex items-start gap-3 rounded-xl border p-4 transition-all',
                        isAdminRole
                          ? 'border-primary/20 bg-primary/5 cursor-default'
                          : selectedPermissions.includes(permission.name)
                            ? 'border-primary bg-primary/5 cursor-pointer hover:bg-primary/10'
                            : 'border-outline-variant bg-surface-container-lowest cursor-pointer hover:bg-surface-container-low',
                      ]"
                    >
                      <input
                        type="checkbox"
                        :class="[
                          'mt-1 rounded border-outline-variant text-primary focus:ring-primary bg-surface-container-lowest',
                          isAdminRole ? 'cursor-default' : 'cursor-pointer',
                        ]"
                        :checked="isAdminRole || selectedPermissions.includes(permission.name)"
                        :disabled="isAdminRole"
                        @change="togglePermission(permission.name)"
                      />
                      <span>
                        <span class="block text-sm font-bold text-on-surface">{{ permission.label }}</span>
                        <span class="block text-xs text-on-surface-variant mt-0.5 font-mono">{{ permission.name }}</span>
                      </span>
                    </label>
                  </div>
                </section>
              </div>

              <!-- Footer Save Button -->
              <div
                v-if="!isAdminRole"
                class="flex justify-end border-t border-outline-variant p-6"
              >
                <button
                  type="button"
                  :disabled="!hasChanges"
                  :class="[
                    'inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold transition-all shadow-modern-sm',
                    hasChanges
                      ? 'bg-primary text-on-primary hover:bg-primary-hover cursor-pointer'
                      : 'bg-surface-container-high text-on-surface-variant cursor-not-allowed opacity-60',
                  ]"
                  @click="save"
                >
                  <Save class="h-4 w-4" />
                  Simpan Hak Akses
                </button>
              </div>
            </template>

            <!-- No Role Selected State -->
            <div v-else class="flex flex-col items-center justify-center p-12 text-center">
              <Shield class="h-12 w-12 text-on-surface-variant/40" />
              <p class="mt-4 text-sm font-medium text-on-surface-variant">
                Pilih role dari daftar di samping untuk mengelola permission.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
