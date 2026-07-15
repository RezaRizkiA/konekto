<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import {
  Layers,
  Package,
  Plus,
  ShieldCheck,
  Sparkles,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { ConsultationPackage } from "@/types/expert";
import type { PageProps, User } from "@/types";

import PackageCard from "./Partials/PackageCard.vue";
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

watch([isModalOpen, isDeleteModalOpen], ([modal, del]) => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = modal || del ? "hidden" : "";
  }
});

const activePackagesCount = computed<number>(
  () => props.packages.filter((pkg) => pkg.isActive ?? true).length,
);

const popularPackageName = computed<string | null>(() => {
  const pop = props.packages.find((pkg) => pkg.isPopular ?? pkg.popular);
  return pop ? pop.name : null;
});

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
        <PackageCard
          v-for="pkg in props.packages"
          :key="pkg.id"
          :package-item="pkg"
          :is-toggling="togglingId === pkg.id"
          @edit="openEditModal"
          @delete="confirmDelete"
          @toggle-active="toggleActive"
        />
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
  </DashboardShell>
</template>
