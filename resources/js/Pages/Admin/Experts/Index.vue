<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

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

interface Props {
    experts: {
        data: Expert[];
        links: any[];
        meta: any;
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
        pending: "bg-yellow-100 text-yellow-800",
        approved: "bg-green-100 text-green-800",
        rejected: "bg-gray-100 text-gray-800",
        suspended: "bg-red-100 text-red-800",
    };
    return badges[status] || "bg-gray-100 text-gray-800";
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
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Kelola Experts
                    </h1>
                    <p class="text-sm text-gray-500">
                        Review dan kelola expert yang terdaftar di platform
                    </p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-4 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow-sm p-4">
                        <p class="text-sm text-gray-500">Total</p>
                        <p class="text-2xl font-bold">{{ stats.total }}</p>
                    </div>
                    <div class="bg-yellow-50 rounded-lg shadow-sm p-4">
                        <p class="text-sm text-yellow-700">Menunggu Review</p>
                        <p class="text-2xl font-bold text-yellow-700">
                            {{ stats.pending }}
                        </p>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow-sm p-4">
                        <p class="text-sm text-green-700">Aktif</p>
                        <p class="text-2xl font-bold text-green-700">
                            {{ stats.active }}
                        </p>
                    </div>
                    <div class="bg-red-50 rounded-lg shadow-sm p-4">
                        <p class="text-sm text-red-700">Disuspend</p>
                        <p class="text-2xl font-bold text-red-700">
                            {{ stats.suspended }}
                        </p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                    <div class="flex gap-4">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau email..."
                            class="flex-1 rounded-md border-gray-300 text-sm"
                            @keyup.enter="applyFilters"
                        />
                        <select
                            v-model="statusFilter"
                            class="rounded-md border-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu Review</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="suspended">Disuspend</option>
                        </select>
                        <button
                            @click="applyFilters"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700"
                        >
                            Filter
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                                >
                                    Expert
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                                >
                                    Skills
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                                >
                                    Tarif
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                                >
                                    Status
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                                >
                                    Terdaftar
                                </th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr
                                v-for="expert in experts.data"
                                :key="expert.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-full bg-gray-100 overflow-hidden"
                                        >
                                            <img
                                                v-if="expert.avatar"
                                                :src="expert.avatar"
                                                class="w-full h-full object-cover"
                                            />
                                            <div
                                                v-else
                                                class="w-full h-full flex items-center justify-center text-gray-400"
                                            >
                                                {{
                                                    expert.name
                                                        .charAt(0)
                                                        .toUpperCase()
                                                }}
                                            </div>
                                        </div>
                                        <div>
                                            <p
                                                class="font-medium text-gray-900"
                                            >
                                                {{ expert.name }}
                                            </p>
                                            <p class="text-sm text-gray-500">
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
                                            class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs rounded"
                                        >
                                            {{ skill }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    {{
                                        expert.starting_package_price
                                            ? formatPrice(expert.starting_package_price)
                                            : "-"
                                    }}
                                    <span class="block text-xs text-gray-500">
                                        {{ expert.active_package_count }} paket aktif
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="getStatusBadge(expert.status)"
                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                    >
                                        {{ getStatusLabel(expert.status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ expert.created_at }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <Link
                                        :href="
                                            route(
                                                'admin.experts.show',
                                                expert.id,
                                            )
                                        "
                                        class="text-indigo-600 hover:underline text-sm"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div
                        v-if="experts.data.length === 0"
                        class="text-center py-12 text-gray-500"
                    >
                        Tidak ada expert ditemukan
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
