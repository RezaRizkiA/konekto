<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import { Head, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { Building2, Search, Filter } from "lucide-vue-next";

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

const props = defineProps<{
  clients: Pagination<ClientRow>;
  filters: {
    search: string | null;
    status: string | null;
  };
}>();

const search = ref(props.filters.search || "");
const statusFilter = ref(props.filters.status || "");

const applyFilters = (): void => {
  router.get(
    route("admin.clients.index"),
    {
      search: search.value || undefined,
      status: statusFilter.value || undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
    }
  );
};

const getStatusBadge = (status: string) => {
  const badges: Record<string, string> = {
    active: "bg-success/10 text-success border border-success/20",
    pending: "bg-warning/10 text-warning border border-warning/20",
    inactive: "bg-outline-variant/30 text-on-surface-variant border border-outline-variant/40",
    suspended: "bg-error/10 text-error border border-error/20",
  };
  return badges[status.toLowerCase()] || "bg-outline-variant/30 text-on-surface-variant border border-outline-variant/40";
};
</script>

<template>
  <Head title="Clients" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
          <div class="rounded-xl bg-primary/10 p-3 text-primary">
            <Building2 class="h-6 w-6" />
          </div>
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Clients</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Kelola data klien dan kebutuhan approval internal.</p>
          </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
              <input
                v-model="search"
                type="text"
                placeholder="Cari nama klien atau owner..."
                class="h-10 w-full rounded-lg border border-outline-variant bg-surface-container-low pl-10 pr-4 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                @keyup.enter="applyFilters"
              />
            </div>
            <select
              v-model="statusFilter"
              class="h-10 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
              @change="applyFilters"
            >
              <option value="">Semua Status</option>
              <option value="active">Active</option>
              <option value="pending">Pending</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
            </select>
            <div class="flex gap-2">
              <button
                @click="applyFilters"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-primary-hover"
              >
                <Filter class="h-4 w-4" />
                Filter
              </button>
              <button
                v-if="search || statusFilter"
                @click="() => { search = ''; statusFilter = ''; applyFilters(); }"
                class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
              >
                Reset
              </button>
            </div>
          </div>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant text-sm">
              <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                <tr>
                  <th class="px-6 py-4">Client</th>
                  <th class="px-6 py-4">Owner</th>
                  <th class="px-6 py-4">Status</th>
                  <th class="px-6 py-4">Usage</th>
                  <th class="px-6 py-4">Approval</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant bg-surface-container-lowest">
                <tr
                  v-for="client in props.clients.data"
                  :key="client.id"
                  class="transition-colors hover:bg-surface-container-low/50"
                >
                  <td class="px-6 py-4">
                    <div class="font-bold text-on-surface">{{ client.name }}</div>
                    <div class="text-xs text-on-surface-variant font-medium mt-0.5">{{ client.type }}</div>
                  </td>
                  <td class="px-6 py-4 text-on-surface">
                    <div class="font-semibold">{{ client.ownerName ?? "-" }}</div>
                    <div class="text-xs text-on-surface-variant mt-0.5">{{ client.ownerEmail ?? "-" }}</div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span
                      :class="[getStatusBadge(client.status), 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold']"
                    >
                      {{ client.status }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-on-surface-variant font-medium">
                    {{ client.employeesCount }} karyawan · {{ client.appointmentsCount }} sesi
                  </td>
                  <td class="px-6 py-4">
                    <span
                      :class="[
                        client.requiresApproval
                          ? 'bg-error/10 text-error border border-error/20'
                          : 'bg-success/10 text-success border border-success/20',
                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold'
                      ]"
                    >
                      {{ client.requiresApproval ? "Required" : "Not required" }}
                    </span>
                  </td>
                </tr>
                <tr v-if="props.clients.data.length === 0">
                  <td colspan="5" class="text-center py-12 text-on-surface-variant font-semibold">
                    Tidak ada data klien ditemukan
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <DataTablePagination
            v-if="clients.last_page > 1"
            :current-page="clients.current_page"
            :last-page="clients.last_page"
            :per-page="clients.per_page"
            :total="clients.total"
            :previous-page-url="clients.prev_page_url"
            :next-page-url="clients.next_page_url"
            item-label="client"
            class="border-t border-outline-variant bg-surface-container-lowest"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
