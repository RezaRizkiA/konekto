<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";

interface Pagination<T> {
  data: T[];
}

interface SkillRow {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  subCategoryName: string | null;
  isActive: boolean;
  expertsCount: number;
  appointmentsCount: number;
}

const props = defineProps<{
  skills: Pagination<SkillRow>;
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

  router.get(route("admin.skills.index"), Object.fromEntries(new FormData(form)), {
    preserveState: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Consultation Skills" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Consultation Skills</h1>
          <p class="text-sm text-gray-500">Pantau keahlian konsultasi, pemakaian expert, dan konsultasi.</p>
        </div>

        <form class="mb-4 grid gap-3 rounded-lg bg-white p-4 shadow-sm md:grid-cols-3" @change="applyFilters">
          <input name="search" :value="props.filters.search ?? ''" class="rounded-lg border-gray-300 text-sm" placeholder="Cari skill" />
          <select name="status" :value="props.filters.status ?? ''" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </form>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
              <tr>
                <th class="px-4 py-3">Skill</th>
                <th class="px-4 py-3">Subcategory</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Usage</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="skill in props.skills.data" :key="skill.id">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">{{ skill.name }}</div>
                  <div class="text-gray-500">{{ skill.slug }}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ skill.subCategoryName ?? "-" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ skill.isActive ? "Active" : "Inactive" }}</td>
                <td class="px-4 py-3 text-gray-700">{{ skill.expertsCount }} experts · {{ skill.appointmentsCount }} konsultasi</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
