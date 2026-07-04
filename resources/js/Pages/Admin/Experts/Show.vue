<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import {
  ArrowLeft,
  Award,
  BookOpen,
  Briefcase,
  Calendar,
  Check,
  Clock,
  Globe,
  MessageSquare,
  Package,
  RefreshCw,
  ShieldAlert,
  Star,
  TrendingUp,
  User,
  X,
} from "lucide-vue-next";
import type { PageProps } from "@/types";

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
        description?: string;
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
const page = usePage<PageProps>();

const rejectForm = useForm({ reason: "" });
const suspendForm = useForm({ reason: "" });
const isSuperAdmin = computed(() => page.props.auth.user?.roles.includes("admin") ?? false);
const hasPermission = (permission: string): boolean => (
    isSuperAdmin.value || (page.props.auth.user?.permissions.includes(permission) ?? false)
);
const canVerifyExperts = computed(() => hasPermission("experts.verify"));
const canUpdateExperts = computed(() => hasPermission("experts.update"));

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
        pending: "Menunggu Review",
        approved: "Disetujui",
        rejected: "Ditolak",
        suspended: "Disuspend",
    };
    return labels[status] || status;
};
</script>

<template>
    <Head :title="`Expert: ${expert.user.name}`" />

    <AdminLayout>
        <div class="py-6">
            <div class="space-y-6">
                <!-- Back Link -->
                <div>
                    <Link
                        :href="route('admin.experts.index')"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-on-surface-variant hover:text-primary transition-colors"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        Kembali ke daftar expert
                    </Link>
                </div>

                <!-- Header Card -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                    <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-full border border-outline-variant bg-surface-container-low overflow-hidden flex items-center justify-center font-bold text-2xl text-on-surface-variant">
                                <img
                                    v-if="expert.user.avatar"
                                    :src="expert.user.avatar"
                                    class="w-full h-full object-cover"
                                />
                                <span v-else>
                                    {{ expert.user.name.charAt(0).toUpperCase() }}
                                </span>
                            </div>
                            <div>
                                <h1 class="text-xl font-bold text-on-surface">
                                    {{ expert.user.name }}
                                </h1>
                                <p class="text-sm text-on-surface-variant">
                                    {{ expert.user.email }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span
                                        :class="getStatusBadge(expert.status)"
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                    >
                                        {{ getStatusLabel(expert.status) }}
                                    </span>
                                    <span
                                        v-if="expert.is_trusted"
                                        class="inline-flex items-center gap-1 rounded bg-success/10 px-2 py-0.5 text-xs font-bold text-success"
                                    >
                                        <Check class="h-3 w-3" />
                                        Terverifikasi
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap gap-2 md:justify-end">
                            <button
                                v-if="expert.status === 'pending' && canVerifyExperts"
                                @click="approve"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-success px-4 py-2.5 text-sm font-semibold text-on-success shadow-modern-sm transition-colors hover:bg-success/90"
                            >
                                <Check class="h-4 w-4" />
                                Setujui
                            </button>
                            <button
                                v-if="expert.status === 'pending' && canVerifyExperts"
                                @click="showRejectModal = true"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-error px-4 py-2.5 text-sm font-semibold text-on-error shadow-modern-sm transition-colors hover:bg-error/90"
                            >
                                <X class="h-4 w-4" />
                                Tolak
                            </button>
                            <button
                                v-if="expert.status === 'approved' && canUpdateExperts"
                                @click="showSuspendModal = true"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-warning px-4 py-2.5 text-sm font-semibold text-on-warning shadow-modern-sm transition-colors hover:bg-warning/90"
                            >
                                <ShieldAlert class="h-4 w-4" />
                                Suspend
                            </button>
                            <button
                                v-if="(expert.status === 'suspended' || expert.status === 'rejected') && canUpdateExperts"
                                @click="reactivate"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
                            >
                                <RefreshCw class="h-4 w-4" />
                                Aktifkan Kembali
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Professional Info -->
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                        <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                            <Briefcase class="h-5 w-5 text-primary" />
                            <h2 class="font-bold text-on-surface">Info Profesional</h2>
                        </div>
                        <dl class="space-y-4 text-sm">
                            <div class="flex items-start justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Award class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Pengalaman Kerja</span>
                                </dt>
                                <dd class="font-semibold text-on-surface text-right">{{ expert.years_of_experience }} tahun</dd>
                            </div>
                            <div class="flex items-start justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <BookOpen class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Pendidikan terakhir</span>
                                </dt>
                                <dd class="font-semibold text-on-surface text-right">{{ expert.education || "-" }}</dd>
                            </div>
                            <div class="flex items-start justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Globe class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Bahasa dikuasai</span>
                                </dt>
                                <dd class="font-semibold text-on-surface text-right">
                                    {{ (expert.languages || []).join(", ") || "-" }}
                                </dd>
                            </div>
                            <div class="flex items-start justify-between border-t border-outline-variant/60 pt-3">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Package class="h-4 w-4 text-primary shrink-0" />
                                    <span>Paket Konsultasi</span>
                                </dt>
                                <dd class="text-right">
                                    <span class="font-bold text-primary block">
                                        {{
                                            expert.starting_package_price
                                                ? `Mulai ${formatPrice(expert.starting_package_price)}`
                                                : "Belum tersedia"
                                        }}
                                    </span>
                                    <span class="text-xs text-on-surface-variant">
                                        {{ expert.active_package_count }} paket aktif
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Platform Stats -->
                    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                        <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                            <TrendingUp class="h-5 w-5 text-primary" />
                            <h2 class="font-bold text-on-surface">Statistik Platform</h2>
                        </div>
                        <dl class="space-y-4 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Star class="h-4 w-4 text-warning shrink-0" />
                                    <span>Rating Rata-rata</span>
                                </dt>
                                <dd class="font-semibold text-on-surface">
                                    <span v-if="expert.rating !== null && expert.rating !== undefined" class="flex items-center gap-1">
                                        <Star class="h-4 w-4 fill-warning text-warning" />
                                        <span>{{ typeof expert.rating === 'string' ? parseFloat(expert.rating).toFixed(1) : expert.rating.toFixed(1) }}</span>
                                    </span>
                                    <span v-else class="text-on-surface-variant">-</span>
                                </dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <MessageSquare class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Total Ulasan</span>
                                </dt>
                                <dd class="font-semibold text-on-surface">{{ expert.total_reviews }} ulasan</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Briefcase class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Total Konsultasi</span>
                                </dt>
                                <dd class="font-semibold text-on-surface">{{ expert.total_appointments }} sesi</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-outline-variant/60 pt-3">
                                <dt class="text-on-surface-variant flex items-center gap-2">
                                    <Calendar class="h-4 w-4 text-on-surface-variant shrink-0" />
                                    <span>Terdaftar Sejak</span>
                                </dt>
                                <dd class="font-semibold text-on-surface">{{ expert.created_at }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Bio -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <User class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Bio Singkat</h2>
                    </div>
                    <p class="text-sm text-on-surface-variant whitespace-pre-line leading-relaxed">
                        {{ expert.bio || "Expert belum mengisi deskripsi biografi singkat." }}
                    </p>
                </div>

                <!-- Keahlian (Skills) -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <Award class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Keahlian Utama</h2>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="skill in expert.skills || []"
                            :key="skill"
                            class="inline-flex items-center rounded-md bg-primary/10 px-3 py-1 text-sm font-semibold text-primary"
                        >
                            {{ skill }}
                        </span>
                        <span
                            v-if="!expert.skills || expert.skills.length === 0"
                            class="text-sm text-on-surface-variant italic"
                        >
                            Belum ada keahlian yang tercantum.
                        </span>
                    </div>
                </div>

                <!-- Packages List (Tiers) -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <Package class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Paket Layanan</h2>
                    </div>
                    <div v-if="expert.packages && expert.packages.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="pkg in expert.packages"
                            :key="pkg.id"
                            class="rounded-lg border border-outline-variant bg-surface-container-low p-4 flex flex-col justify-between"
                        >
                            <div>
                                <h3 class="font-bold text-on-surface text-sm">{{ pkg.name }}</h3>
                                <p class="text-xs text-on-surface-variant mt-1 line-clamp-2">
                                    {{ pkg.description || "Tidak ada deskripsi paket." }}
                                </p>
                            </div>
                            <div class="mt-4 border-t border-outline-variant/60 pt-3 flex items-baseline justify-between">
                                <span class="text-xs text-on-surface-variant">Harga</span>
                                <span class="font-bold text-primary text-sm">{{ formatPrice(pkg.price) }}</span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-sm text-on-surface-variant italic text-center py-4">
                        Tidak ada paket layanan aktif yang terdaftar.
                    </div>
                </div>

                <!-- Jadwal (Availability) -->
                <div
                    v-if="expert.availability && expert.availability.length > 0"
                    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm"
                >
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <Calendar class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Jadwal Ketersediaan</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                        <div
                            v-for="slot in expert.availability"
                            :key="slot.day"
                            :class="
                                slot.is_available
                                    ? 'bg-success/5 border-success/30 text-success'
                                    : 'bg-surface-container-low border-outline-variant text-on-surface-variant'
                            "
                            class="p-3 rounded-lg border text-center flex flex-col justify-between min-h-20"
                        >
                            <p class="text-xs font-bold uppercase tracking-wider">
                                {{ slot.day }}
                            </p>
                            <div class="mt-2">
                                <p
                                    v-if="slot.is_available"
                                    class="text-xs font-semibold"
                                >
                                    {{ slot.start }} - {{ slot.end }}
                                </p>
                                <p v-else class="text-xs opacity-75">
                                    Libur
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Certifications -->
                <div
                    v-if="expert.certifications && expert.certifications.length > 0"
                    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm"
                >
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <Award class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Sertifikasi</h2>
                    </div>
                    <ul class="space-y-2.5 text-sm text-on-surface-variant list-none pl-0">
                        <li v-for="cert in expert.certifications" :key="cert" class="flex items-start gap-2.5">
                            <span class="inline-flex h-2 w-2 rounded-full bg-primary shrink-0 mt-1.5"></span>
                            <span>{{ cert }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Reviews Section -->
                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                    <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
                        <MessageSquare class="h-5 w-5 text-primary" />
                        <h2 class="font-bold text-on-surface">Ulasan Klien Terbaru</h2>
                    </div>
                    <div v-if="recent_reviews && recent_reviews.length > 0" class="space-y-4">
                        <div
                            v-for="(review, index) in recent_reviews"
                            :key="index"
                            class="border-b border-outline-variant/60 pb-4 last:border-0 last:pb-0"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <div class="font-semibold text-on-surface text-sm">
                                    {{ review.user_name }}
                                </div>
                                <div class="text-xs text-on-surface-variant">
                                    {{ review.created_at }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1 mt-1 text-warning">
                                <Star
                                    v-for="n in 5"
                                    :key="n"
                                    :class="[
                                        n <= review.rating ? 'fill-warning text-warning' : 'text-outline-variant',
                                        'h-3.5 w-3.5'
                                    ]"
                                />
                            </div>
                            <p class="text-sm text-on-surface-variant mt-2 leading-relaxed italic">
                                "{{ review.comment }}"
                            </p>
                        </div>
                    </div>
                    <div v-else class="text-sm text-on-surface-variant italic text-center py-4">
                        Belum ada ulasan konsultasi yang diterima.
                    </div>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <div
            v-if="showRejectModal"
            class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 animate-in fade-in duration-200"
        >
            <div class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 w-full max-w-md shadow-modern-lg animate-in zoom-in-95 duration-200">
                <h3 class="text-lg font-bold text-on-surface mb-2">Tolak Expert</h3>
                <p class="text-sm text-on-surface-variant mb-4">Berikan alasan mengapa pendaftaran expert ini ditolak.</p>
                <textarea
                    v-model="rejectForm.reason"
                    rows="4"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low p-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Contoh: Dokumen sertifikasi tidak valid atau profil kurang lengkap..."
                ></textarea>
                <p
                    v-if="rejectForm.errors.reason"
                    class="text-error text-sm mt-1"
                >
                    {{ rejectForm.errors.reason }}
                </p>
                <div class="flex justify-end gap-3 mt-5">
                    <button
                        @click="showRejectModal = false"
                        class="inline-flex items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                    >
                        Batal
                    </button>
                    <button
                        @click="reject"
                        :disabled="rejectForm.processing"
                        class="inline-flex items-center justify-center rounded-lg bg-error px-4 py-2 text-sm font-semibold text-on-error shadow-modern-sm transition-colors hover:bg-error/90 disabled:opacity-50"
                    >
                        Tolak
                    </button>
                </div>
            </div>
        </div>

        <!-- Suspend Modal -->
        <div
            v-if="showSuspendModal"
            class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 animate-in fade-in duration-200"
        >
            <div class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 w-full max-w-md shadow-modern-lg animate-in zoom-in-95 duration-200">
                <h3 class="text-lg font-bold text-on-surface mb-2">Suspend Expert</h3>
                <p class="text-sm text-on-surface-variant mb-4">Berikan alasan mengapa expert ini ditangguhkan sementara.</p>
                <textarea
                    v-model="suspendForm.reason"
                    rows="4"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low p-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Contoh: Terjadi pelanggaran syarat ketentuan layanan atau laporan spam..."
                ></textarea>
                <p
                    v-if="suspendForm.errors.reason"
                    class="text-error text-sm mt-1"
                >
                    {{ suspendForm.errors.reason }}
                </p>
                <div class="flex justify-end gap-3 mt-5">
                    <button
                        @click="showSuspendModal = false"
                        class="inline-flex items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                    >
                        Batal
                    </button>
                    <button
                        @click="suspend"
                        :disabled="suspendForm.processing"
                        class="inline-flex items-center justify-center rounded-lg bg-warning px-4 py-2 text-sm font-semibold text-on-warning shadow-modern-sm transition-colors hover:bg-warning/90 disabled:opacity-50"
                    >
                        Suspend
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
