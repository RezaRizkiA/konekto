<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";

interface Pagination<T> {
  data: T[];
}

interface ClientRow {
  id: number;
  name: string;
  type: string;
  status: string;
  ownerName: string | null;
  ownerEmail: string | null;
  employeesCount: number;
  appointmentsCount: number;
  requiresApproval: boolean;
  createdAt: string | null;
}

const props = defineProps<{
  clients: Pagination<ClientRow>;
  filters: {
    search: string | null;
    status: string | null;
  };
}>();

const applyFilters = (event: Event): void => {
  const form = event.currentTarget;

  if (!(form instanceof HTMLFormElement)) {
    return;
  }

  router.get(route("admin.clients.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Clients" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Clients</h1>
          <p class="text-sm text-gray-500">Kelola data klien dan kebutuhan approval internal.</p>
        </div>

        <form class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow-sm md:grid-cols-3" @change="applyFilters">
          <input name="search" :value="props.filters.search ?? ''" class="rounded-lg border-gray-300 text-sm" placeholder="Cari klien" />
          <select name="status" :value="props.filters.status ?? ''" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status</option>
            <option value="active">Active</option>
            <option value="pending">Pending</option>
            <option value="inactive">Inactive</option>
            <option value="suspended">Suspended</option>
          </select>
        </form>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Client</th>
                <th class="px-4 py-3">Owner</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Usage</th>
                <th class="px-4 py-3">Approval</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="client in props.clients.data" :key="client.id">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">{{ client.name }}</div>
                  <div class="text-gray-500">{{ client.type }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                  <div>{{ client.ownerName ?? "-" }}</div>
                  <div class="text-gray-500">{{ client.ownerEmail ?? "-" }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ client.status }}</td>
                <td class="px-4 py-3 text-gray-700">{{ client.employeesCount }} employees · {{ client.appointmentsCount }} konsultasi</td>
                <td class="px-4 py-3 text-gray-700">{{ client.requiresApproval ? "Required" : "Not required" }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
