<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { profileSchema } from "@/Schemas/expert";
import type { OnboardingProgress, OnboardingExpertProfile } from "@/types/expert-onboarding";
import {
  Briefcase,
  Linkedin,
  Link as LinkIcon,
  Clock,
  FileText,
  Plus,
  X,
  GraduationCap,
  Award,
  Globe,
} from "lucide-vue-next";

interface Props {
  progress: OnboardingProgress;
  expert: OnboardingExpertProfile;
}

const props = defineProps<Props>();

const { validate } = useValidator();

interface ProfileForm {
  profession: string;
  linkedin_url: string;
  portfolio_url: string;
  years_of_experience: string;
  bio: string;
  education: string;
  certifications: string[];
  languages: string[];
  verification_doc: File | null;
}

const form = useForm<ProfileForm>({
  profession: props.expert.profession ?? "",
  linkedin_url: props.expert.linkedin_url ?? "",
  portfolio_url: props.expert.portfolio_url ?? "",
  years_of_experience: props.expert.years_of_experience?.toString() ?? "",
  bio: props.expert.bio ?? "",
  education: props.expert.education ?? "",
  certifications: [...props.expert.certifications],
  languages: [...props.expert.languages],
  verification_doc: null,
});

const { clearErrorOnBlur, getError } = useFormErrorHandler(form);

const newCertification = ref("");
const newLanguage = ref("");
const isDraggingOver = ref(false);

const addCertification = () => {
  const val = newCertification.value.trim();
  if (val && form.certifications.length < 10) {
    form.certifications.push(val);
    newCertification.value = "";
  }
};

const removeCertification = (index: number) => {
  form.certifications.splice(index, 1);
};

const addLanguage = () => {
  const val = newLanguage.value.trim();
  if (val && form.languages.length < 5) {
    form.languages.push(val);
    newLanguage.value = "";
  }
};

const removeLanguage = (index: number) => {
  form.languages.splice(index, 1);
};

const processFile = (file: File) => {
  if (file.type !== "application/pdf") {
    form.setError("verification_doc", "File harus berupa PDF");
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    form.setError("verification_doc", "Ukuran file maksimal 5MB");
    return;
  }
  form.clearErrors("verification_doc");
  form.verification_doc = file;
};

const handleFileUpload = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;
  processFile(file);
  target.value = "";
};

const handleDrop = (event: DragEvent) => {
  isDraggingOver.value = false;
  const file = event.dataTransfer?.files?.[0];
  if (!file) return;
  processFile(file);
};

const removeFile = () => {
  form.verification_doc = null;
  form.clearErrors("verification_doc");
  const input = document.getElementById("verification_doc") as HTMLInputElement;
  if (input) input.value = "";
};

const formatFileSize = (bytes: number): string => {
  if (bytes === 0) return "0 Bytes";
  const k = 1024;
  const sizes = ["Bytes", "KB", "MB", "GB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + sizes[i];
};

const bioLength = computed(() => form.bio.length);

const currentStep = 2;

const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const saveProfile = () => {
  const isValid = validate(form, profileSchema, {
    profession: form.profession,
    linkedin_url: form.linkedin_url,
    portfolio_url: form.portfolio_url,
    years_of_experience: form.years_of_experience,
    bio: form.bio,
    education: form.education,
    certifications: form.certifications,
    languages: form.languages,
    verification_doc: form.verification_doc,
  });
  if (!isValid) return;
  form.put(route("expert.onboarding.profile.save"), { forceFormData: true });
};
</script>

<template>
  <div>
    <Head title="Expert Profile — Konekto" />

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
      <main class="flex-1 w-full mx-auto px-4 py-12 md:py-16 relative z-10 max-w-5xl">
        <div
          class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative"
        >
          <!-- Heading -->
          <div class="mb-10 text-center">
            <h1
              class="text-4xl md:text-5xl font-black uppercase tracking-tighter leading-none mb-4"
            >
              Your Expert
              <span class="text-transparent" style="-webkit-text-stroke: 2px black">
                Profile
              </span>
            </h1>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Tell clients about your expertise, experience, and background.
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

          <!-- Form -->
          <form @submit.prevent="saveProfile" class="space-y-8">
            <!-- Profession + Years -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div class="space-y-2 md:col-span-2">
                <label
                  for="profession"
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                >
                  Profession / Title
                </label>
                <div class="relative group">
                  <input
                    id="profession"
                    v-model="form.profession"
                    type="text"
                    placeholder="e.g. Senior Software Engineer"
                    @blur="clearErrorOnBlur('profession')"
                    :class="[
                      'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                      getError('profession') ? 'border-red-500 ring-2 ring-red-200' : '',
                    ]"
                  />
                  <div
                    class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                  >
                    <Briefcase class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError :message="getError('profession')" />
              </div>

              <div class="space-y-2">
                <label
                  for="years_of_experience"
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                >
                  Years Exp.
                </label>
                <div class="relative group">
                  <input
                    id="years_of_experience"
                    v-model="form.years_of_experience"
                    type="number"
                    min="1"
                    max="50"
                    placeholder="e.g. 5"
                    @blur="clearErrorOnBlur('years_of_experience')"
                    :class="[
                      'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                      getError('years_of_experience') ? 'border-red-500 ring-2 ring-red-200' : '',
                    ]"
                  />
                  <div
                    class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                  >
                    <Clock class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError :message="getError('years_of_experience')" />
              </div>
            </div>

            <!-- LinkedIn + Portfolio -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-2">
                <label
                  for="linkedin_url"
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                >
                  LinkedIn URL
                </label>
                <div class="relative group">
                  <input
                    id="linkedin_url"
                    v-model="form.linkedin_url"
                    type="url"
                    placeholder="https://linkedin.com/in/yourprofile"
                    @blur="clearErrorOnBlur('linkedin_url')"
                    :class="[
                      'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                      getError('linkedin_url') ? 'border-red-500 ring-2 ring-red-200' : '',
                    ]"
                  />
                  <div
                    class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                  >
                    <Linkedin class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError :message="getError('linkedin_url')" />
              </div>

              <div class="space-y-2">
                <label
                  for="portfolio_url"
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                >
                  Portfolio URL
                  <span class="text-gray-400 font-normal normal-case ml-1">(optional)</span>
                </label>
                <div class="relative group">
                  <input
                    id="portfolio_url"
                    v-model="form.portfolio_url"
                    type="url"
                    placeholder="https://yourportfolio.com"
                    @blur="clearErrorOnBlur('portfolio_url')"
                    :class="[
                      'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                      getError('portfolio_url') ? 'border-red-500 ring-2 ring-red-200' : '',
                    ]"
                  />
                  <div
                    class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                  >
                    <LinkIcon class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError :message="getError('portfolio_url')" />
              </div>
            </div>

            <!-- Bio -->
            <div class="space-y-2">
              <label
                for="bio"
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
              >
                Professional Bio
              </label>
              <textarea
                id="bio"
                v-model="form.bio"
                rows="5"
                placeholder="Describe your professional background, achievements, and what makes you an expert in your field..."
                @blur="clearErrorOnBlur('bio')"
                :class="[
                  'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all resize-none',
                  getError('bio') ? 'border-red-500 ring-2 ring-red-200' : '',
                ]"
              ></textarea>
              <div class="flex items-center justify-between">
                <InputError :message="getError('bio')" />
                <span
                  class="text-[10px] font-mono text-gray-500 uppercase ml-auto"
                  :class="bioLength > 1800 ? 'text-amber-600' : ''"
                >
                  {{ bioLength }} / 2000
                </span>
              </div>
            </div>

            <!-- Education -->
            <div class="space-y-2">
              <label
                for="education"
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
              >
                Education
                <span class="text-gray-400 font-normal normal-case ml-1">(optional)</span>
              </label>
              <div class="relative group">
                <input
                  id="education"
                  v-model="form.education"
                  type="text"
                  placeholder="e.g. S1 Teknik Informatika, Universitas Indonesia"
                  @blur="clearErrorOnBlur('education')"
                  :class="[
                    'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                    getError('education') ? 'border-red-500 ring-2 ring-red-200' : '',
                  ]"
                />
                <div
                  class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                >
                  <GraduationCap class="h-5 w-5 text-black" />
                </div>
              </div>
              <InputError :message="getError('education')" />
            </div>

            <!-- Certifications -->
            <div class="space-y-3">
              <label class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                Certifications
                <span class="text-gray-400 font-normal normal-case ml-1"
                  >(optional, max 10)</span
                >
              </label>
              <div v-if="form.certifications.length > 0" class="flex flex-wrap gap-2">
                <span
                  v-for="(cert, idx) in form.certifications"
                  :key="idx"
                  class="inline-flex items-center gap-1.5 bg-black text-white px-3 py-1.5 text-xs font-bold uppercase border-2 border-black"
                >
                  <Award class="h-3 w-3 shrink-0" />
                  {{ cert }}
                  <button
                    type="button"
                    @click="removeCertification(idx)"
                    class="ml-1 hover:text-red-400 transition-colors"
                    :aria-label="`Remove ${cert}`"
                  >
                    <X class="h-3 w-3" />
                  </button>
                </span>
              </div>
              <div class="flex gap-2">
                <input
                  v-model="newCertification"
                  type="text"
                  placeholder="e.g. AWS Certified Solutions Architect"
                  @keydown.enter.prevent="addCertification"
                  :class="[
                    'flex-1 border-2 border-black bg-white p-3 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all',
                    form.certifications.length >= 10 ? 'opacity-50 cursor-not-allowed' : '',
                  ]"
                  :disabled="form.certifications.length >= 10"
                />
                <button
                  type="button"
                  @click="addCertification"
                  :disabled="form.certifications.length >= 10"
                  class="border-2 border-black p-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <Plus class="h-5 w-5" />
                </button>
              </div>
            </div>

            <!-- Languages -->
            <div class="space-y-3">
              <label class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                Languages
                <span class="text-gray-400 font-normal normal-case ml-1">(optional, max 5)</span>
              </label>
              <div v-if="form.languages.length > 0" class="flex flex-wrap gap-2">
                <span
                  v-for="(lang, idx) in form.languages"
                  :key="idx"
                  class="inline-flex items-center gap-1.5 bg-black text-white px-3 py-1.5 text-xs font-bold uppercase border-2 border-black"
                >
                  <Globe class="h-3 w-3 shrink-0" />
                  {{ lang }}
                  <button
                    type="button"
                    @click="removeLanguage(idx)"
                    class="ml-1 hover:text-red-400 transition-colors"
                    :aria-label="`Remove ${lang}`"
                  >
                    <X class="h-3 w-3" />
                  </button>
                </span>
              </div>
              <div class="flex gap-2">
                <input
                  v-model="newLanguage"
                  type="text"
                  placeholder="e.g. Bahasa Indonesia"
                  @keydown.enter.prevent="addLanguage"
                  :class="[
                    'flex-1 border-2 border-black bg-white p-3 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all',
                    form.languages.length >= 5 ? 'opacity-50 cursor-not-allowed' : '',
                  ]"
                  :disabled="form.languages.length >= 5"
                />
                <button
                  type="button"
                  @click="addLanguage"
                  :disabled="form.languages.length >= 5"
                  class="border-2 border-black p-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <Plus class="h-5 w-5" />
                </button>
              </div>
            </div>

            <!-- Verification Document -->
            <div class="space-y-2">
              <label
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                for="verification_doc"
              >
                Verification Document
                <span class="text-gray-400 font-normal normal-case ml-1"
                  >(optional, PDF max 5MB)</span
                >
              </label>
              <div
                class="border-2 border-black bg-white p-6 transition-all"
                :class="{
                  'border-red-500 bg-red-50': getError('verification_doc'),
                  'border-primary shadow-[4px_4px_0px_0px_#135bec]': isDraggingOver,
                  'hover:shadow-[4px_4px_0px_0px_#000]': !isDraggingOver,
                }"
                @dragover.prevent="isDraggingOver = true"
                @dragleave.prevent="isDraggingOver = false"
                @drop.prevent="handleDrop"
              >
                <label
                  for="verification_doc"
                  class="flex flex-col items-center justify-center cursor-pointer"
                >
                  <input
                    type="file"
                    id="verification_doc"
                    @change="handleFileUpload"
                    accept=".pdf,application/pdf"
                    class="hidden"
                  />
                  <div
                    class="w-16 h-16 border-2 border-black bg-white flex items-center justify-center mb-4 shadow-[4px_4px_0px_0px_#000]"
                  >
                    <FileText class="h-8 w-8 text-black" />
                  </div>
                  <p class="text-sm font-bold uppercase tracking-wide text-black mb-1">
                    {{ form.verification_doc ? form.verification_doc.name : "Click or drag to upload" }}
                  </p>
                  <p class="text-xs text-gray-500 font-mono uppercase">
                    {{
                      form.verification_doc
                        ? formatFileSize(form.verification_doc.size)
                        : "PDF format only · max 5MB"
                    }}
                  </p>
                </label>

                <div v-if="form.verification_doc" class="mt-4 pt-4 border-t-2 border-black">
                  <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                      <FileText class="h-5 w-5 text-black shrink-0" />
                      <span class="text-sm font-bold truncate max-w-xs">
                        {{ form.verification_doc.name }}
                      </span>
                      <span class="text-xs text-gray-500 font-mono shrink-0">
                        ({{ formatFileSize(form.verification_doc.size) }})
                      </span>
                    </div>
                    <button
                      type="button"
                      @click.prevent="removeFile"
                      class="text-red-500 hover:text-red-700 font-bold text-xs uppercase flex items-center gap-1 shrink-0"
                    >
                      <X class="h-4 w-4" />
                      Remove
                    </button>
                  </div>
                </div>
              </div>
              <InputError :message="getError('verification_doc')" />
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-4">
              <Link
                :href="route('expert.onboarding.review')"
                class="border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all text-center"
              >
                Skip for now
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
  </div>
</template>
