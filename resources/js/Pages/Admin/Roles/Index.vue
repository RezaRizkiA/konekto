<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";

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
      <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Role Access</h1>
          <p class="text-sm text-gray-500">Atur permission yang boleh digunakan role operations admin.</p>
        </div>

        <div class="rounded-lg bg-white p-6 shadow-sm">
          <div class="mb-6">
            <p class="text-sm font-medium uppercase text-gray-500">Role</p>
            <p class="mt-1 text-lg font-semibold text-gray-900">{{ props.role.name }}</p>
          </div>

          <div class="space-y-6">
            <section v-for="[groupName, permissions] in permissionGroups" :key="groupName">
              <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">{{ groupName }}</h2>
              <div class="grid gap-3 md:grid-cols-2">
                <label
                  v-for="permission in permissions"
                  :key="permission.name"
                  class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                  <input
                    type="checkbox"
                    class="mt-1 rounded border-gray-300"
                    :checked="selectedPermissions.includes(permission.name)"
                    @change="togglePermission(permission.name)" />
                  <span>
                    <span class="block text-sm font-medium text-gray-900">{{ permission.label }}</span>
                    <span class="block text-xs text-gray-500">{{ permission.name }}</span>
                  </span>
                </label>
              </div>
            </section>
          </div>

          <div class="mt-6 flex justify-end">
            <button type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white" @click="save">
              Simpan hak akses
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
