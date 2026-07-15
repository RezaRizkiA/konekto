<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import {
  Layers,
  Package,
  Plus,
  ShieldCheck,
  Sparkles,
  Search,
  Trash2,
  Edit2,
  Check,
  Eye,
  EyeOff,
  SlidersHorizontal,
  Loader2,
  AlertTriangle,
  HelpCircle,
  HelpCircle as QuestionIcon
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { ConsultationPackage } from "@/types/expert";
import type { PageProps, User } from "@/types";

import PackageFormModal from "./Partials/PackageFormModal.vue";
import DeleteConfirmModal from "./Partials/DeleteConfirmModal.vue";

const props = defineProps<{
  packages: ConsultationPackage[];
  subcategories: Array<{ id: number; name: string }>;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

// Modal state
const isModalOpen = ref<boolean>(false);
const isEditing = ref<boolean>(false);
const editingPackageItem = ref<ConsultationPackage | null>(null);

// Delete confirm modal state
const isDeleteModalOpen = ref<boolean>(false);
const packageToDelete = ref<ConsultationPackage | null>(null);
const isDeleting = ref<boolean>(false);

// Toggling active state tracker per package id
const togglingId = ref<number | null>(null);

// Search and filter state
const searchQuery = ref<string>("");
const selectedSubcategoryFilter = ref<number | string>("all");

// Checkbox selections state
const selectedIds = ref<number[]>([]);
const isBulkProcessing = ref<boolean>(false);
const showBulkDeleteModal = ref<boolean>(false);

watch([isModalOpen, isDeleteModalOpen, showBulkDeleteModal], ([modal, del, bulkDel]) => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = modal || del || bulkDel ? "hidden" : "";
  }
});

const activePackagesCount = computed<number>(
  () => props.packages.filter((pkg) => pkg.isActive ?? true).length,
);

const popularPackageName = computed<string | null>(() => {
  const pop = props.packages.find((pkg) => pkg.isPopular ?? pkg.popular);
  return pop ? pop.name : null;
});

// Computed filtered packages list
const filteredPackagesList = computed(() => {
  return props.packages.filter((pkg) => {
    const matchesSearch =
      pkg.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      (pkg.description && pkg.description.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
      (pkg.subtitle && pkg.subtitle.toLowerCase().includes(searchQuery.value.toLowerCase()));
    
    const matchesSubcategory =
      selectedSubcategoryFilter.value === "all" ||
      pkg.subcategoryId === Number(selectedSubcategoryFilter.value);

    return matchesSearch && matchesSubcategory;
  });
});

// Selection helpers
const toggleSelectAll = (event: Event) => {
  const checked = (event.target as HTMLInputElement).checked;
  if (checked) {
    selectedIds.value = filteredPackagesList.value.map((pkg) => pkg.id);
  } else {
    selectedIds.value = [];
  }
};

const isAllSelected = computed(() => {
  if (filteredPackagesList.value.length === 0) return false;
  return selectedIds.value.length === filteredPackagesList.value.length;
});

const isSomeSelected = computed(() => {
  return selectedIds.value.length > 0 && selectedIds.value.length < filteredPackagesList.value.length;
});

const toggleSelectRow = (id: number) => {
  const idx = selectedIds.value.indexOf(id);
  if (idx === -1) {
    selectedIds.value.push(id);
  } else {
    selectedIds.value.splice(idx, 1);
  }
};

// Bulk Actions
const triggerBulkAction = (action: "activate" | "deactivate" | "delete") => {
  if (selectedIds.value.length === 0) return;
  if (action === "delete") {
    showBulkDeleteModal.value = true;
    return;
  }
  executeBulkAction(action);
};

const executeBulkAction = (action: "activate" | "deactivate" | "delete") => {
  isBulkProcessing.value = true;
  router.post(
    route("expert.packages.bulk"),
    {
      ids: selectedIds.value,
      action: action,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        selectedIds.value = [];
        showBulkDeleteModal.value = false;
      },
      onFinish: () => {
        isBulkProcessing.value = false;
      },
    },
  );
};

const openCreateModal = (): void => {
  isEditing.value = false;
  editingPackageItem.value = null;
  isModalOpen.value = true;
};

const openEditModal = (pkg: ConsultationPackage): void => {
  isEditing.value = true;
  editingPackageItem.value = pkg;
  isModalOpen.value = true;
};

const closeModal = (): void => {
  isModalOpen.value = false;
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

const formatPrice = (price: number): string => {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(price);
};

const getTierBadgeColor = (tier?: string | null): string => {
  switch (tier?.toLowerCase()) {
    case "basic":
      return "bg-blue-500/10 text-blue-700 dark:text-blue-400 border-blue-500/20";
    case "standard":
      return "bg-purple-500/10 text-purple-700 dark:text-purple-400 border-purple-500/20";
    case "advanced":
      return "bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20";
    case "custom":
      return "bg-orange-500/10 text-orange-700 dark:text-orange-400 border-orange-500/20";
    default:
      return "bg-surface-container-high text-on-surface-variant border-outline-variant";
  }
};
</script>

<template>
  <Head title="Manajemen Paket Layanan" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-6">
      <!-- Page header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            Manajemen Layanan
          </p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
            Paket Konsultasi
          </h1>
          <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-on-surface-variant">
            Kelola penawaran paket konsultasi Anda dengan sistem list premium. Anda dapat memfilter berdasarkan subkategori, mengedit detail kuesioner, atau melakukan aksi massal.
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
        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
            <Package class="h-5 w-5" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Total Paket</p>
            <p class="mt-0.5 text-xl font-bold text-on-surface">{{ props.packages.length }}</p>
          </div>
        </div>

        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600">
            <ShieldCheck class="h-5 w-5" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Paket Tampil/Aktif</p>
            <p class="mt-0.5 text-xl font-bold text-on-surface">{{ activePackagesCount }}</p>
          </div>
        </div>

        <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600">
            <Sparkles class="h-5 w-5" />
          </div>
          <div>
            <p class="text-xs font-medium text-on-surface-variant">Paket Populer</p>
            <p class="mt-0.5 text-sm font-bold text-on-surface truncate max-w-[180px]">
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

      <div v-else class="space-y-4">
        <!-- Filters & Bulk Actions Bar -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
          <!-- Search & Filter by Subcategory -->
          <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
            <!-- Search input -->
            <div class="relative flex-1 max-w-md">
              <span class="absolute inset-y-0 left-3 flex items-center text-on-surface-variant/50">
                <Search class="h-4 w-4" />
              </span>
              <input
                v-model="searchQuery"
                type="text"
                class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-9 pr-4 py-2 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                placeholder="Cari nama paket, deskripsi..." />
            </div>

            <!-- Subcategory dropdown filter -->
            <div class="relative">
              <select
                v-model="selectedSubcategoryFilter"
                class="block rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors pr-10">
                <option value="all">Semua Keahlian / Subkategori</option>
                <option v-for="sc in props.subcategories" :key="sc.id" :value="sc.id">
                  {{ sc.name }}
                </option>
              </select>
            </div>
          </div>

          <!-- Bulk Operations Block -->
          <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="scale-95 opacity-0"
            enter-to-class="scale-100 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="scale-100 opacity-100"
            leave-to-class="scale-95 opacity-0">
            <div v-if="selectedIds.length > 0" class="flex items-center gap-2 bg-primary/5 px-3 py-1.5 rounded-xl border border-primary/20 shrink-0">
              <span class="text-xs font-bold text-primary mr-1">
                {{ selectedIds.length }} Terpilih
              </span>
              
              <button
                type="button"
                :disabled="isBulkProcessing"
                class="inline-flex h-8 items-center justify-center rounded-lg bg-surface-container-lowest px-3 text-xs font-semibold text-on-surface border border-outline-variant hover:bg-surface-container-low transition-colors disabled:opacity-50"
                @click="triggerBulkAction('activate')">
                Aktifkan
              </button>
              
              <button
                type="button"
                :disabled="isBulkProcessing"
                class="inline-flex h-8 items-center justify-center rounded-lg bg-surface-container-lowest px-3 text-xs font-semibold text-on-surface border border-outline-variant hover:bg-surface-container-low transition-colors disabled:opacity-50"
                @click="triggerBulkAction('deactivate')">
                Nonaktifkan
              </button>

              <button
                type="button"
                :disabled="isBulkProcessing"
                class="inline-flex h-8 items-center justify-center rounded-lg bg-error-container px-3 text-xs font-semibold text-on-error-container hover:bg-error-container/80 transition-colors disabled:opacity-50"
                @click="triggerBulkAction('delete')">
                <Trash2 class="h-3.5 w-3.5 mr-1" />
                Hapus
              </button>
            </div>
          </Transition>
        </div>

        <!-- Premium List Table -->
        <div class="overflow-x-auto rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
          <table class="w-full text-left border-collapse text-sm">
            <thead>
              <tr class="border-b border-outline-variant bg-surface-container-low/40 text-on-surface-variant font-bold text-xs uppercase tracking-wider">
                <!-- Checkbox Column -->
                <th class="py-4 px-4 w-12 text-center">
                  <input
                    type="checkbox"
                    :checked="isAllSelected"
                    :indeterminate="isSomeSelected"
                    class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary cursor-pointer"
                    @change="toggleSelectAll" />
                </th>
                <th class="py-4 px-4">Tier / Paket</th>
                <th class="py-4 px-4">Subkategori</th>
                <th class="py-4 px-4">Durasi & Harga</th>
                <th class="py-4 px-4 text-center">Kuesioner</th>
                <th class="py-4 px-4 text-center w-24">Status</th>
                <th class="py-4 px-4 text-center w-28">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/60">
              <tr
                v-for="pkg in filteredPackagesList"
                :key="pkg.id"
                class="hover:bg-surface-container-low/20 transition-colors"
                :class="{ 'bg-primary/5 hover:bg-primary/10': selectedIds.includes(pkg.id) }">
                
                <!-- Checkbox -->
                <td class="py-4 px-4 text-center">
                  <input
                    type="checkbox"
                    :checked="selectedIds.includes(pkg.id)"
                    class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary cursor-pointer"
                    @change="toggleSelectRow(pkg.id)" />
                </td>

                <!-- Package Tier & Name -->
                <td class="py-4 px-4">
                  <div class="flex items-center gap-2">
                    <span
                      class="inline-flex items-center rounded-lg px-2 py-0.5 text-[10px] font-bold border uppercase tracking-wider shrink-0"
                      :class="getTierBadgeColor(pkg.tier)">
                      {{ pkg.tier }}
                    </span>
                    <span v-if="pkg.isPopular || pkg.popular" class="inline-flex items-center text-amber-500" title="Paket Populer">
                      <Sparkles class="h-3.5 w-3.5 fill-current" />
                    </span>
                  </div>
                  <div class="font-bold text-on-surface mt-1.5">{{ pkg.name }}</div>
                  <div v-if="pkg.subtitle" class="text-xs text-on-surface-variant mt-0.5 line-clamp-1 max-w-sm">
                    {{ pkg.subtitle }}
                  </div>
                </td>

                <!-- Subcategory -->
                <td class="py-4 px-4">
                  <div class="inline-flex items-center rounded-lg bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant border border-outline-variant/40">
                    {{ pkg.subcategoryName || 'Tanpa Subkategori' }}
                  </div>
                </td>

                <!-- Duration & Price -->
                <td class="py-4 px-4">
                  <div class="font-bold text-on-surface text-sm">{{ formatPrice(pkg.price) }}</div>
                  <div class="text-xs text-on-surface-variant mt-1">
                    {{ pkg.durationMinutes }} Menit
                    <span v-if="pkg.revisionsCount" class="mx-1">•</span>
                    <span v-if="pkg.revisionsCount">{{ pkg.revisionsCount }}x revisi</span>
                  </div>
                </td>

                <!-- Questionnaire -->
                <td class="py-4 px-4 text-center">
                  <div class="inline-flex flex-col items-center">
                    <span
                      v-if="pkg.preConsultationQuestions && pkg.preConsultationQuestions.length > 0"
                      class="inline-flex items-center justify-center rounded-full bg-purple-500/15 text-purple-700 dark:text-purple-400 px-2.5 py-0.5 text-xs font-black border border-purple-500/20"
                      :title="pkg.preConsultationQuestions.join('\n')">
                      {{ pkg.preConsultationQuestions.length }} Qs
                    </span>
                    <span v-else class="text-xs text-on-surface-variant/40 font-medium">
                      Tidak ada
                    </span>
                  </div>
                </td>

                <!-- Status (Active / Inactive Toggle) -->
                <td class="py-4 px-4 text-center">
                  <button
                    type="button"
                    :disabled="togglingId === pkg.id"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-1 focus:ring-primary disabled:opacity-50"
                    :class="(pkg.isActive ?? true) ? 'bg-primary' : 'bg-outline-variant'"
                    @click="toggleActive(pkg)">
                    <span
                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out flex items-center justify-center"
                      :class="(pkg.isActive ?? true) ? 'translate-x-5' : 'translate-x-0'">
                      <Loader2 v-if="togglingId === pkg.id" class="h-3 w-3 animate-spin text-primary" />
                    </span>
                  </button>
                </td>

                <!-- Row Actions -->
                <td class="py-4 px-4 text-center">
                  <div class="inline-flex items-center justify-center gap-1.5">
                    <button
                      type="button"
                      class="flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors"
                      title="Edit Paket"
                      @click="openEditModal(pkg)">
                      <Edit2 class="h-3.5 w-3.5" />
                    </button>
                    
                    <button
                      type="button"
                      class="flex h-8 w-8 items-center justify-center rounded-lg border border-error/25 bg-surface-container-lowest text-error hover:bg-error/10 transition-colors"
                      title="Hapus Paket"
                      @click="confirmDelete(pkg)">
                      <Trash2 class="h-3.5 w-3.5" />
                    </button>
                  </div>
                </td>
              </tr>

              <!-- Filtered Empty State -->
              <tr v-if="filteredPackagesList.length === 0">
                <td colspan="7" class="py-12 text-center text-on-surface-variant">
                  <div class="flex flex-col items-center justify-center">
                    <Search class="h-8 w-8 text-on-surface-variant/30 mb-2" />
                    <p class="text-sm font-semibold">Tidak ada paket yang cocok dengan filter pencarian.</p>
                    <p class="text-xs text-on-surface-variant/60 mt-1">Coba bersihkan kata kunci pencarian atau ganti filter subkategori.</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <PackageFormModal
      :is-open="isModalOpen"
      :is-editing="isEditing"
      :package-item="editingPackageItem"
      :packages-count="props.packages.length"
      :subcategories="props.subcategories"
      @close="closeModal"
    />

    <!-- Delete Confirmation Modal -->
    <DeleteConfirmModal
      :is-open="isDeleteModalOpen"
      :package-item="packageToDelete"
      :is-deleting="isDeleting"
      @close="closeDeleteModal"
      @confirm="executeDelete"
    />

    <!-- Bulk Delete Confirmation Modal -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div v-if="showBulkDeleteModal" class="fixed inset-0 z-100 flex items-center justify-center p-4">
          <!-- Backdrop -->
          <div
            class="absolute inset-0 bg-on-surface/40 dark:bg-black/60 backdrop-blur-sm transition-opacity"
            @click="showBulkDeleteModal = false"></div>

          <!-- Container -->
          <div class="relative w-full max-w-md transform overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 text-center text-on-surface shadow-modern-lg transition-all space-y-5">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-error/10 text-error">
              <AlertTriangle class="h-7 w-7" />
            </div>
            <div>
              <h3 class="text-xl font-bold tracking-tight text-on-surface">Hapus Massal Paket?</h3>
              <p class="mt-2 text-sm leading-relaxed text-on-surface-variant">
                Apakah Anda yakin ingin menghapus secara massal <span class="font-black text-on-surface">{{ selectedIds.length }} paket</span> terpilih? Tindakan ini bersifat permanen dan tidak dapat dibatalkan.
              </p>
            </div>
            <div class="flex items-center justify-center gap-3 pt-2">
              <button
                type="button"
                class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
                @click="showBulkDeleteModal = false">
                Batal
              </button>
              <button
                type="button"
                :disabled="isBulkProcessing"
                class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-error px-4 text-sm font-semibold text-on-error shadow-modern-sm transition-all hover:bg-error/90 disabled:opacity-50"
                @click="executeBulkAction('delete')">
                <Loader2 v-if="isBulkProcessing" class="h-4 w-4 animate-spin text-on-error" />
                <span>Hapus Massal</span>
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </DashboardShell>
</template>
