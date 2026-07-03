<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";
import {
  Ban,
  Clock,
  Filter,
  Search,
  UserCheck,
  Users,
} from "lucide-vue-next";

interface Expert {
    id: number;
    slug: string;
    name: string;
    email: string;
    avatar: string | null;
    starting_package_price: number | string | null;
    active_package_count: number;
    status: string;
    is_trusted: boolean;
    total_appointments: number;
    rating: number | null;
    skills: string[];
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    experts: {
        data: Expert[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        status: string | null;
        search: string | null;
    };
    stats: {
        total: number;
        pending: number;
        active: number;
        suspended: number;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const statusFilter = ref(props.filters.status || "");

const applyFilters = () => {
    router.get(
        route("admin.experts.index"),
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true },
    );
};

const getStatusBadge = (status: string) => {
    const badges: Record<string, string> = {
        pending: "bg-warning/10 text-warning border border-warning/20",
        approved: "bg-success/10 text-success border border-success/20",
        rejected: "bg-outline-variant/30 text-on-surface-variant border border-outline-variant/40",
        suspended: "bg-error/10 text-error border border-error/20",
    };
    return badges[status] || "bg-outline-variant/30 text-on-surface-variant border border-outline-variant/40";
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        pending: "Menunggu",
        approved: "Disetujui",
        rejected: "Ditolak",
        suspended: "Disuspend",
    };
    return labels[status] || status;
};

const formatPrice = (price: number | string) => {
    const numericPrice = typeof price === "string" ? Number.parseFloat(price) : price;

    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(numericPrice);
};
</script>

<template>
    <Head title="Kelola Experts" />

    <AdminLayout>
        <div class="py-6">
            <div class="space-y-6">
                <!-- Header -->
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                        Kelola Experts
                    </h1>
                    <p class="mt-1 text-sm text-on-surface-variant">
                        Review dan kelola expert yang terdaftar di platform
                    </p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">Total Expert</p>
                            <p class="mt-1 text-2xl font-semibold text-on-surface">{{ stats.total }}</p>
                        </div>
                        <div class="rounded-lg bg-primary/10 p-3 text-primary">
                            <Users class="h-6 w-6" />
                        </div>
                    </div>
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">Menunggu Review</p>
                            <p class="mt-1 text-2xl font-semibold text-warning">{{ stats.pending }}</p>
                        </div>
                        <div class="rounded-lg bg-warning/10 p-3 text-warning">
                            <Clock class="h-6 w-6" />
                        </div>
                    </div>
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">Aktif</p>
                            <p class="mt-1 text-2xl font-semibold text-success">{{ stats.active }}</p>
                        </div>
                        <div class="rounded-lg bg-success/10 p-3 text-success">
                            <UserCheck class="h-6 w-6" />
                        </div>
                    </div>
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">Disuspend</p>
                            <p class="mt-1 text-2xl font-semibold text-error">{{ stats.suspended }}</p>
                        </div>
                        <div class="rounded-lg bg-error/10 p-3 text-error">
                            <Ban class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama atau email..."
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
                            <option value="pending">Menunggu Review</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="suspended">Disuspend</option>
                        </select>
                        <div class="flex gap-2">
                            <button
                                @click="applyFilters"
                                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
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
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-outline-variant">
                            <thead class="bg-surface-container-low">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Expert
                                    </th>
                                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Skills
                                    </th>
                                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Tarif
                                    </th>
                                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Terdaftar
                                    </th>
                                    <th class="px-6 py-3.5 text-right text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant bg-surface-container-lowest">
                                <tr
                                    v-for="expert in experts.data"
                                    :key="expert.id"
                                    class="transition-colors hover:bg-surface-container-low/50"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full border border-outline-variant bg-surface-container-low overflow-hidden flex items-center justify-center font-bold text-on-surface-variant">
                                                <img
                                                    v-if="expert.avatar"
                                                    :src="expert.avatar"
                                                    class="w-full h-full object-cover"
                                                />
                                                <span v-else>
                                                    {{ expert.name.charAt(0).toUpperCase() }}
                                                </span>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-on-surface">
                                                    {{ expert.name }}
                                                </p>
                                                <p class="text-sm text-on-surface-variant">
                                                    {{ expert.email }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            <span
                                                v-for="skill in expert.skills"
                                                :key="skill"
                                                class="inline-flex items-center rounded-md bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary"
                                            >
                                                {{ skill }}
                                            </span>
                                            <span
                                                v-if="!expert.skills || expert.skills.length === 0"
                                                class="text-xs text-on-surface-variant italic"
                                            >
                                                Belum ada keahlian
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-on-surface">
                                        <div class="font-medium">
                                            {{
                                                expert.starting_package_price
                                                    ? formatPrice(expert.starting_package_price)
                                                    : "-"
                                            }}
                                        </div>
                                        <div class="text-xs text-on-surface-variant">
                                            {{ expert.active_package_count }} paket aktif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            :class="getStatusBadge(expert.status)"
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        >
                                            {{ getStatusLabel(expert.status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-on-surface-variant">
                                        {{ expert.created_at }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link
                                            :href="route('admin.experts.show', expert.id)"
                                            class="inline-flex items-center gap-1 text-primary hover:text-tertiary transition-colors"
                                        >
                                            Detail
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="experts.data.length === 0"
                        class="text-center py-12 text-on-surface-variant"
                    >
                        Tidak ada expert ditemukan
                    </div>

                    <!-- Pagination -->
                    <DataTablePagination
                        v-if="experts.last_page > 1"
                        :current-page="experts.current_page"
                        :last-page="experts.last_page"
                        :per-page="experts.per_page"
                        :total="experts.total"
                        :previous-page-url="experts.prev_page_url"
                        :next-page-url="experts.next_page_url"
                        item-label="expert"
                        class="border-t border-outline-variant bg-surface-container-lowest"
                    />
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
