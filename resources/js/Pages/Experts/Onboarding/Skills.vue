<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import SkillModal from "@/Components/Auth/SkillModal.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { skillsSchema } from "@/Schemas/expert";
import type {
  OnboardingProgress,
  OnboardingSkillCategory,
} from "@/types/expert-onboarding";
import { X, Plus, AlertCircle } from "lucide-vue-next";

interface Props {
  progress: OnboardingProgress;
  categories: OnboardingSkillCategory[];
  selected_skill_ids: number[];
}

const props = defineProps<Props>();

const { validate } = useValidator();

interface SkillsForm {
  skill_ids: number[];
}

const form = useForm<SkillsForm>({
  skill_ids: [...props.selected_skill_ids],
});

const { getError } = useFormErrorHandler(form);

const isSkillModalOpen = ref(false);

const getSkillName = (skillId: number): string => {
  for (const category of props.categories) {
    for (const sub of category.sub_categories) {
      const found = sub.skills.find((s) => s.id === skillId);
      if (found) return found.name;
    }
  }
  return "Unknown Skill";
};

const removeSkill = (skillId: number) => {
  const index = form.skill_ids.indexOf(skillId);
  if (index > -1) {
    form.skill_ids.splice(index, 1);
  }
};

const onModalSave = (ids: number[]) => {
  form.skill_ids = [...ids];
  isSkillModalOpen.value = false;
};

const selectedCount = computed(() => form.skill_ids.length);

const currentStep = 3;

const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const saveSkills = () => {
  const isValid = validate(form, skillsSchema, {
    skill_ids: form.skill_ids,
  });
  if (!isValid) return;
  form.put(route("expert.onboarding.skills.save"));
};
</script>

<template>
  <div>
    <Head title="Expert Skills — Konekto" />

    <div
      class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
    >
      <!-- Watermark -->
      <div
        class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]"
      >
        <div
          class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none"
        >
          <span
            v-for="i in 20"
            :key="i"
            class="text-[15vh] font-black text-black tracking-tighter"
          >
            KONEKTO KONEKTO KONEKTO
          </span>
        </div>
      </div>

      <!-- Header -->
      <header
        class="sticky top-0 z-50 w-full bg-[#FDFCF8] border-b-2 border-black px-6 py-4 flex items-center justify-between"
      >
        <Link
          href="/"
          class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity"
        >
          <div
            class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
          >
            <span class="material-symbols-outlined text-[24px]">hub</span>
          </div>
          <h1 class="text-xl font-black tracking-tight uppercase text-black hidden sm:block">
            Konekto.
          </h1>
        </Link>
      </header>

      <!-- Main -->
      <main class="flex-1 w-full mx-auto px-4 py-12 md:py-16 relative z-10 max-w-4xl">
        <div
          class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative"
        >
          <!-- Heading -->
          <div class="mb-10 text-center">
            <h1
              class="text-4xl md:text-5xl font-black uppercase tracking-tighter leading-none mb-4"
            >
              Your
              <span class="text-transparent" style="-webkit-text-stroke: 2px black">
                Expertise
              </span>
            </h1>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Select up to 10 skills that best describe your professional expertise.
            </p>
          </div>

          <!-- Step Indicator -->
          <div class="mb-12 flex items-center justify-center">
            <div class="flex items-center w-full max-w-3xl">
              <template v-for="(step, idx) in steps" :key="step.number">
                <div class="relative flex flex-col items-center shrink-0">
                  <div
                    :class="[
                      'flex items-center justify-center font-bold text-lg',
                      step.number === currentStep
                        ? 'w-10 h-10 border-2 border-black bg-primary text-white shadow-[4px_4px_0px_0px_#000]'
                        : step.number < currentStep
                          ? 'w-10 h-10 border-2 border-black bg-black text-white'
                          : 'w-10 h-10 border-2 border-gray-300 bg-white text-gray-400',
                    ]"
                  >
                    {{ step.number }}
                  </div>
                  <span
                    class="mt-2 text-[9px] font-mono font-bold uppercase tracking-widest hidden sm:block truncate max-w-[60px] text-center"
                    :class="step.number <= currentStep ? 'text-black' : 'text-gray-400'"
                  >
                    {{ step.label }}
                  </span>
                </div>
                <div
                  v-if="idx < steps.length - 1"
                  class="flex-1 h-0.5 mx-2"
                  :class="step.number < currentStep ? 'bg-black' : 'bg-gray-300'"
                ></div>
              </template>
            </div>
          </div>

          <!-- Skills Content -->
          <form @submit.prevent="saveSkills" class="space-y-8">
            <!-- Selected Skills Display -->
            <div class="space-y-3">
              <label class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                Selected Skills
                <span class="text-gray-500 font-normal ml-1">({{ selectedCount }} / 10)</span>
              </label>

              <div
                class="min-h-[80px] border-2 p-4 flex flex-wrap gap-2 items-start content-start"
                :class="getError('skill_ids') ? 'border-red-500 bg-red-50' : 'border-black bg-white'"
              >
                <template v-if="form.skill_ids.length > 0">
                  <span
                    v-for="skillId in form.skill_ids"
                    :key="skillId"
                    class="inline-flex items-center gap-1.5 bg-black text-white px-3 py-1.5 text-xs font-bold uppercase border-2 border-black"
                  >
                    {{ getSkillName(skillId) }}
                    <button
                      type="button"
                      @click="removeSkill(skillId)"
                      class="hover:text-red-400 transition-colors ml-1"
                      :aria-label="`Remove ${getSkillName(skillId)}`"
                    >
                      <X class="w-3 h-3" />
                    </button>
                  </span>
                </template>
                <template v-else>
                  <p class="text-sm text-gray-400 font-medium italic w-full text-center py-4">
                    No expertise selected yet.
                  </p>
                </template>
              </div>

              <div v-if="getError('skill_ids')" class="flex items-center gap-1 text-red-500">
                <AlertCircle class="h-3 w-3" />
                <span class="text-xs font-bold">{{ getError('skill_ids') }}</span>
              </div>
            </div>

            <!-- Open Modal Button -->
            <button
              type="button"
              @click="isSkillModalOpen = true"
              :disabled="selectedCount >= 10"
              class="w-full border-2 border-dashed border-black p-4 font-bold uppercase tracking-widest flex items-center justify-center gap-2 hover:bg-gray-50 transition-all hover:border-solid disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <Plus class="w-5 h-5" />
              Select Skills ({{ selectedCount }} / 10)
            </button>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-4">
              <Link
                :href="route('expert.onboarding.profile')"
                class="border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all text-center"
              >
                ← Back
              </Link>
              <button
                type="submit"
                :disabled="form.processing"
                class="flex-1 bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed"
              >
                {{ form.processing ? "Saving..." : "Save & Continue" }}
              </button>
            </div>
          </form>
        </div>
      </main>
    </div>

    <!-- Skill Modal -->
    <SkillModal
      :show="isSkillModalOpen"
      :categories="categories"
      :initial-selected="form.skill_ids"
      @close="isSkillModalOpen = false"
      @save="onModalSave"
    />
  </div>
</template>
