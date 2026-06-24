<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

interface Expert {
    id: number;
    slug: string;
    user: {
        name: string;
        email: string;
        avatar: string | null;
        phone: string | null;
        email_verified: boolean;
    };
    bio: string;
    starting_package_price: number | string | null;
    active_package_count: number;
    packages: Array<{
        id: number;
        name: string;
        price: number | string;
    }>;
    years_of_experience: number;
    education: string | null;
    certifications: string[];
    languages: string[];
    status: string;
    is_trusted: boolean;
    approved_at: string | null;
    rating: number | null;
    total_reviews: number;
    total_appointments: number;
    skills: string[];
    availability: {
        day: string;
        start: string;
        end: string;
        is_available: boolean;
    }[];
    created_at: string;
}

interface Review {
    rating: number;
    comment: string;
    user_name: string;
    created_at: string;
}

const props = defineProps<{
    expert: Expert;
    recent_reviews: Review[];
}>();

const showRejectModal = ref(false);
const showSuspendModal = ref(false);

const rejectForm = useForm({ reason: "" });
const suspendForm = useForm({ reason: "" });

const approve = () => {
    if (confirm("Yakin ingin menyetujui expert ini?")) {
        useForm({}).post(route("admin.experts.approve", props.expert.id));
    }
};

const reject = () => {
    rejectForm.post(route("admin.experts.reject", props.expert.id), {
        onSuccess: () => {
            showRejectModal.value = false;
            rejectForm.reset();
        },
    });
};

const suspend = () => {
    suspendForm.post(route("admin.experts.suspend", props.expert.id), {
        onSuccess: () => {
            showSuspendModal.value = false;
            suspendForm.reset();
        },
    });
};

const reactivate = () => {
    if (confirm("Yakin ingin mengaktifkan kembali expert ini?")) {
        useForm({}).post(route("admin.experts.reactivate", props.expert.id));
    }
};

const formatPrice = (price: number | string | null) => {
    if (!price) return "-";
    const numericPrice = typeof price === "string" ? Number.parseFloat(price) : price;

    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(numericPrice);
};

const formatRating = (rating: number | string | null) => {
    if (rating === null || rating === undefined) return "-";
    const num = typeof rating === "string" ? parseFloat(rating) : rating;
    return isNaN(num) ? "-" : `⭐ ${num.toFixed(1)}`;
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
</script>

<template>
    <Head :title="`Expert: ${expert.user.name}`" />

    <AdminLayout>
        <div class="py-6">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <!-- Back -->
                <Link
                    :href="route('admin.experts.index')"
                    class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-6"
                >
                    ← Kembali ke daftar
                </Link>

                <!-- Header Card -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-4">
                            <div
                                class="w-16 h-16 rounded-full bg-gray-100 overflow-hidden"
                            >
                                <img
                                    v-if="expert.user.avatar"
                                    :src="expert.user.avatar"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    v-else
                                    class="w-full h-full flex items-center justify-center text-2xl text-gray-400"
                                >
                                    {{
                                        expert.user.name.charAt(0).toUpperCase()
                                    }}
                                </div>
                            </div>
                            <div>
                                <h1 class="text-xl font-bold text-gray-900">
                                    {{ expert.user.name }}
                                </h1>
                                <p class="text-gray-500">
                                    {{ expert.user.email }}
                                </p>
                                <div class="flex items-center gap-2 mt-1">
                                    <span
                                        :class="getStatusBadge(expert.status)"
                                        class="px-2 py-0.5 text-xs font-medium rounded-full"
                                    >
                                        {{ expert.status }}
                                    </span>
                                    <span
                                        v-if="expert.is_trusted"
                                        class="text-green-600 text-xs"
                                    >
                                        ✓ Terverifikasi
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2">
                            <button
                                v-if="expert.status === 'pending'"
                                @click="approve"
                                class="px-4 py-2 bg-green-600 text-white rounded-md text-sm hover:bg-green-700"
                            >
                                Setujui
                            </button>
                            <button
                                v-if="expert.status === 'pending'"
                                @click="showRejectModal = true"
                                class="px-4 py-2 bg-red-600 text-white rounded-md text-sm hover:bg-red-700"
                            >
                                Tolak
                            </button>
                            <button
                                v-if="expert.status === 'approved'"
                                @click="showSuspendModal = true"
                                class="px-4 py-2 bg-orange-600 text-white rounded-md text-sm hover:bg-orange-700"
                            >
                                Suspend
                            </button>
                            <button
                                v-if="
                                    expert.status === 'suspended' ||
                                    expert.status === 'rejected'
                                "
                                @click="reactivate"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700"
                            >
                                Aktifkan Kembali
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-2 gap-6 mb-6">
                    <!-- Professional Info -->
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="font-semibold text-gray-900 mb-4">
                            Info Profesional
                        </h2>
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-gray-500">Pengalaman</dt>
                                <dd>{{ expert.years_of_experience }} tahun</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Pendidikan</dt>
                                <dd>{{ expert.education || "-" }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Harga Paket</dt>
                                <dd class="font-semibold text-indigo-600">
                                    {{
                                        expert.starting_package_price
                                            ? `Mulai ${formatPrice(expert.starting_package_price)}`
                                            : "Belum tersedia"
                                    }}
                                </dd>
                                <dd class="text-xs text-gray-500">
                                    {{ expert.active_package_count }} paket aktif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Bahasa</dt>
                                <dd>
                                    {{
                                        (expert.languages || []).join(", ") ||
                                        "-"
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Stats -->
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="font-semibold text-gray-900 mb-4">
                            Statistik
                        </h2>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Rating</dt>
                                <dd>
                                    {{ formatRating(expert.rating) }}
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Total Review</dt>
                                <dd>{{ expert.total_reviews }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Total Konsultasi</dt>
                                <dd>{{ expert.total_appointments }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Terdaftar</dt>
                                <dd>{{ expert.created_at }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Bio -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="font-semibold text-gray-900 mb-3">Bio</h2>
                    <p class="text-sm text-gray-600 whitespace-pre-line">
                        {{ expert.bio }}
                    </p>
                </div>

                <!-- Skills -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="font-semibold text-gray-900 mb-3">Keahlian</h2>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="skill in expert.skills || []"
                            :key="skill"
                            class="px-3 py-1 bg-indigo-50 text-indigo-700 text-sm rounded-full"
                        >
                            {{ skill }}
                        </span>
                        <span
                            v-if="!expert.skills || expert.skills.length === 0"
                            class="text-gray-400 text-sm"
                        >
                            Belum ada keahlian
                        </span>
                    </div>
                </div>

                <!-- Availability -->
                <div
                    v-if="expert.availability && expert.availability.length > 0"
                    class="bg-white rounded-lg shadow-sm p-6 mb-6"
                >
                    <h2 class="font-semibold text-gray-900 mb-3">Jadwal</h2>
                    <div class="grid grid-cols-7 gap-2">
                        <div
                            v-for="slot in expert.availability"
                            :key="slot.day"
                            :class="
                                slot.is_available
                                    ? 'bg-green-50 border-green-200'
                                    : 'bg-gray-50 border-gray-200'
                            "
                            class="p-3 rounded-lg border text-center"
                        >
                            <p class="text-xs font-medium text-gray-700">
                                {{ slot.day }}
                            </p>
                            <p
                                v-if="slot.is_available"
                                class="text-xs text-gray-500 mt-1"
                            >
                                {{ slot.start }}-{{ slot.end }}
                            </p>
                            <p v-else class="text-xs text-gray-400 mt-1">
                                Libur
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Certifications -->
                <div
                    v-if="
                        expert.certifications &&
                        expert.certifications.length > 0
                    "
                    class="bg-white rounded-lg shadow-sm p-6 mb-6"
                >
                    <h2 class="font-semibold text-gray-900 mb-3">
                        Sertifikasi
                    </h2>
                    <ul class="list-disc list-inside text-sm text-gray-600">
                        <li v-for="cert in expert.certifications" :key="cert">
                            {{ cert }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <div
            v-if="showRejectModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold mb-4">Tolak Expert</h3>
                <textarea
                    v-model="rejectForm.reason"
                    rows="3"
                    class="w-full rounded-md border-gray-300 text-sm"
                    placeholder="Alasan penolakan..."
                ></textarea>
                <p
                    v-if="rejectForm.errors.reason"
                    class="text-red-500 text-sm mt-1"
                >
                    {{ rejectForm.errors.reason }}
                </p>
                <div class="flex justify-end gap-2 mt-4">
                    <button
                        @click="showRejectModal = false"
                        class="px-4 py-2 text-gray-600 text-sm"
                    >
                        Batal
                    </button>
                    <button
                        @click="reject"
                        :disabled="rejectForm.processing"
                        class="px-4 py-2 bg-red-600 text-white rounded-md text-sm"
                    >
                        Tolak
                    </button>
                </div>
            </div>
        </div>

        <!-- Suspend Modal -->
        <div
            v-if="showSuspendModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold mb-4">Suspend Expert</h3>
                <textarea
                    v-model="suspendForm.reason"
                    rows="3"
                    class="w-full rounded-md border-gray-300 text-sm"
                    placeholder="Alasan suspend..."
                ></textarea>
                <p
                    v-if="suspendForm.errors.reason"
                    class="text-red-500 text-sm mt-1"
                >
                    {{ suspendForm.errors.reason }}
                </p>
                <div class="flex justify-end gap-2 mt-4">
                    <button
                        @click="showSuspendModal = false"
                        class="px-4 py-2 text-gray-600 text-sm"
                    >
                        Batal
                    </button>
                    <button
                        @click="suspend"
                        :disabled="suspendForm.processing"
                        class="px-4 py-2 bg-orange-600 text-white rounded-md text-sm"
                    >
                        Suspend
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
