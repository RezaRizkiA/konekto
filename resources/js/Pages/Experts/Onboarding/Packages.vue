<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import {
  ArrowRight,
  Layers,
  Loader2,
  LogOut,
  Package,
  Plus,
} from "lucide-vue-next";
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import type { OnboardingProgress } from "@/types/expert-onboarding";
import PackageCard from "@/Components/Expert/PackageCard.vue";
import PackageFormModal from "@/Components/Expert/PackageFormModal.vue";
import DeleteConfirmModal from "./Partials/DeleteConfirmModal.vue";

interface SubCategoryItem {
  id: number;
  name: string;
  category_id?: number;
  category_name?: string;
}

interface Props {
  progress: OnboardingProgress;
  subcategories: SubCategoryItem[];
  packages: any[];
}

const props = defineProps<Props>();
const { logout } = useLogout();

// Active tab for subcategory filtering:
// If expert has only 1 subcategory, select its ID directly so the single tab is visually active.
// If expert has multiple subcategories, default to 'all' so all packages are visible.
const activeSubcategoryId = ref<number | "all">(
  props.subcategories.length === 1 ? props.subcategories[0].id : "all"
);

const validationError = ref<string>("");

// Modal State
const isModalOpen = ref<boolean>(false);
const isEditing = ref<boolean>(false);
const packageToEdit = ref<any | null>(null);

// Delete confirm modal state
const isDeleteModalOpen = ref<boolean>(false);
const packageToDelete = ref<any | null>(null);
const isDeleting = ref<boolean>(false);

// API endpoints during onboarding — `expert.packages.*` (dashboard) is
// unreachable while the expert is not approved yet.
const packageStoreUrl = computed(() => route("expert.onboarding.packages.store"));
const packageUpdateUrl = computed(() =>
  packageToEdit.value?.id
    ? route("expert.onboarding.packages.update", packageToEdit.value.id)
    : ""
);

// Filter packages by selected subcategory tab
const filteredPackages = computed(() => {
  if (activeSubcategoryId.value === "all") {
    return props.packages;
  }
  return props.packages.filter((pkg) => {
    const subId = pkg.subcategory_id ?? pkg.subcategoryId;
    return Number(subId) === Number(activeSubcategoryId.value);
  });
});

const getSubcategoryName = (id: number): string => {
  const sub = props.subcategories.find((s) => s.id === id);
  return sub ? sub.name : `Subcategory #${id}`;
};

const openAddModal = () => {
  isEditing.value = false;
  packageToEdit.value = null;
  isModalOpen.value = true;
};

const openEditModal = (pkgItem: any) => {
  isEditing.value = true;
  packageToEdit.value = pkgItem;
  isModalOpen.value = true;
};

const deletePackage = (pkgItem: any) => {
  if (!pkgItem?.id) return;
  packageToDelete.value = pkgItem;
  isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
  isDeleteModalOpen.value = false;
  packageToDelete.value = null;
};

const executeDelete = () => {
  if (!packageToDelete.value?.id) return;
  isDeleting.value = true;
  router.delete(
    route("expert.onboarding.packages.destroy", packageToDelete.value.id),
    {
      preserveScroll: true,
      onFinish: () => {
        isDeleting.value = false;
        closeDeleteModal();
      },
    }
  );
};

const togglePackageActive = (pkgItem: any) => {
  if (!pkgItem?.id) return;
  router.patch(
    route("expert.onboarding.packages.toggle-active", pkgItem.id),
    {},
    {
      preserveScroll: true,
    }
  );
};

const handlePackageSaved = (subcategoryId: number) => {
  if (subcategoryId && activeSubcategoryId.value !== "all") {
    activeSubcategoryId.value = subcategoryId;
  }
};

const nextStep = () => {
  const activeCount = props.packages.filter((p) => p.is_active).length;
  if (activeCount === 0) {
    validationError.value = "At least 1 active consultation package is required.";
    return;
  }
  validationError.value = "";
  router.get(route("expert.onboarding.verification"));
};
</script>

<template>
  <Head title="Set your packages" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
      <!-- Header -->
      <header class="mx-auto mb-8 w-full max-w-lg text-center">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Set your packages
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
            Create packages and set pricing for each consultation service you offer.
        </p>

        <!-- Onboarding Progress -->
        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 4 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="4">
            <span
              v-for="step in 4"
              :key="`complete-${step}`"
              class="h-1 rounded-full bg-primary"></span>
            <span class="h-1 rounded-full bg-surface-container-high"></span>
          </div>
        </div>
      </header>

      <!-- Main Content Wrapper -->
      <form @submit.prevent="nextStep">
        <!-- Subcategory Tabs Pill Selector -->
        <div
          v-if="props.subcategories.length > 0"
          class="mb-6 flex flex-wrap items-center gap-2 border-b border-outline-variant/50 pb-4">
           <button
            v-if="props.subcategories.length > 1"
            type="button"
            :class="[
              'rounded-xl px-4 py-2 text-xs font-bold transition-all',
              activeSubcategoryId === 'all'
                ? 'bg-primary text-on-primary shadow-sm'
                : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container hover:text-on-surface',
            ]"
            @click="activeSubcategoryId = 'all'">
            All Services ({{ props.packages.length }})
          </button>

          <button
            v-for="sub in props.subcategories"
            :key="sub.id"
            type="button"
            :class="[
              'flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all',
              activeSubcategoryId === sub.id
                ? 'bg-primary text-on-primary shadow-sm'
                : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container hover:text-on-surface',
            ]"
            @click="activeSubcategoryId = sub.id">
            <span>{{ sub.name }}</span>
            <span
              :class="[
                'rounded-full px-1.5 py-0.5 text-[10px] font-extrabold',
                activeSubcategoryId === sub.id
                  ? 'bg-on-primary/20 text-on-primary'
                  : 'bg-surface-container-high text-on-surface-variant',
              ]">
              {{
                props.packages.filter((p) => Number(p.subcategory_id ?? p.subcategoryId) === sub.id).length
              }}
            </span>
          </button>
        </div>

        <!-- Action Bar: Add Package Button -->
        <div class="mb-6 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <Layers class="h-4 w-4 text-tertiary" />
            <h2 class="text-sm font-bold text-on-surface">
              {{
                activeSubcategoryId === "all"
                  ? "All Packages"
                  : getSubcategoryName(Number(activeSubcategoryId))
              }}
            </h2>
          </div>    

          <button
            type="button"
            class="flex items-center gap-1.5 rounded-xl bg-tertiary/10 px-4 py-2 text-xs font-bold text-tertiary transition hover:bg-tertiary/20"
            @click="openAddModal">
            <Plus class="h-4 w-4" /> Add Package
          </button>
        </div>

        <!-- Reusable Package Card Grid -->
        <div
          v-if="filteredPackages.length > 0"
          class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
          <PackageCard
            v-for="(pkg, idx) in filteredPackages"
            :key="pkg.id ? `pkg-${pkg.id}` : `pkg-${idx}`"
            :package-item="pkg"
            :subcategories="props.subcategories"
            :show-subcategory-label="activeSubcategoryId === 'all'"
            @edit="openEditModal"
            @delete="deletePackage"
            @toggle-active="togglePackageActive" />
        </div>

        <!-- Empty State -->
        <div
          v-else
          class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-outline-variant/80 bg-surface-container-lowest p-12 text-center">
          <Package class="h-12 w-12 text-outline-variant" />
          <h3 class="mt-3 text-sm font-bold text-on-surface">
            No packages added yet
          </h3>
          <p class="mt-1 text-xs text-on-surface-variant">
            Create at least one consultation package to allow clients to book sessions with you.
          </p>
        </div>

        <!-- Inline Validation Error -->
        <InputError :message="validationError" class="mt-4" />

        <!-- Footer Next Step Button -->
        <button
          type="submit"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-xl bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <span>Next Step</span>
          <ArrowRight class="h-5 w-5" />
        </button>

        <!-- Logout Button -->
        <button
          type="button"
          class="mx-auto mt-6 flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
          @click="logout">
          <LogOut class="h-4 w-4" />
          Sign out
        </button>
      </form>
    </div>

    <!-- Reusable Package Modal Form -->
    <PackageFormModal
      :is-open="isModalOpen"
      :is-editing="isEditing"
      :package-item="packageToEdit"
      :subcategories="props.subcategories"
      :store-url="packageStoreUrl"
      :update-url="packageUpdateUrl"
      :default-subcategory-id="
        activeSubcategoryId === 'all'
          ? props.subcategories[0]?.id ?? 1
          : Number(activeSubcategoryId)
      "
      @close="isModalOpen = false"
      @save-success="handlePackageSaved" />

    <!-- Delete Confirmation Modal -->
    <DeleteConfirmModal
      :is-open="isDeleteModalOpen"
      :package-item="packageToDelete"
      :is-deleting="isDeleting"
      @close="closeDeleteModal"
      @confirm="executeDelete" />
  </main>
</template>