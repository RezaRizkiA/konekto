<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";

interface Pagination<T> {
  data: T[];
}

interface UserRow {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  status: string;
  emailVerifiedAt: string | null;
  createdAt: string | null;
}

const props = defineProps<{
  users: Pagination<UserRow>;
  filters: {
    search: string | null;
    role: string | null;
  };
}>();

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
</script>

<template>
  <Head title="Operations Admins" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Operations Admins</h1>
            <p class="text-sm text-gray-500">Pantau admin operasional dan kelola hak aksesnya.</p>
          </div>
          <Link :href="route('admin.roles.index')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
            Hak Akses
          </Link>
        </div>

        <form class="mb-4 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="applyFilters">
          <input
            name="search"
            :value="props.filters.search ?? ''"
            class="w-full rounded-lg border-gray-300 text-sm"
            placeholder="Cari operations admin" />
        </form>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Email</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Verified</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="user in props.users.data" :key="user.id">
                <td class="px-4 py-3 font-medium text-gray-900">{{ user.name }}</td>
                <td class="px-4 py-3 text-gray-700">{{ user.email }}</td>
                <td class="px-4 py-3 text-gray-700">{{ user.status }}</td>
                <td class="px-4 py-3 text-gray-700">{{ user.emailVerifiedAt ?? "-" }}</td>
              </tr>
              <tr v-if="props.users.data.length === 0">
                <td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada operations admin.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
