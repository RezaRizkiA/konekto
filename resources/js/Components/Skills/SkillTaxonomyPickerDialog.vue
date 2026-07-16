<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Check, X } from "lucide-vue-next";
import SkillTaxonomyBrowser from "@/Components/Skills/SkillTaxonomyBrowser.vue";
import {
  findSkillById,
  normalizeSkillTaxonomy,
  type SkillTaxonomyCategory,
} from "@/Components/Skills/skillTaxonomy";

const props = withDefaults(
  defineProps<{
    show: boolean;
    categories: unknown[];
    initialSelected: number[];
    maxSelected?: number;
    title?: string;
    description?: string;
  }>(),
  {
    maxSelected: 10,
    title: "Pilih keahlian",
    description:
      "Telusuri taxonomy skill dan pilih bidang yang paling mewakili kepakaran Anda.",
  },
);

const emit = defineEmits<{
  (event: "close"): void;
  (event: "save", skillIds: number[]): void;
}>();

const localSelected = ref<number[]>([]);

const taxonomy = computed<SkillTaxonomyCategory[]>(() =>
  normalizeSkillTaxonomy(props.categories as never[]),
);

const selectedSkills = computed(() =>
  localSelected.value.map((skillId) => ({
    id: skillId,
    name: findSkillById(taxonomy.value, skillId)?.name ?? "Keahlian tidak tersedia",
  })),
);

const selectedCategory = computed<SkillTaxonomyCategory | null>(() => {
  const firstSelectedSkillId = localSelected.value[0];
  if (firstSelectedSkillId === undefined) return null;

  for (const category of taxonomy.value) {
    if (
      category.subCategories.some((subCategory) =>
        subCategory.skills.some((skill) => skill.id === firstSelectedSkillId),
      )
    ) {
      return category;
    }
  }

  return null;
});

const disabledSkillIds = computed<number[]>(() => {
  const category = selectedCategory.value;
  if (!category) return [];

  return taxonomy.value
    .filter((item) => item.id !== category.id)
    .flatMap((item) =>
      item.subCategories.flatMap((subCategory) =>
        subCategory.skills.map((skill) => skill.id),
      ),
    );
});

const toggleSkill = (skillId: number): void => {
  const existingIndex = localSelected.value.indexOf(skillId);

  if (existingIndex >= 0) {
    localSelected.value.splice(existingIndex, 1);
    return;
  }

  if (localSelected.value.length >= props.maxSelected) return;
  if (disabledSkillIds.value.includes(skillId)) return;

  localSelected.value.push(skillId);
};

const removeSkill = (skillId: number): void => {
  localSelected.value = localSelected.value.filter((id) => id !== skillId);
};

const saveSelection = (): void => {
  emit("save", [...localSelected.value]);
};

watch(
  () => props.show,
  (isOpen) => {
    if (isOpen) {
      localSelected.value = [...props.initialSelected];
    }
  },
);
</script>

<template>
  <div
    v-if="show"
    class="fixed inset-0 z-100 flex items-center justify-center bg-on-surface/45 p-3 font-jakarta text-on-surface backdrop-blur-sm sm:p-5">
    <div
      class="flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg">
      <header
        class="flex items-start justify-between gap-4 border-b border-outline-variant p-5 sm:p-6">
        <div class="min-w-0">
          <h2 class="text-xl font-bold tracking-tight text-on-surface">
            {{ title }}
          </h2>
          <p class="mt-1 max-w-2xl text-sm leading-6 text-on-surface-variant">
            {{ description }}
          </p>
        </div>
        <button
          type="button"
          aria-label="Tutup pemilih keahlian"
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface"
          @click="emit('close')">
          <X class="h-5 w-5" />
        </button>
      </header>

      <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-5">
        <SkillTaxonomyBrowser
          :categories="taxonomy"
          :selected-skill-ids="localSelected"
          mode="select"
          :max-selected="maxSelected"
          :show-inactive="false"
          :disabled-skill-ids="disabledSkillIds"
          disabled-skill-reason="Pilih skill dari kategori layanan utama yang sama"
          @toggle-skill="toggleSkill" />
      </div>

      <footer
        class="sticky bottom-0 border-t border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm sm:p-5">
        <div
          class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-3">
              <p class="text-sm font-semibold text-on-surface">
                {{ localSelected.length }} / {{ maxSelected }} keahlian dipilih
              </p>
              <p
                v-if="localSelected.length >= maxSelected"
                class="text-xs font-semibold text-error">
                Maksimal {{ maxSelected }} keahlian
              </p>
            </div>
            <p
              v-if="selectedCategory"
              class="mt-2 text-xs font-medium text-on-surface-variant">
              Kategori layanan utama: {{ selectedCategory.name }}. Hapus semua pilihan untuk mengganti kategori.
            </p>
            <div
              v-if="selectedSkills.length > 0"
              class="mt-3 flex max-h-20 flex-wrap gap-2 overflow-y-auto pr-1">
              <span
                v-for="skill in selectedSkills"
                :key="skill.id"
                class="inline-flex items-center gap-2 rounded-full bg-primary px-3 py-2 text-xs font-semibold text-on-primary">
                {{ skill.name }}
                <button
                  type="button"
                  class="rounded-full p-0.5 transition-colors hover:bg-on-primary/15"
                  :aria-label="`Hapus ${skill.name}`"
                  @click="removeSkill(skill.id)">
                  <X class="h-3.5 w-3.5" />
                </button>
              </span>
            </div>
            <p v-else class="mt-2 text-xs text-on-surface-variant">
              Pilih minimal satu keahlian dari taxonomy.
            </p>
          </div>

          <div class="flex flex-col-reverse gap-3 sm:flex-row lg:shrink-0">
            <button
              type="button"
              class="h-12 rounded-lg border border-outline-variant px-6 text-sm font-semibold transition-colors hover:bg-surface-container-low"
              @click="emit('close')">
              Batal
            </button>
            <button
              type="button"
              class="flex h-12 items-center justify-center gap-2 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="localSelected.length === 0"
              @click="saveSelection">
              <Check class="h-5 w-5" />
              Simpan pilihan
            </button>
          </div>
        </div>
      </footer>
    </div>
  </div>
</template>
