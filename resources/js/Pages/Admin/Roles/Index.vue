<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { ArrowLeft, Save, Shield, ShieldCheck } from "lucide-vue-next";

interface PermissionOption {
  name: string;
  label: string;
}

const props = defineProps<{
  role: {
    name: string;
    permissions: string[];
  };
  permissionGroups: Record<string, PermissionOption[]>;
}>();

const selectedPermissions = ref<string[]>([...props.role.permissions]);
const permissionGroups = computed<[string, PermissionOption[]][]>(() => Object.entries(props.permissionGroups));

const togglePermission = (permission: string): void => {
  if (selectedPermissions.value.includes(permission)) {
    selectedPermissions.value = selectedPermissions.value.filter((item) => item !== permission);
    return;
  }

  selectedPermissions.value = [...selectedPermissions.value, permission];
};

const save = (): void => {
  router.put(route("admin.roles.operations-admin.update"), {
    permissions: selectedPermissions.value,
  }, {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Role Access" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Back Link & Header -->
        <div class="mb-6">
          <Link
            :href="route('admin.operations-admins.index')"
            class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:text-primary-hover transition-colors"
          >
            <ArrowLeft class="h-4 w-4" />
            Kembali ke Daftar Admin
          </Link>
          <div class="mt-3 flex items-center justify-between gap-4">
            <div>
              <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Role Access</h1>
              <p class="mt-1 text-sm text-on-surface-variant">
                Atur permission yang boleh digunakan role operations admin.
              </p>
            </div>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm"
              @click="save"
            >
              <Save class="h-4 w-4" />
              Simpan Hak Akses
            </button>
          </div>
        </div>

        <!-- Role Form Card -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
          <div class="mb-6 flex items-center gap-3 border-b border-outline-variant pb-6">
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <Shield class="h-6 w-6" />
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nama Role</p>
              <p class="text-lg font-bold text-on-surface capitalize">{{ props.role.name }}</p>
            </div>
          </div>

          <div class="space-y-8">
            <section v-for="[groupName, permissions] in permissionGroups" :key="groupName">
              <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-primary inline-flex items-center gap-1.5">
                <ShieldCheck class="h-4 w-4" />
                {{ groupName }}
              </h2>
              <div class="grid gap-3 md:grid-cols-2">
                <label
                  v-for="permission in permissions"
                  :key="permission.name"
                  :class="[
                    'flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-all hover:bg-surface-container-low',
                    selectedPermissions.includes(permission.name)
                      ? 'border-primary bg-primary/5'
                      : 'border-outline-variant bg-surface-container-lowest'
                  ]"
                >
                  <input
                    type="checkbox"
                    class="mt-1 rounded border-outline-variant text-primary focus:ring-primary bg-surface-container-lowest"
                    :checked="selectedPermissions.includes(permission.name)"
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

          <div class="mt-8 flex justify-end border-t border-outline-variant pt-6">
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm"
              @click="save"
            >
              <Save class="h-4 w-4" />
              Simpan Hak Akses
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
