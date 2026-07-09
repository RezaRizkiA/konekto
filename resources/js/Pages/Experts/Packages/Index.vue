<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import {
  AlertTriangle,
  Check,
  Edit2,
  Eye,
  EyeOff,
  Layers,
  Loader2,
  Package,
  Plus,
  ShieldCheck,
  Sparkles,
  Star,
  Trash2,
  X,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { ConsultationPackage } from "@/types/expert";
import type { PageProps, User } from "@/types";

interface PackageFormState {
  name: string;
  tier: string;
  subtitle: string;
  description: string;
  duration_minutes: number | string;
  price: number | string;
  features: string[];
  is_popular: boolean;
  sort_order: number;
}

const props = defineProps<{
  packages: ConsultationPackage[];
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

// Modal state
const isModalOpen = ref<boolean>(false);
const isEditing = ref<boolean>(false);
const editingPackageId = ref<number | null>(null);
const newFeatureInput = ref<string>("");

// Delete confirm modal state
const isDeleteModalOpen = ref<boolean>(false);
const packageToDelete = ref<ConsultationPackage | null>(null);
const isDeleting = ref<boolean>(false);

// Toggling active state tracker per package id
const togglingId = ref<number | null>(null);

const form = useForm<PackageFormState>({
  name: "",
  tier: "basic",
  subtitle: "",
  description: "",
  duration_minutes: 60,
  price: "",
  features: [],
  is_popular: false,
  sort_order: 0,
});

watch([isModalOpen, isDeleteModalOpen], ([modal, del]) => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = modal || del ? "hidden" : "";
  }
});

const activePackagesCount = computed<number>(
  () => props.packages.filter((pkg) => pkg.isActive ?? pkg.popular).length,
);

const popularPackageName = computed<string | null>(() => {
  const pop = props.packages.find((pkg) => pkg.isPopular ?? pkg.popular);
  return pop ? pop.name : null;
});

const packageTiers = [
  { value: "basic", label: "Basic", color: "gray", desc: "Masalah ringan / pertanyaan spesifik" },
  { value: "standard", label: "Standard", color: "blue", desc: "Masalah sedang / butuh analisis" },
  { value: "advanced", label: "Advanced", color: "purple", desc: "Masalah kompleks / arahan mendalam" },
  { value: "custom", label: "Custom", color: "orange", desc: "Paket layanan khusus" },
];

const openCreateModal = (): void => {
  isEditing.value = false;
  editingPackageId.value = null;
  form.reset();
  form.clearErrors();
  form.tier = "basic";
  form.duration_minutes = 60;
  form.sort_order = props.packages.length + 1;
  newFeatureInput.value = "";
  isModalOpen.value = true;
};

const openEditModal = (pkg: ConsultationPackage): void => {
  isEditing.value = true;
  editingPackageId.value = pkg.id;
  form.clearErrors();
  form.name = pkg.name;
  form.tier = pkg.tier ?? pkg.key ?? pkg.difficultyLevel ?? "basic";
  form.subtitle = pkg.subtitle ?? "";
  form.description = pkg.description ?? "";
  form.duration_minutes = pkg.durationMinutes ?? 60;
  form.price = pkg.price;
  form.features = [...(pkg.features ?? [])];
  form.is_popular = pkg.isPopular ?? pkg.popular ?? false;
  form.sort_order = pkg.sortOrder ?? 0;
  newFeatureInput.value = "";
  isModalOpen.value = true;
};

const closeModal = (): void => {
  isModalOpen.value = false;
  form.reset();
  form.clearErrors();
};

const addFeature = (): void => {
  const trimmed = newFeatureInput.value.trim();
  if (trimmed) {
    form.features.push(trimmed);
    newFeatureInput.value = "";
  }
};

const removeFeature = (index: number): void => {
  form.features.splice(index, 1);
};

const submitForm = (): void => {
  if (isEditing.value && editingPackageId.value) {
    form.put(route("expert.packages.update", editingPackageId.value), {
      preserveScroll: true,
      onSuccess: () => closeModal(),
    });
  } else {
    form.post(route("expert.packages.store"), {
      preserveScroll: true,
      onSuccess: () => closeModal(),
    });
  }
};

const toggleActive = (pkg: ConsultationPackage): void => {
  togglingId.value = pkg.id;
  router.patch(
    route("expert.packages.toggle-active", pkg.id),
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        togglingId.value = null;
      },
    },
  );
};

const confirmDelete = (pkg: ConsultationPackage): void => {
  packageToDelete.value = pkg;
  isDeleteModalOpen.value = true;
};

const closeDeleteModal = (): void => {
  isDeleteModalOpen.value = false;
  packageToDelete.value = null;
};

const executeDelete = (): void => {
  if (!packageToDelete.value) return;
  isDeleting.value = true;
  router.delete(route("expert.packages.destroy", packageToDelete.value.id), {
    preserveScroll: true,
    onFinish: () => {
      isDeleting.value = false;
      closeDeleteModal();
    },
  });
};

const getBadgeColorClass = (color?: string | null): string => {
  switch (color) {
    case "blue":
      return "bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20";
    case "purple":
      return "bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20";
    case "orange":
      return "bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20";
    default:
      return "bg-surface-container-high text-on-surface-variant border-outline-variant";
  }
};
</script>

<template>
  <Head title="Paket Layanan" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-8">
      <!-- Page header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            Manajemen Layanan
          </p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
            Paket Konsultasi
          </h1>
          <p class="mt-1.5 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Atur paket layanan konsultasi yang Anda sediakan untuk klien, termasuk tingkat kesulitan, harga, dan cakupan pembahasan.
          </p>
        </div>
        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-md transition-all hover:bg-tertiary active:scale-[0.98] shrink-0"
          @click="openCreateModal">
          <Plus class="h-4 w-4" />
          <span>Tambah Paket Baru</span>
        </button>
      </div>

      <!-- Overview Stats Cards -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
            <Package class="h-6 w-6" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Total Paket</p>
            <p class="mt-0.5 text-2xl font-bold text-on-surface">{{ props.packages.length }}</p>
          </div>
        </div>

        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600">
            <ShieldCheck class="h-6 w-6" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Paket Tampil/Aktif</p>
            <p class="mt-0.5 text-2xl font-bold text-on-surface">{{ activePackagesCount }}</p>
          </div>
        </div>

        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600">
            <Sparkles class="h-6 w-6" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Paket Populer</p>
            <p class="mt-0.5 text-base font-bold text-on-surface truncate max-w-[180px]">
              {{ popularPackageName ?? "Belum ada" }}
            </p>
          </div>
        </div>
      </div>

      <!-- Empty state -->
      <div
        v-if="props.packages.length === 0"
        class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest p-12 text-center shadow-modern-sm">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-primary">
          <Layers class="h-8 w-8" />
        </div>
        <h3 class="mt-4 text-lg font-semibold text-on-surface">Belum Ada Paket Layanan</h3>
        <p class="mt-2 max-w-md text-sm text-on-surface-variant">
          Anda belum mengonfigurasi paket konsultasi. Buat paket pertama Anda agar klien dapat melihat dan membooking sesi.
        </p>
        <button
          type="button"
          class="mt-6 inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-all hover:bg-tertiary"
          @click="openCreateModal">
          <Plus class="h-4 w-4" />
          <span>Buat Paket Sekarang</span>
        </button>
      </div>

      <!-- Packages Grid -->
      <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="pkg in props.packages"
          :key="pkg.id"
          :class="[
            'group relative flex flex-col justify-between rounded-2xl border bg-surface-container-lowest p-6 shadow-modern-sm transition-all hover:shadow-modern-md',
            pkg.isPopular ?? pkg.popular
              ? 'border-primary/40 ring-1 ring-primary/20'
              : 'border-outline-variant',
            !(pkg.isActive ?? true) ? 'opacity-75 bg-surface-container-low/40' : '',
          ]">
          <div>
            <!-- Header badges + active toggle -->
            <div class="flex items-center justify-between gap-2 mb-4">
              <div class="flex flex-wrap items-center gap-1.5">
                <span
                  v-if="pkg.isPopular ?? pkg.popular"
                  class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400 border border-amber-500/30">
                  <Star class="h-3 w-3 fill-current" />
                  Populer
                </span>
                <span
                  :class="[
                    'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium uppercase',
                    getBadgeColorClass(pkg.tierColor ?? pkg.difficultyColor),
                  ]">
                  {{ pkg.tierLabel ?? pkg.tier ?? pkg.difficultyLabel ?? 'Basic' }}
                </span>
              </div>

              <!-- Toggle active button -->
              <button
                type="button"
                :title="pkg.isActive ?? true ? 'Nonaktifkan paket' : 'Aktifkan paket'"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-medium transition-colors focus:outline-none"
                :class="
                  pkg.isActive ?? true
                    ? 'text-emerald-600 bg-emerald-500/10 hover:bg-emerald-500/20'
                    : 'text-on-surface-variant bg-surface-container-high hover:bg-surface-container-highest'
                "
                :disabled="togglingId === pkg.id"
                @click="toggleActive(pkg)">
                <Loader2 v-if="togglingId === pkg.id" class="h-3.5 w-3.5 animate-spin" />
                <template v-else>
                  <Eye v-if="pkg.isActive ?? true" class="h-3.5 w-3.5" />
                  <EyeOff v-else class="h-3.5 w-3.5" />
                </template>
                <span>{{ pkg.isActive ?? true ? 'Aktif' : 'Nonaktif' }}</span>
              </button>
            </div>

            <!-- Title & Subtitle -->
            <h3 class="text-xl font-bold text-on-surface group-hover:text-primary transition-colors">
              {{ pkg.name }}
            </h3>
            <p v-if="pkg.subtitle" class="mt-1 text-xs font-medium text-on-surface-variant">
              {{ pkg.subtitle }}
            </p>

            <!-- Price & Duration -->
            <div class="mt-4 flex items-baseline justify-between">
              <div class="flex items-baseline gap-1">
                <span class="text-2xl font-extrabold text-on-surface">
                  {{ pkg.formattedPrice }}
                </span>
                <span class="text-xs text-on-surface-variant font-medium">/ sesi</span>
              </div>
              <span class="text-xs font-semibold text-primary bg-primary/10 px-2.5 py-1 rounded-lg border border-primary/20">
                {{ pkg.durationMinutes ?? 60 }} Menit
              </span>
            </div>

            <!-- Description -->
            <p v-if="pkg.description" class="mt-3 text-xs leading-5 text-on-surface-variant line-clamp-3">
              {{ pkg.description }}
            </p>

            <!-- Features -->
            <div v-if="pkg.features && pkg.features.length > 0" class="mt-5 border-t border-outline-variant/60 pt-4 space-y-2.5">
              <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Fitur Layanan:</p>
              <ul class="space-y-2">
                <li
                  v-for="(feat, idx) in pkg.features"
                  :key="idx"
                  class="flex items-start gap-2 text-xs text-on-surface">
                  <Check class="h-4 w-4 text-primary shrink-0 mt-0.5" />
                  <span>{{ feat }}</span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Card actions footer -->
          <div class="mt-6 flex items-center justify-end gap-2 border-t border-outline-variant/60 pt-4">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-medium text-on-surface transition-colors hover:bg-surface-container hover:text-primary"
              @click="openEditModal(pkg)">
              <Edit2 class="h-3.5 w-3.5" />
              <span>Edit</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-medium text-error transition-colors hover:bg-error/10"
              @click="confirmDelete(pkg)">
              <Trash2 class="h-3.5 w-3.5" />
              <span>Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="isModalOpen"
          class="fixed inset-0 z-100 flex items-center justify-center p-4 sm:p-6">
          <!-- Backdrop -->
          <div
            class="absolute inset-0 bg-on-surface/40 dark:bg-black/60 backdrop-blur-sm transition-opacity"
            @click="closeModal"></div>

          <!-- Modal Container -->
          <div
            class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-lg transition-all">
            <!-- Header Bar -->
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-6 py-5">
              <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                  <Package class="h-5 w-5" />
                </div>
                <div>
                  <h2 class="text-lg font-bold tracking-tight text-on-surface">
                    {{ isEditing ? 'Edit Paket Konsultasi' : 'Tambah Paket Konsultasi Baru' }}
                  </h2>
                  <p class="mt-0.5 text-xs text-on-surface-variant">
                    Isi rincian paket layanan konsultasi yang ingin Anda tawarkan kepada klien.
                  </p>
                </div>
              </div>
              <button
                type="button"
                aria-label="Tutup modal"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface"
                @click="closeModal">
                <X class="h-5 w-5" />
              </button>
            </div>

            <!-- Scrollable Form Content -->
            <form id="package-form" class="flex-1 overflow-y-auto p-6 space-y-6" @submit.prevent="submitForm">
              <!-- Grid 2 Columns for Basic Info -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <!-- Package Name -->
                <div>
                  <label for="pkg_name" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Nama Paket <span class="text-error">*</span>
                  </label>
                  <input
                    id="pkg_name"
                    v-model="form.name"
                    type="text"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Contoh: Basic Strategy Review"
                    required />
                  <InputError :message="form.errors.name" class="mt-1" />
                </div>

                <!-- Package Tier -->
                <div>
                  <label for="pkg_tier" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Tier Paket <span class="text-error">*</span>
                  </label>
                  <select
                    id="pkg_tier"
                    v-model="form.tier"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors">
                    <option v-for="tr in packageTiers" :key="tr.value" :value="tr.value">
                      {{ tr.label }} ({{ tr.desc }})
                    </option>
                  </select>
                  <InputError :message="form.errors.tier" class="mt-1" />
                </div>

                <!-- Duration Minutes -->
                <div>
                  <label for="pkg_duration" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Durasi (Menit) <span class="text-error">*</span>
                  </label>
                  <input
                    id="pkg_duration"
                    v-model="form.duration_minutes"
                    type="number"
                    min="15"
                    step="15"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="60"
                    required />
                  <InputError :message="form.errors.duration_minutes" class="mt-1" />
                </div>

                <!-- Price -->
                <div>
                  <label for="pkg_price" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Harga (Rp) <span class="text-error">*</span>
                  </label>
                  <input
                    id="pkg_price"
                    v-model="form.price"
                    type="number"
                    min="0"
                    step="1000"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="150000"
                    required />
                  <InputError :message="form.errors.price" class="mt-1" />
                </div>
              </div>

              <!-- Subtitle -->
              <div>
                <label for="pkg_subtitle" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                  Subtitle / Ringkasan Singkat
                </label>
                <input
                  id="pkg_subtitle"
                  v-model="form.subtitle"
                  type="text"
                  class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                  placeholder="Untuk masalah ringan / pertanyaan spesifik" />
                <InputError :message="form.errors.subtitle" class="mt-1" />
              </div>

              <!-- Description -->
              <div>
                <label for="pkg_desc" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                  Deskripsi Lengkap
                </label>
                <textarea
                  id="pkg_desc"
                  v-model="form.description"
                  rows="3"
                  class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                  placeholder="Jelaskan detail apa saja yang didapatkan klien pada sesi paket ini..."></textarea>
                <InputError :message="form.errors.description" class="mt-1" />
              </div>

              <!-- Features list input -->
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                  Fitur & Cakupan Layanan
                </label>
                <div class="flex gap-2">
                  <input
                    v-model="newFeatureInput"
                    type="text"
                    class="block flex-1 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Tambah poin fitur (contoh: Review CV 30 menit)"
                    @keydown.enter.prevent="addFeature" />
                  <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:border-primary hover:text-primary"
                    @click="addFeature">
                    Tambah
                  </button>
                </div>
                <div v-if="form.features.length > 0" class="mt-3 space-y-2">
                  <div
                    v-for="(feat, idx) in form.features"
                    :key="idx"
                    class="flex items-center justify-between rounded-xl border border-outline-variant/60 bg-surface-container-low px-4 py-2.5 text-xs text-on-surface">
                    <span class="flex items-center gap-2 font-medium">
                      <Check class="h-4 w-4 text-primary shrink-0" />
                      {{ feat }}
                    </span>
                    <button
                      type="button"
                      class="rounded-lg p-1 text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors"
                      @click="removeFeature(idx)">
                      <X class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <InputError :message="form.errors.features" class="mt-1" />
              </div>

              <!-- Options: Popular & Sort Order -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 items-center rounded-xl border border-outline-variant/60 bg-surface-container-low/50 p-4">
                <label class="flex items-center gap-3 cursor-pointer select-none">
                  <input
                    v-model="form.is_popular"
                    type="checkbox"
                    class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary" />
                  <span class="text-sm font-semibold text-on-surface flex items-center gap-1.5">
                    <Sparkles class="h-4 w-4 text-amber-500" />
                    Tandai sebagai Paket Populer
                  </span>
                </label>

                <div>
                  <label for="pkg_sort" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1">
                    Urutan Tampil (Sort Order)
                  </label>
                  <input
                    id="pkg_sort"
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                </div>
              </div>
            </form>

            <!-- Footer Bar -->
            <div class="flex shrink-0 items-center justify-end gap-3 border-t border-outline-variant bg-surface-container-low px-6 py-4">
              <button
                type="button"
                class="inline-flex h-11 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
                @click="closeModal">
                Batal
              </button>
              <button
                type="submit"
                form="package-form"
                :disabled="form.processing"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary disabled:opacity-50">
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <span>{{ isEditing ? 'Simpan Perubahan' : 'Buat Paket' }}</span>
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Delete Confirmation Modal -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="isDeleteModalOpen"
          class="fixed inset-0 z-100 flex items-center justify-center p-4">
          <!-- Backdrop -->
          <div
            class="absolute inset-0 bg-on-surface/40 dark:bg-black/60 backdrop-blur-sm transition-opacity"
            @click="closeDeleteModal"></div>

          <!-- Container -->
          <div
            class="relative w-full max-w-md transform overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 text-center text-on-surface shadow-modern-lg transition-all space-y-5">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-error/10 text-error">
              <AlertTriangle class="h-7 w-7" />
            </div>
            <div>
              <h3 class="text-xl font-bold tracking-tight text-on-surface">Hapus Paket Layanan?</h3>
              <p class="mt-2 text-sm leading-relaxed text-on-surface-variant">
                Apakah Anda yakin ingin menghapus paket <span class="font-bold text-on-surface">"{{ packageToDelete?.name }}"</span>? Tindakan ini tidak dapat dibatalkan.
              </p>
            </div>
            <div class="flex items-center justify-center gap-3 pt-2">
              <button
                type="button"
                class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
                @click="closeDeleteModal">
                Batal
              </button>
              <button
                type="button"
                :disabled="isDeleting"
                class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-error px-4 text-sm font-semibold text-on-error shadow-modern-sm transition-all hover:bg-error/90 disabled:opacity-50"
                @click="executeDelete">
                <Loader2 v-if="isDeleting" class="h-4 w-4 animate-spin" />
                <span>Hapus Paket</span>
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </DashboardShell>
</template>
