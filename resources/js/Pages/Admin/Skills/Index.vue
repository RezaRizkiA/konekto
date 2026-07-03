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
import { computed, reactive, ref } from "vue";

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
};

const editSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  editingSubCategoryId.value = subCategory.id;
  subCategoryForm.category_id = subCategory.categoryId ?? selectedCategory.value?.id ?? null;
  subCategoryForm.name = subCategory.name;
  subCategoryForm.slug = subCategory.slug ?? "";
  subCategoryForm.description = subCategory.description ?? "";
  subCategoryForm.display_order = subCategory.displayOrder ?? 0;
  subCategoryForm.is_active = subCategory.isActive !== false;
};

const editSkill = (skill: SkillTaxonomySkill): void => {
  editingSkillId.value = skill.id;
  skillForm.sub_category_id = skill.subCategoryId ?? selectedSubCategory.value?.id ?? null;
  skillForm.name = skill.name;
  skillForm.slug = skill.slug ?? "";
  skillForm.description = skill.description ?? "";
  skillForm.is_active = skill.isActive !== false;
};

const submitCategory = (): void => {
  const payload = {
    name: categoryForm.name,
    slug: categoryForm.slug || null,
    icon: categoryForm.icon || null,
    description: categoryForm.description || null,
    display_order: categoryForm.display_order,
    is_active: categoryForm.is_active,
  };

  processingKey.value = "category-form";

  if (editingCategoryId.value) {
    router.put(route("admin.skills.categories.update", { category: editingCategoryId.value }), payload, {
      preserveScroll: true,
      onSuccess: resetCategoryForm,
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.skills.categories.store"), payload, {
    preserveScroll: true,
    onSuccess: resetCategoryForm,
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
    slug: subCategoryForm.slug || null,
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
        onSuccess: resetSubCategoryForm,
        onFinish: () => {
          processingKey.value = null;
        },
      },
    );
    return;
  }

  router.post(route("admin.skills.sub-categories.store"), payload, {
    preserveScroll: true,
    onSuccess: resetSubCategoryForm,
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
    slug: skillForm.slug || null,
    description: skillForm.description || null,
    is_active: skillForm.is_active,
  };

  processingKey.value = "skill-form";

  if (editingSkillId.value) {
    router.put(route("admin.skills.items.update", { skill: editingSkillId.value }), payload, {
      preserveScroll: true,
      onSuccess: resetSkillForm,
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.skills.items.store"), payload, {
    preserveScroll: true,
    onSuccess: resetSkillForm,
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
  processingKey.value = `category-${category.id}`;
  router.delete(route("admin.skills.categories.destroy", { category: category.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateSubCategory = (subCategory: SkillTaxonomySubCategory): void => {
  processingKey.value = `subcategory-${subCategory.id}`;
  router.delete(route("admin.skills.sub-categories.destroy", { subCategory: subCategory.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateSkill = (skill: SkillTaxonomySkill): void => {
  processingKey.value = `skill-${skill.id}`;
  router.delete(route("admin.skills.items.destroy", { skill: skill.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};
</script>

<template>
  <Head title="Skill Taxonomy" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-on-surface">Skill Taxonomy</h1>
          <p class="mt-1 text-sm text-on-surface-variant">
            Kelola hirarki kategori, subkategori, dan skill yang digunakan untuk onboarding expert dan discovery.
          </p>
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

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
          <section class="min-w-0">
            <SkillTaxonomyBrowser
              :categories="taxonomy"
              mode="manage"
              :show-inactive="true"
              @select-category="selectCategory"
              @select-sub-category="selectSubCategory">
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
                    Deactivate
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
                    Deactivate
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
                    Deactivate
                  </button>
                </div>
              </template>
            </SkillTaxonomyBrowser>
          </section>

          <aside class="space-y-4">
            <form class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm" @submit.prevent="submitCategory">
              <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="font-semibold text-on-surface">
                  {{ editingCategoryId ? "Edit kategori" : "Tambah kategori" }}
                </h2>
                <button
                  v-if="editingCategoryId"
                  type="button"
                  class="text-xs font-semibold text-on-surface-variant hover:text-on-surface"
                  @click="resetCategoryForm">
                  Batal
                </button>
              </div>
              <div class="space-y-3">
                <input v-model="categoryForm.name" required class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Nama kategori" />
                <input v-model="categoryForm.slug" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Slug otomatis jika kosong" />
                <input v-model="categoryForm.icon" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Icon atau nama ikon" />
                <textarea v-model="categoryForm.description" class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface" rows="3" placeholder="Deskripsi"></textarea>
                <input v-model.number="categoryForm.display_order" type="number" min="0" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Urutan tampil" />
                <label class="flex items-center gap-2 text-sm text-on-surface">
                  <input v-model="categoryForm.is_active" type="checkbox" class="rounded border-outline-variant" />
                  Aktif
                </label>
              </div>
              <button
                type="submit"
                :disabled="processingKey === 'category-form'"
                class="mt-4 w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-tertiary disabled:opacity-60">
                {{ editingCategoryId ? "Simpan kategori" : "Buat kategori" }}
              </button>
            </form>

            <form class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm" @submit.prevent="submitSubCategory">
              <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="font-semibold text-on-surface">
                  {{ editingSubCategoryId ? "Edit subkategori" : "Tambah subkategori" }}
                </h2>
                <button
                  v-if="editingSubCategoryId"
                  type="button"
                  class="text-xs font-semibold text-on-surface-variant hover:text-on-surface"
                  @click="resetSubCategoryForm">
                  Batal
                </button>
              </div>
              <div class="space-y-3">
                <select v-model.number="subCategoryForm.category_id" required class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface">
                  <option :value="null" disabled>Pilih kategori</option>
                  <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                    {{ category.name }}
                  </option>
                </select>
                <input v-model="subCategoryForm.name" required class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Nama subkategori" />
                <input v-model="subCategoryForm.slug" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Slug otomatis jika kosong" />
                <textarea v-model="subCategoryForm.description" class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface" rows="3" placeholder="Deskripsi"></textarea>
                <input v-model.number="subCategoryForm.display_order" type="number" min="0" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Urutan tampil" />
                <label class="flex items-center gap-2 text-sm text-on-surface">
                  <input v-model="subCategoryForm.is_active" type="checkbox" class="rounded border-outline-variant" />
                  Aktif
                </label>
              </div>
              <button
                type="submit"
                :disabled="processingKey === 'subcategory-form' || categoryOptions.length === 0"
                class="mt-4 w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-tertiary disabled:opacity-60">
                {{ editingSubCategoryId ? "Simpan subkategori" : "Buat subkategori" }}
              </button>
            </form>

            <form class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm" @submit.prevent="submitSkill">
              <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="font-semibold text-on-surface">
                  {{ editingSkillId ? "Edit skill" : "Tambah skill" }}
                </h2>
                <button
                  v-if="editingSkillId"
                  type="button"
                  class="text-xs font-semibold text-on-surface-variant hover:text-on-surface"
                  @click="resetSkillForm">
                  Batal
                </button>
              </div>
              <div class="space-y-3">
                <select v-model.number="skillForm.sub_category_id" required class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface">
                  <option :value="null" disabled>Pilih subkategori</option>
                  <option v-for="subCategory in subCategoryOptions" :key="subCategory.id" :value="subCategory.id">
                    {{ subCategory.name }}
                  </option>
                </select>
                <input v-model="skillForm.name" required class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Nama skill" />
                <input v-model="skillForm.slug" class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm text-on-surface" placeholder="Slug otomatis jika kosong" />
                <textarea v-model="skillForm.description" class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface" rows="3" placeholder="Deskripsi"></textarea>
                <label class="flex items-center gap-2 text-sm text-on-surface">
                  <input v-model="skillForm.is_active" type="checkbox" class="rounded border-outline-variant" />
                  Aktif
                </label>
              </div>
              <button
                type="submit"
                :disabled="processingKey === 'skill-form' || subCategoryOptions.length === 0"
                class="mt-4 w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-tertiary disabled:opacity-60">
                {{ editingSkillId ? "Simpan skill" : "Buat skill" }}
              </button>
            </form>
          </aside>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
