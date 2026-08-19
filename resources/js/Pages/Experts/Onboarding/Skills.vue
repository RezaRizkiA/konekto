<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import SkillTaxonomyPickerDialog from "@/Components/Skills/SkillTaxonomyPickerDialog.vue";
import { normalizeSkillTaxonomy } from "@/Components/Skills/skillTaxonomy";
import { useLogout } from "@/composables/auth/useLogout";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useValidator } from "@/Composables/useValidator";
import { skillsSchema } from "@/Schemas/expert";
import type { OnboardingSkillCategory } from "@/types/expert-onboarding";
import { Head, useForm } from "@inertiajs/vue3";
import {
  ArrowRight,
  Loader2,
  LogOut,
  Plus,
  Sparkles,
  X,
} from "lucide-vue-next";
import { computed, ref } from "vue";

interface Props {
  categories: OnboardingSkillCategory[];
  selected_skill_ids: number[];
}

interface SkillsForm {
  skill_ids: number[];
}

const props = defineProps<Props>();
const { validate } = useValidator();
const { logout } = useLogout();

const form = useForm<SkillsForm>({
  skill_ids: [...props.selected_skill_ids],
});

const { getError } = useFormErrorHandler(form);
const isSkillModalOpen = ref(false);
const taxonomy = computed(() => normalizeSkillTaxonomy(props.categories));
const selectedCount = computed(() => form.skill_ids.length);

const getSkillName = (skillId: number): string => {
  for (const category of taxonomy.value) {
    for (const subCategory of category.subCategories) {
      const skill = subCategory.skills.find((item) => item.id === skillId);
      if (skill) return skill.name;
    }
  }

  return "Skill not available";
};

const removeSkill = (skillId: number): void => {
  form.skill_ids = form.skill_ids.filter((id) => id !== skillId);
};

const onModalSave = (skillIds: number[]): void => {
  form.skill_ids = [...skillIds];
  form.clearErrors("skill_ids");
  isSkillModalOpen.value = false;
};

const saveSkills = (): void => {
  const isValid = validate(form, skillsSchema, {
    skill_ids: form.skill_ids,
  });

  if (!isValid) return;

  form.put(route("expert.onboarding.skills.save"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Choose Your Skills" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Choose your skills
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Choose the topics that best describe the areas you can help clients
          with confidently.
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 2 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="2">
            <span
              v-for="step in 2"
              :key="`complete-${step}`"
              class="h-1 rounded-full bg-primary"></span>
            <span
              v-for="step in 3"
              :key="`remaining-${step}`"
              class="h-1 rounded-full bg-outline-variant"></span>
          </div>
        </div>
      </header>

      <form
        class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-lg sm:p-8"
        @submit.prevent="saveSkills">
        <div class="flex items-start justify-between gap-4">
          <div>
            <h2 class="text-sm font-semibold text-on-surface">
              Selected skills
            </h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              Select at least one and up to ten skills.
            </p>
          </div>
          <span
            class="shrink-0 rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant">
            {{ selectedCount }} / 10
          </span>
        </div>

        <div
          class="mt-5 min-h-32 rounded-xl border bg-surface-container-low p-4"
          :class="
            getError('skill_ids')
              ? 'border-error'
              : 'border-outline-variant'
          ">
          <div
            v-if="form.skill_ids.length > 0"
            class="flex flex-wrap gap-2">
            <span
              v-for="skillId in form.skill_ids"
              :key="skillId"
              class="inline-flex items-center gap-2 rounded-full bg-primary px-3 py-2 text-xs font-semibold text-on-primary">
              {{ getSkillName(skillId) }}
              <button
                type="button"
                class="rounded-full p-0.5 transition-colors hover:bg-on-primary/15"
                :aria-label="`Remove ${getSkillName(skillId)}`"
                @click="removeSkill(skillId)">
                <X class="h-3.5 w-3.5" />
              </button>
            </span>
          </div>

          <div
            v-else
            class="flex min-h-24 flex-col items-center justify-center text-center">
            <Sparkles class="h-6 w-6 text-on-surface-variant" />
            <p class="mt-2 text-sm font-semibold text-on-surface">
              No skills selected yet
            </p>
            <p class="mt-1 text-xs text-on-surface-variant">
              Open the skill taxonomy to add your areas of expertise.
            </p>
          </div>
        </div>
        <InputError class="mt-2" :message="getError('skill_ids')" />

        <button
          type="button"
          class="mt-5 flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-dashed border-outline-variant text-sm font-semibold transition-colors hover:border-tertiary hover:bg-surface-container-low"
          @click="isSkillModalOpen = true">
          <Plus class="h-4 w-4" />
          {{ selectedCount > 0 ? "Change skills" : "Choose skills" }}
        </button>

        <button
          type="submit"
          :disabled="form.processing"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
          <span>{{ form.processing ? "Saving..." : "Next Step" }}</span>
          <ArrowRight v-if="!form.processing" class="h-5 w-5" />
        </button>
      </form>

      <button
        type="button"
        class="mx-auto mt-8 flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
        @click="logout">
        <LogOut class="h-4 w-4" />
        Sign out
      </button>
    </div>

    <SkillTaxonomyPickerDialog
      :show="isSkillModalOpen"
      :categories="categories"
      :initial-selected="form.skill_ids"
      title="Choose skills"
      description="Browse the skill taxonomy to choose up to 10 areas that best match your consultation services."
      @close="isSkillModalOpen = false"
      @save="onModalSave" />
  </main>
</template>
