<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import SkillTaxonomyBrowser from "@/Components/Skills/SkillTaxonomyBrowser.vue";
import {
  normalizeSkillTaxonomy,
  type SkillTaxonomyCategory,
  type SkillTaxonomySkill,
  type SkillTaxonomySubCategory,
} from "@/Components/Skills/skillTaxonomy";
import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import { Plus, X, Folder, Layers, Sparkles } from "lucide-vue-next";

interface CategoryForm {
  name: string;
  slug: string;
  icon: string;
  description: string;
  display_order: number;
  is_active: boolean;
}

interface SubCategoryForm {
  category_id: number | null;
  name: string;
  slug: string;
  description: string;
  display_order: number;
  is_active: boolean;
}

interface SkillForm {
  sub_category_id: number | null;
  name: string;
  slug: string;
  description: string;
  is_active: boolean;
}

const props = defineProps<{
  categories: unknown[];
  stats: {
    categories: number;
    subCategories: number;
    skills: number;
    activeSkills: number;
  };
}>();

const taxonomy = computed<SkillTaxonomyCategory[]>(() =>
  normalizeSkillTaxonomy(props.categories as never[]),
);

const selectedCategoryId = ref<number | null>(taxonomy.value[0]?.id ?? null);
const selectedSubCategoryId = ref<number | null>(
  taxonomy.value[0]?.subCategories[0]?.id ?? null,
);
const editingCategoryId = ref<number | null>(null);
const editingSubCategoryId = ref<number | null>(null);
const editingSkillId = ref<number | null>(null);
const processingKey = ref<string | null>(null);

const slugify = (text: string): string => {
  return text
    .toString()
    .toLowerCase()
    .trim()
    .replace(/\s+/g, "-")
    .replace(/[^\w\-]+/g, "")
    .replace(/\-\-+/g, "-")
    .replace(/^-+/, "")
    .replace(/-+$/, "");
};

const isDrawerOpen = ref(false);
const activeFormType = ref<'category' | 'subcategory' | 'skill' | null>(null);

const openCreateCategory = (): void => {
  resetCategoryForm();
  activeFormType.value = 'category';
  isDrawerOpen.value = true;
};

const openCreateSubCategory = (): void => {
  resetSubCategoryForm();
  activeFormType.value = 'subcategory';
  isDrawerOpen.value = true;
};

const openCreateSkill = (): void => {
  resetSkillForm();
  activeFormType.value = 'skill';
  isDrawerOpen.value = true;
};

const incrementCategoryOrder = () => {
  categoryForm.display_order++;
};
const decrementCategoryOrder = () => {
  if (categoryForm.display_order > 0) {
    categoryForm.display_order--;
  }
};

const incrementSubCategoryOrder = () => {
  subCategoryForm.display_order++;
};
const decrementSubCategoryOrder = () => {
  if (subCategoryForm.display_order > 0) {
    subCategoryForm.display_order--;
  }
};

const categoryForm = reactive<CategoryForm>({
  name: "",
  slug: "",
  icon: "",
  description: "",
  display_order: 0,
  is_active: true,
});

const subCategoryForm = reactive<SubCategoryForm>({
  category_id: taxonomy.value[0]?.id ?? null,
  name: "",
  slug: "",
  description: "",
  display_order: 0,
  is_active: true,
});

const skillForm = reactive<SkillForm>({
  sub_category_id: taxonomy.value[0]?.subCategories[0]?.id ?? null,
  name: "",
  slug: "",
  description: "",
  is_active: true,
});

watch(
  () => categoryForm.name,
  (newName) => {
    if (!editingCategoryId.value) {
      categoryForm.slug = slugify(newName);
    }
  }
);

watch(
  () => subCategoryForm.name,
  (newName) => {
    if (!editingSubCategoryId.value) {
      subCategoryForm.slug = slugify(newName);
    }
  }
);

watch(
  () => skillForm.name,
  (newName) => {
    if (!editingSkillId.value) {
      skillForm.slug = slugify(newName);
    }
  }
);

const selectedCategory = computed<SkillTaxonomyCategory | null>(() =>
  taxonomy.value.find((category) => category.id === selectedCategoryId.value) ??
  taxonomy.value[0] ??
  null,
);

const selectedSubCategory = computed<SkillTaxonomySubCategory | null>(() =>
  selectedCategory.value?.subCategories.find(
    (subCategory) => subCategory.id === selectedSubCategoryId.value,
  ) ??
  selectedCategory.value?.subCategories[0] ??
  null,
);

const categoryOptions = computed(() =>
  taxonomy.value.map((category) => ({
    id: category.id,
    name: category.name,
  })),
);

const subCategoryOptions = computed(() =>
  taxonomy.value.flatMap((category) =>
    category.subCategories.map((subCategory) => ({
      id: subCategory.id,
      name: `${category.name} / ${subCategory.name}`,
    })),
  ),
);

const categoryPositionPreview = computed(() => {
  if (activeFormType.value !== 'category') return '';
  const others = taxonomy.value.filter(c => c.id !== editingCategoryId.value);
  
  const temp = {
    name: categoryForm.name || 'Baru',
    displayOrder: categoryForm.display_order,
  };
  
  const sorted = [...others, temp].sort((a, b) => {
    const orderA = a.displayOrder;
    const orderB = b.displayOrder;
    if (orderA === null || orderA === undefined) return 1;
    if (orderB === null || orderB === undefined) return -1;
    if (orderA !== orderB) return orderA - orderB;
    return a.name.localeCompare(b.name);
  });
  
  const index = sorted.findIndex(item => item === temp);
  return `Kategori ini akan tampil di urutan ke-${index + 1} dari ${sorted.length} kategori`;
});

const subCategoryPositionPreview = computed(() => {
  if (activeFormType.value !== 'subcategory' || !subCategoryForm.category_id) return '';
  const parentCat = taxonomy.value.find(c => c.id === subCategoryForm.category_id);
  if (!parentCat) return '';
  
  const others = parentCat.subCategories.filter(s => s.id !== editingSubCategoryId.value);
  
  const temp = {
    name: subCategoryForm.name || 'Baru',
    displayOrder: subCategoryForm.display_order,
  };
  
  const sorted = [...others, temp].sort((a, b) => {
    const orderA = a.displayOrder;
    const orderB = b.displayOrder;
    if (orderA === null || orderA === undefined) return 1;
    if (orderB === null || orderB === undefined) return -1;
    if (orderA !== orderB) return orderA - orderB;
    return a.name.localeCompare(b.name);
  });
  
  const index = sorted.findIndex(item => item === temp);
  return `Subkategori ini akan tampil di urutan ke-${index + 1} dari ${sorted.length} subkategori dalam kategori "${parentCat.name}"`;
});

const resetCategoryForm = (): void => {
  editingCategoryId.value = null;
  categoryForm.name = "";
  categoryForm.slug = "";
  categoryForm.icon = "";
  categoryForm.description = "";
  categoryForm.display_order = 0;
  categoryForm.is_active = true;
};

const resetSubCategoryForm = (): void => {
  editingSubCategoryId.value = null;
  subCategoryForm.category_id =
    selectedCategory.value?.id ?? taxonomy.value[0]?.id ?? null;
  subCategoryForm.name = "";
  subCategoryForm.slug = "";
  subCategoryForm.description = "";
  subCategoryForm.display_order = 0;
  subCategoryForm.is_active = true;
};

const resetSkillForm = (): void => {
  editingSkillId.value = null;
  skillForm.sub_category_id =
    selectedSubCategory.value?.id ?? subCategoryOptions.value[0]?.id ?? null;
  skillForm.name = "";
  skillForm.slug = "";
  skillForm.description = "";
  skillForm.is_active = true;
};

const selectCategory = (category: SkillTaxonomyCategory): void => {
  selectedCategoryId.value = category.id;
  selectedSubCategoryId.value = category.subCategories[0]?.id ?? null;
  resetSubCategoryForm();
  resetSkillForm();
};

const selectSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  selectedSubCategoryId.value = subCategory.id;
  resetSkillForm();
};

const editCategory = (category: SkillTaxonomyCategory): void => {
  editingCategoryId.value = category.id;
  categoryForm.name = category.name;
  categoryForm.slug = category.slug ?? "";
  categoryForm.icon = category.icon ?? "";
  categoryForm.description = category.description ?? "";
  categoryForm.display_order = category.displayOrder ?? 0;
  categoryForm.is_active = category.isActive !== false;
  activeFormType.value = 'category';
  isDrawerOpen.value = true;
};

const editSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  editingSubCategoryId.value = subCategory.id;
  subCategoryForm.category_id = subCategory.categoryId ?? selectedCategory.value?.id ?? null;
  subCategoryForm.name = subCategory.name;
  subCategoryForm.slug = subCategory.slug ?? "";
  subCategoryForm.description = subCategory.description ?? "";
  subCategoryForm.display_order = subCategory.displayOrder ?? 0;
  subCategoryForm.is_active = subCategory.isActive !== false;
  activeFormType.value = 'subcategory';
  isDrawerOpen.value = true;
};

const editSkill = (skill: SkillTaxonomySkill): void => {
  editingSkillId.value = skill.id;
  skillForm.sub_category_id = skill.subCategoryId ?? selectedSubCategory.value?.id ?? null;
  skillForm.name = skill.name;
  skillForm.slug = skill.slug ?? "";
  skillForm.description = skill.description ?? "";
  skillForm.is_active = skill.isActive !== false;
  activeFormType.value = 'skill';
  isDrawerOpen.value = true;
};

const submitCategory = (): void => {
  const payload = {
    name: categoryForm.name,
    slug: categoryForm.slug || slugify(categoryForm.name),
    icon: categoryForm.icon || null,
    description: categoryForm.description || null,
    display_order: categoryForm.display_order,
    is_active: categoryForm.is_active,
  };

  processingKey.value = "category-form";

  if (editingCategoryId.value) {
    router.put(route("admin.skills.categories.update", { category: editingCategoryId.value }), payload, {
      preserveScroll: true,
      onSuccess: () => {
        resetCategoryForm();
        isDrawerOpen.value = false;
      },
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.skills.categories.store"), payload, {
    preserveScroll: true,
    onSuccess: () => {
      resetCategoryForm();
      isDrawerOpen.value = false;
    },
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const submitSubCategory = (): void => {
  if (!subCategoryForm.category_id) return;

  const payload = {
    category_id: subCategoryForm.category_id,
    name: subCategoryForm.name,
    slug: subCategoryForm.slug || slugify(subCategoryForm.name),
    description: subCategoryForm.description || null,
    display_order: subCategoryForm.display_order,
    is_active: subCategoryForm.is_active,
  };

  processingKey.value = "subcategory-form";

  if (editingSubCategoryId.value) {
    router.put(
      route("admin.skills.sub-categories.update", { subCategory: editingSubCategoryId.value }),
      payload,
      {
        preserveScroll: true,
        onSuccess: () => {
          resetSubCategoryForm();
          isDrawerOpen.value = false;
        },
        onFinish: () => {
          processingKey.value = null;
        },
      },
    );
    return;
  }

  router.post(route("admin.skills.sub-categories.store"), payload, {
    preserveScroll: true,
    onSuccess: () => {
      resetSubCategoryForm();
      isDrawerOpen.value = false;
    },
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const submitSkill = (): void => {
  if (!skillForm.sub_category_id) return;

  const payload = {
    sub_category_id: skillForm.sub_category_id,
    name: skillForm.name,
    slug: skillForm.slug || slugify(skillForm.name),
    description: skillForm.description || null,
    is_active: skillForm.is_active,
  };

  processingKey.value = "skill-form";

  if (editingSkillId.value) {
    router.put(route("admin.skills.items.update", { skill: editingSkillId.value }), payload, {
      preserveScroll: true,
      onSuccess: () => {
        resetSkillForm();
        isDrawerOpen.value = false;
      },
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.skills.items.store"), payload, {
    preserveScroll: true,
    onSuccess: () => {
      resetSkillForm();
      isDrawerOpen.value = false;
    },
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const toggleCategory = (category: SkillTaxonomyCategory): void => {
  processingKey.value = `category-${category.id}`;
  router.patch(route("admin.skills.categories.toggle", { category: category.id }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const toggleSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  processingKey.value = `subcategory-${subCategory.id}`;
  router.patch(
    route("admin.skills.sub-categories.toggle", { subCategory: subCategory.id }),
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        processingKey.value = null;
      },
    },
  );
};

const toggleSkill = (skill: SkillTaxonomySkill): void => {
  processingKey.value = `skill-${skill.id}`;
  router.patch(route("admin.skills.items.toggle", { skill: skill.id }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateCategory = (category: SkillTaxonomyCategory): void => {
  if (!confirm(`Apakah Anda yakin ingin menghapus kategori "${category.name}"? Semua subkategori dan skill di dalamnya juga akan terhapus.`)) {
    return;
  }
  processingKey.value = `category-${category.id}`;
  router.delete(route("admin.skills.categories.destroy", { category: category.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  if (!confirm(`Apakah Anda yakin ingin menghapus subkategori "${subCategory.name}"? Semua skill di dalamnya juga akan terhapus.`)) {
    return;
  }
  processingKey.value = `subcategory-${subCategory.id}`;
  router.delete(route("admin.skills.sub-categories.destroy", { subCategory: subCategory.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateSkill = (skill: SkillTaxonomySkill): void => {
  if (!confirm(`Apakah Anda yakin ingin menghapus skill "${skill.name}"?`)) {
    return;
  }
  processingKey.value = `skill-${skill.id}`;
  router.delete(route("admin.skills.items.destroy", { skill: skill.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const handleReorderCategories = (categoryIds: number[]): void => {
  router.put(
    route("admin.skills.categories.reorder"),
    { ids: categoryIds },
    {
      preserveScroll: true,
      onStart: () => {
        processingKey.value = "reorder-categories";
      },
      onFinish: () => {
        processingKey.value = null;
      },
    }
  );
};

const handleReorderSubCategories = (payload: { categoryId: number; subCategoryIds: number[] }): void => {
  router.put(
    route("admin.skills.sub-categories.reorder"),
    { ids: payload.subCategoryIds },
    {
      preserveScroll: true,
      onStart: () => {
        processingKey.value = `reorder-subcategories-${payload.categoryId}`;
      },
      onFinish: () => {
        processingKey.value = null;
      },
    }
  );
};
</script>

<template>
  <Head title="Skill Taxonomy" />

  <AdminLayout>
    <div class="py-6">
      <div class="">
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-2xl font-bold text-on-surface">Skill Taxonomy</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Kelola hirarki kategori, subkategori, dan skill yang digunakan untuk onboarding expert dan discovery.
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
              @click="openCreateCategory">
              <Plus class="h-4 w-4 text-on-surface-variant" />
              Kategori
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
              @click="openCreateSubCategory">
              <Plus class="h-4 w-4 text-on-surface-variant" />
              Subkategori
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
              @click="openCreateSkill">
              <Plus class="h-4 w-4" />
              Skill
            </button>
          </div>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
          <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
            <p class="text-sm text-on-surface-variant">Kategori</p>
            <p class="mt-2 text-2xl font-bold text-on-surface">{{ stats.categories }}</p>
          </div>
          <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
            <p class="text-sm text-on-surface-variant">Subkategori</p>
            <p class="mt-2 text-2xl font-bold text-on-surface">{{ stats.subCategories }}</p>
          </div>
          <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
            <p class="text-sm text-on-surface-variant">Skills</p>
            <p class="mt-2 text-2xl font-bold text-on-surface">{{ stats.skills }}</p>
          </div>
          <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
            <p class="text-sm text-on-surface-variant">Skills aktif</p>
            <p class="mt-2 text-2xl font-bold text-on-surface">{{ stats.activeSkills }}</p>
          </div>
        </div>

        <div class="mt-6">
          <SkillTaxonomyBrowser
            :categories="taxonomy"
            mode="manage"
            :show-inactive="true"
            @select-category="selectCategory"
            @select-sub-category="selectSubCategory"
            @reorder-categories="handleReorderCategories"
            @reorder-subcategories="handleReorderSubCategories">
            <template #category-actions="{ category }">
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  @click="editCategory(category)">
                  Edit
                </button>
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  :disabled="processingKey === `category-${category.id}`"
                  @click="toggleCategory(category)">
                  {{ category.isActive === false ? "Aktifkan" : "Nonaktifkan" }}
                </button>
                <button
                  type="button"
                  class="rounded-md border border-error/35 px-3 py-2 text-xs font-semibold text-error transition-colors hover:bg-error/5"
                  :disabled="processingKey === `category-${category.id}`"
                  @click="deactivateCategory(category)">
                  Hapus
                </button>
              </div>
            </template>

            <template #sub-category-actions="{ subCategory }">
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  @click="editSubCategory(subCategory)">
                  Edit
                </button>
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  :disabled="processingKey === `subcategory-${subCategory.id}`"
                  @click="toggleSubCategory(subCategory)">
                  {{ subCategory.isActive === false ? "Aktifkan" : "Nonaktifkan" }}
                </button>
                <button
                  type="button"
                  class="rounded-md border border-error/35 px-3 py-2 text-xs font-semibold text-error transition-colors hover:bg-error/5"
                  :disabled="processingKey === `subcategory-${subCategory.id}`"
                  @click="deactivateSubCategory(subCategory)">
                  Hapus
                </button>
              </div>
            </template>

            <template #skill-actions="{ skill }">
              <div class="flex flex-wrap gap-2 sm:justify-end">
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  @click="editSkill(skill)">
                  Edit
                </button>
                <button
                  type="button"
                  class="rounded-md border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container-low"
                  :disabled="processingKey === `skill-${skill.id}`"
                  @click="toggleSkill(skill)">
                  {{ skill.isActive === false ? "Aktifkan" : "Nonaktifkan" }}
                </button>
                <button
                  type="button"
                  class="rounded-md border border-error/35 px-3 py-2 text-xs font-semibold text-error transition-colors hover:bg-error/5"
                  :disabled="processingKey === `skill-${skill.id}`"
                  @click="deactivateSkill(skill)">
                  Hapus
                </button>
              </div>
            </template>
          </SkillTaxonomyBrowser>
        </div>
      </div>
    </div>
  </AdminLayout>

  <!-- Slide-over Drawer -->
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isDrawerOpen"
        class="fixed inset-0 z-100 bg-black/40 backdrop-blur-sm"
        role="presentation"
        @click.self="isDrawerOpen = false">
        <Transition
          appear
          enter-active-class="transition duration-250 ease-out"
          enter-from-class="translate-x-full"
          enter-to-class="translate-x-0"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="translate-x-0"
          leave-to-class="translate-x-full">
          <section
            class="ml-auto flex h-dvh w-full max-w-md flex-col overflow-hidden bg-surface-container-lowest text-on-surface shadow-modern-lg md:h-full md:border-l md:border-outline-variant"
            role="dialog"
            aria-modal="true">
            
            <!-- Drawer Header -->
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-5 py-4">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                  <Folder v-if="activeFormType === 'category'" class="h-5 w-5" />
                  <Layers v-else-if="activeFormType === 'subcategory'" class="h-5 w-5" />
                  <Sparkles v-else class="h-5 w-5" />
                </div>
                <div class="min-w-0">
                  <h2 class="text-lg font-semibold tracking-normal text-on-surface">
                    <template v-if="activeFormType === 'category'">
                      {{ editingCategoryId ? "Edit Kategori" : "Tambah Kategori" }}
                    </template>
                    <template v-else-if="activeFormType === 'subcategory'">
                      {{ editingSubCategoryId ? "Edit Subkategori" : "Tambah Subkategori" }}
                    </template>
                    <template v-else>
                      {{ editingSkillId ? "Edit Skill" : "Tambah Skill" }}
                    </template>
                  </h2>
                  <p class="mt-1 text-xs text-on-surface-variant">
                    Isi informasi detail di bawah ini.
                  </p>
                </div>
              </div>
              <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                @click="isDrawerOpen = false">
                <X class="h-5 w-5" />
              </button>
            </header>

            <!-- Drawer Body -->
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5">
              
              <!-- Form Kategori -->
              <form id="category-form" v-if="activeFormType === 'category'" @submit.prevent="submitCategory" class="space-y-5">
                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Nama Kategori</label>
                  <input
                    v-model="categoryForm.name"
                    required
                    class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Contoh: Teknologi & Software" />
                  <p class="mt-1 text-xs text-on-surface-variant">
                    Slug otomatis: <code class="bg-surface-container-low px-1 py-0.5 rounded text-[11px] font-mono">{{ categoryForm.slug || '-' }}</code>
                  </p>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Nama Ikon</label>
                  <div class="relative flex items-center">
                    <Icon v-if="categoryForm.icon" :icon="categoryForm.icon.includes(':') ? categoryForm.icon : 'lucide:' + categoryForm.icon" class="absolute left-3 text-primary text-xl" />
                    <input
                      v-model="categoryForm.icon"
                      class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                      :class="{ 'pl-10': categoryForm.icon }"
                      placeholder="Contoh: lucide:code, lucide:palette, lucide:monitor" />
                  </div>
                  <p class="mt-1 text-[11px] text-on-surface-variant leading-normal">
                    Gunakan nama ikon Iconify (misal: <span class="font-mono text-primary">lucide:code</span>, <span class="font-mono text-primary">lucide:wallet</span>, <span class="font-mono text-primary">lucide:settings</span>).
                  </p>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Deskripsi</label>
                  <textarea
                    v-model="categoryForm.description"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    rows="4"
                    placeholder="Deskripsi singkat mengenai kategori ini..."></textarea>
                </div>

                <div class="flex flex-col gap-2.5 border-t border-outline-variant/60 pt-4">
                  <div class="flex items-center justify-between">
                    <div class="flex flex-col">
                      <span class="text-sm font-semibold text-on-surface">Urutan Tampil</span>
                      <span class="text-xs text-on-surface-variant leading-normal mt-0.5">Semakin kecil angkanya, semakin awal posisinya.</span>
                    </div>
                    <div class="flex items-center rounded-lg border border-outline-variant bg-surface-container-low p-1">
                      <button
                        type="button"
                        @click="decrementCategoryOrder"
                        class="flex h-8 w-8 items-center justify-center rounded hover:bg-surface-container-high transition-colors text-on-surface text-lg font-medium">
                        -
                      </button>
                      <span class="w-12 text-center text-sm font-bold text-on-surface select-none">
                        {{ categoryForm.display_order }}
                      </span>
                      <button
                        type="button"
                        @click="incrementCategoryOrder"
                        class="flex h-8 w-8 items-center justify-center rounded hover:bg-surface-container-high transition-colors text-on-surface text-lg font-medium">
                        +
                      </button>
                    </div>
                  </div>
                  <div class="mt-0.5 flex items-center gap-1.5 rounded-lg bg-primary/5 border border-primary/10 px-3 py-2 text-xs font-semibold text-primary">
                    <Layers class="h-3.5 w-3.5 shrink-0" />
                    <span>{{ categoryPositionPreview }}</span>
                  </div>
                </div>

                <div class="flex items-center justify-between border-t border-outline-variant/60 pt-4">
                  <span class="text-sm font-semibold text-on-surface">Status Aktif</span>
                  <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" v-model="categoryForm.is_active" class="sr-only peer" />
                    <div class="w-11 h-6 bg-outline-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
              </form>

              <!-- Form Subkategori -->
              <form id="subcategory-form" v-else-if="activeFormType === 'subcategory'" @submit.prevent="submitSubCategory" class="space-y-5">
                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Pilih Kategori Induk</label>
                  <select
                    v-model.number="subCategoryForm.category_id"
                    required
                    class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    <option :value="null" disabled>Pilih Kategori</option>
                    <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                      {{ category.name }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Nama Subkategori</label>
                  <input
                    v-model="subCategoryForm.name"
                    required
                    class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Contoh: Web Development" />
                  <p class="mt-1 text-xs text-on-surface-variant">
                    Slug otomatis: <code class="bg-surface-container-low px-1 py-0.5 rounded text-[11px] font-mono">{{ subCategoryForm.slug || '-' }}</code>
                  </p>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Deskripsi</label>
                  <textarea
                    v-model="subCategoryForm.description"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    rows="4"
                    placeholder="Deskripsi singkat mengenai subkategori ini..."></textarea>
                </div>

                <div class="flex flex-col gap-2.5 border-t border-outline-variant/60 pt-4">
                  <div class="flex items-center justify-between">
                    <div class="flex flex-col">
                      <span class="text-sm font-semibold text-on-surface">Urutan Tampil</span>
                      <span class="text-xs text-on-surface-variant leading-normal mt-0.5">Semakin kecil angkanya, semakin awal posisinya.</span>
                    </div>
                    <div class="flex items-center rounded-lg border border-outline-variant bg-surface-container-low p-1">
                      <button
                        type="button"
                        @click="decrementSubCategoryOrder"
                        class="flex h-8 w-8 items-center justify-center rounded hover:bg-surface-container-high transition-colors text-on-surface text-lg font-medium">
                        -
                      </button>
                      <span class="w-12 text-center text-sm font-bold text-on-surface select-none">
                        {{ subCategoryForm.display_order }}
                      </span>
                      <button
                        type="button"
                        @click="incrementSubCategoryOrder"
                        class="flex h-8 w-8 items-center justify-center rounded hover:bg-surface-container-high transition-colors text-on-surface text-lg font-medium">
                        +
                      </button>
                    </div>
                  </div>
                  <div class="mt-0.5 flex items-center gap-1.5 rounded-lg bg-primary/5 border border-primary/10 px-3 py-2 text-xs font-semibold text-primary">
                    <Layers class="h-3.5 w-3.5 shrink-0" />
                    <span>{{ subCategoryPositionPreview }}</span>
                  </div>
                </div>

                <div class="flex items-center justify-between border-t border-outline-variant/60 pt-4">
                  <span class="text-sm font-semibold text-on-surface">Status Aktif</span>
                  <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" v-model="subCategoryForm.is_active" class="sr-only peer" />
                    <div class="w-11 h-6 bg-outline-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
              </form>

              <!-- Form Skill -->
              <form id="skill-form" v-else-if="activeFormType === 'skill'" @submit.prevent="submitSkill" class="space-y-5">
                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Pilih Subkategori Induk</label>
                  <select
                    v-model.number="skillForm.sub_category_id"
                    required
                    class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    <option :value="null" disabled>Pilih Subkategori</option>
                    <option v-for="subCategory in subCategoryOptions" :key="subCategory.id" :value="subCategory.id">
                      {{ subCategory.name }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Nama Skill</label>
                  <input
                    v-model="skillForm.name"
                    required
                    class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    placeholder="Contoh: Vue.js, Tailwind CSS" />
                  <p class="mt-1 text-xs text-on-surface-variant">
                    Slug otomatis: <code class="bg-surface-container-low px-1 py-0.5 rounded text-[11px] font-mono">{{ skillForm.slug || '-' }}</code>
                  </p>
                </div>

                <div>
                  <label class="block text-sm font-semibold text-on-surface mb-1.5">Deskripsi</label>
                  <textarea
                    v-model="skillForm.description"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    rows="4"
                    placeholder="Deskripsi singkat mengenai skill ini..."></textarea>
                </div>

                <div class="flex items-center justify-between border-t border-outline-variant/60 pt-4">
                  <span class="text-sm font-semibold text-on-surface">Status Aktif</span>
                  <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" v-model="skillForm.is_active" class="sr-only peer" />
                    <div class="w-11 h-6 bg-outline-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
              </form>
            </div>

            <!-- Drawer Footer -->
            <footer class="flex shrink-0 gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4">
              <button
                type="button"
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
                @click="isDrawerOpen = false">
                Batal
              </button>

              <button
                type="submit"
                :form="activeFormType === 'category' ? 'category-form' : activeFormType === 'subcategory' ? 'subcategory-form' : 'skill-form'"
                :disabled="
                  (activeFormType === 'category' && processingKey === 'category-form') ||
                  (activeFormType === 'subcategory' && processingKey === 'subcategory-form') ||
                  (activeFormType === 'skill' && processingKey === 'skill-form')
                "
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:opacity-60">
                Simpan
              </button>
            </footer>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
