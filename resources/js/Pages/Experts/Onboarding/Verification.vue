<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useValidator } from "@/Composables/useValidator";
import { reviewDetailsSchema } from "@/Schemas/expert";
import type {
  EducationItem,
  ReviewExpert,
  WorkExperienceItem,
} from "@/types/expert-onboarding";
import { Head, router, useForm } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowRight,
  Award,
  Briefcase,
  CheckCircle,
  ChevronDown,
  ChevronUp,
  FileCheck,
  Globe,
  GraduationCap,
  Loader2,
  LogOut,
  Plus,
  ShieldCheck,
  Trash2,
  X,
} from "lucide-vue-next";
import { computed, ref } from "vue";

interface Props {
  expert: ReviewExpert;
  is_email_verified: boolean;
}

interface ReviewForm {
  education: EducationItem[];
  certifications: string[];
  work_experiences: WorkExperienceItem[];
  languages: string[];
  professional_credential_document: File | null;
}

const props = defineProps<Props>();
const { logout } = useLogout();
const { validate } = useValidator();
const showOptionalBackground = ref(false);

const form = useForm<ReviewForm>({
  education:
    Array.isArray(props.expert.education) && props.expert.education.length > 0
      ? props.expert.education.map((item) => ({ ...item }))
      : [],
  certifications:
    Array.isArray(props.expert.certifications) &&
    props.expert.certifications.length > 0
      ? props.expert.certifications.map((item) =>
          typeof item === "string" ? item : (item as any).title ?? "",
        )
      : [],
  work_experiences:
    Array.isArray(props.expert.work_experiences) &&
    props.expert.work_experiences.length > 0
      ? props.expert.work_experiences.map((item) => ({
          job_title: item.job_title ?? "",
          company_name: item.company_name ?? "",
          start_year: item.start_year ?? "",
          end_year: item.end_year ?? "",
          summary: item.summary ?? "",
        }))
      : [],
  languages:
    Array.isArray(props.expert.languages) && props.expert.languages.length > 0
      ? [...props.expert.languages]
      : [],
  professional_credential_document: null,
});

const { clearErrorOnBlur, getError } = useFormErrorHandler(form);
const verificationSent = ref(false);

const selectedCredentialName = computed<string | null>(() => {
  return (
    form.professional_credential_document?.name ??
    props.expert.verification_doc_name
  );
});

const canSubmit = computed<boolean>(() => {
  return props.is_email_verified && !form.processing;
});

const submitError = computed<string | undefined>(() => {
  return (form.errors as Record<string, string | undefined>).submit;
});

const addEducation = (): void => {
  if (form.education.length >= 10) return;
  form.education.push({
    institution: "",
    degree: "",
    start_year: "",
    end_year: "",
  });
};

const removeEducation = (index: number): void => {
  form.education.splice(index, 1);
};

const addWorkExperience = (): void => {
  if (form.work_experiences.length >= 10) return;
  form.work_experiences.push({
    job_title: "",
    company_name: "",
    start_year: "",
    end_year: "",
    summary: "",
  });
};

const removeWorkExperience = (index: number): void => {
  form.work_experiences.splice(index, 1);
};

const addCertification = (): void => {
  if (form.certifications.length >= 10) return;
  form.certifications.push("");
};

const removeCertification = (index: number): void => {
  form.certifications.splice(index, 1);
};

const addLanguage = (): void => {
  if (form.languages.length >= 10) return;
  form.languages.push("");
};

const removeLanguage = (index: number): void => {
  form.languages.splice(index, 1);
};

const reviewDetailsPayload = (): ReviewForm => {
  return {
    education: form.education
      .map((item) => ({
        institution: item.institution.trim(),
        degree: item.degree.trim(),
        start_year: item.start_year.trim(),
        end_year: item.end_year.trim(),
      }))
      .filter((item) => item.institution !== "" || item.degree !== ""),
    certifications: form.certifications
      .map((item) => item.trim())
      .filter(Boolean),
    work_experiences: form.work_experiences
      .map((item) => ({
        job_title: item.job_title.trim(),
        company_name: item.company_name.trim(),
        start_year: item.start_year.trim(),
        end_year: item.end_year.trim(),
        summary: item.summary?.trim() ?? "",
      }))
      .filter((item) => item.job_title !== "" || item.company_name !== ""),
    languages: form.languages.map((language) => language.trim()).filter(Boolean),
    professional_credential_document: form.professional_credential_document,
  };
};

const selectCredential = (event: Event): void => {
  const input = event.target as HTMLInputElement;
  form.professional_credential_document = input.files?.[0] ?? null;
  form.clearErrors("professional_credential_document");
};

const resendVerification = (): void => {
  router.post(
    route("verification.send"),
    {},
    {
      onSuccess: () => {
        verificationSent.value = true;
      },
    },
  );
};

const submitApplication = (): void => {
  if (!props.is_email_verified) return;

  const payload = reviewDetailsPayload();

  const isValid = validate(form, reviewDetailsSchema, payload);

  if (!isValid) return;

  form.education = payload.education;
  form.certifications = payload.certifications;
  form.work_experiences = payload.work_experiences;
  form.languages = payload.languages;

  form.post(route("expert.onboarding.submit"), {
    forceFormData: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Document verification and submit" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm text-center">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Document verification
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Upload your professional verification document to complete onboarding and submit for review.
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 5 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="5">
            <span
              v-for="step in 5"
              :key="step"
              class="h-1 rounded-full bg-primary"></span>
          </div>
        </div>
      </header>

      <form
        class="rounded-2xl border border-outline-variant bg-surface-container p-5 shadow-modern-lg sm:p-8"
        @submit.prevent="submitApplication">
        <div
          v-if="!is_email_verified"
          class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4">
          <div class="flex items-start gap-3">
            <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
            <div class="min-w-0 flex-1">
              <h2 class="text-xs font-bold text-amber-900">
                Email verification required
              </h2>
              <p class="mt-1 text-xs leading-5 text-amber-800">
                We sent a link to
                <strong class="font-semibold">{{ props.expert.email }}</strong>. Please verify before submitting.
              </p>
              <p
                v-if="verificationSent"
                class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-emerald-800">
                <CheckCircle class="h-3.5 w-3.5" />
                Verification email sent.
              </p>
            </div>
            <button
              type="button"
              class="shrink-0 text-xs font-semibold text-amber-900 transition-colors hover:text-primary"
              @click="resendVerification">
              Resend
            </button>
          </div>
        </div>

        <div class="mb-5 flex items-start gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <ShieldCheck class="h-5 w-5" />
          </span>
          <div>
            <h2 class="text-sm font-semibold">Verification & Review</h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              Upload your proof of credentials (CV, Certificate, License, or Diploma PDF). Our team will review your application shortly.
            </p>
          </div>
        </div>

        <!-- Document Verification (Main Requirement) -->
        <section
          class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5">
          <div class="flex items-start gap-3">
            <FileCheck class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-semibold">
                  Verification Document <span class="text-error">*</span>
                </h3>
                <span
                  class="rounded-full bg-surface-container px-2 py-0.5 text-[11px] font-semibold text-on-surface-variant">
                  Required · PDF up to 5 MB
                </span>
              </div>
              <p class="mt-2 text-xs leading-5 text-on-surface-variant">
                Upload one PDF document that proves your identity and professional capacity, such as a CV/Resume, Professional Certificate, License, or Diploma.
              </p>

              <div class="mt-4">
                <label
                  for="professional_credential_document"
                  class="flex min-h-28 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-outline-variant bg-surface-container px-4 py-6 text-center transition-colors hover:border-primary hover:bg-primary/5">
                  <FileCheck class="h-8 w-8 text-primary/60 mb-2" />
                  <span class="text-sm font-semibold text-on-surface">
                    Choose or drag a PDF document
                  </span>
                  <span
                    v-if="selectedCredentialName"
                    class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                    Selected: {{ selectedCredentialName }}
                  </span>
                </label>
                <input
                  id="professional_credential_document"
                  type="file"
                  accept="application/pdf,.pdf"
                  class="sr-only"
                  @change="selectCredential" />
              </div>
              <InputError
                :message="getError('professional_credential_document')"
                class="mt-2" />
            </div>
          </div>
        </section>

        <!-- Optional Accordion for Additional Background Details -->
        <div class="mt-6 border-t border-outline-variant/50 pt-4">
          <button
            type="button"
            class="flex w-full items-center justify-between py-2 text-xs font-semibold text-on-surface-variant hover:text-on-surface transition-colors"
            @click="showOptionalBackground = !showOptionalBackground">
            <span class="flex items-center gap-2">
              <GraduationCap class="h-4 w-4 text-primary" />
              Additional Profile Background (Optional — can also be edited later in profile settings)
            </span>
            <ChevronUp v-if="showOptionalBackground" class="h-4 w-4" />
            <ChevronDown v-else class="h-4 w-4" />
          </button>

          <div v-if="showOptionalBackground" class="mt-4 space-y-6">
            <!-- Formal Education -->
            <div class="rounded-xl border border-outline-variant/60 bg-surface-container-lowest p-4 space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                  <GraduationCap class="h-3.5 w-3.5 text-primary" /> Formal Education
                </span>
                <button type="button" class="text-xs font-semibold text-primary hover:underline" @click="addEducation">
                  + Add Education
                </button>
              </div>

              <div v-if="form.education.length === 0" class="text-xs text-on-surface-variant italic">
                No formal education added yet.
              </div>

              <div v-for="(item, index) in form.education" :key="`edu-${index}`" class="space-y-2 border-b border-outline-variant/30 pb-3 last:border-b-0 last:pb-0">
                <div class="flex justify-between items-center">
                  <span class="text-[11px] font-semibold text-primary">#{{ index + 1 }}</span>
                  <button type="button" class="text-xs text-error hover:bg-error/10 px-2 py-0.5 rounded transition-colors" @click="removeEducation(index)">Remove</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                  <input v-model="item.institution" type="text" placeholder="Institution (e.g. Universitas Indonesia)" class="h-9 rounded-lg border border-outline-variant bg-surface p-2 text-xs" />
                  <input v-model="item.degree" type="text" placeholder="Degree (e.g. S1 Teknik Informatika)" class="h-9 rounded-lg border border-outline-variant bg-surface p-2 text-xs" />
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                  <input v-model="item.start_year" type="text" placeholder="Start Year (e.g. 2021)" class="h-9 rounded-lg border border-outline-variant bg-surface p-2 text-xs" />
                  <input v-model="item.end_year" type="text" placeholder="End Year (e.g. 2024)" class="h-9 rounded-lg border border-outline-variant bg-surface p-2 text-xs" />
                </div>
              </div>
            </div>

            <!-- Work Experience List -->
            <div class="rounded-xl border border-outline-variant/60 bg-surface-container-lowest p-4 space-y-4">
              <div class="flex items-center justify-between">
                <div>
                  <h4 class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                    <Briefcase class="h-4 w-4 text-primary" /> Work Experience List
                  </h4>
                  <p class="text-[11px] text-on-surface-variant mt-0.5">
                    Add your career history in chronological order.
                  </p>
                </div>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:bg-primary/10 px-2 py-1 rounded-md transition-colors"
                  @click="addWorkExperience">
                  <Plus class="h-3.5 w-3.5" /> Add Experience
                </button>
              </div>

              <div v-if="form.work_experiences.length === 0" class="text-xs text-on-surface-variant italic py-2">
                No work experience added yet. Click "+ Add Experience" above to add your employment history.
              </div>

              <!-- List of Work Experience items -->
              <div class="space-y-3">
                <div
                  v-for="(item, index) in form.work_experiences"
                  :key="`work-${index}`"
                  class="relative rounded-xl border border-outline-variant/50 bg-surface-container-low/40 p-4 space-y-3 transition-colors hover:border-primary/40">
                  <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                    <div class="flex items-center gap-2">
                      <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">
                        {{ index + 1 }}
                      </span>
                      <span class="text-xs font-bold text-on-surface">
                        {{ item.job_title || 'Position Title' }}
                        <span v-if="item.company_name" class="font-normal text-on-surface-variant">at {{ item.company_name }}</span>
                      </span>
                    </div>
                    <button
                      type="button"
                      class="flex items-center gap-1 text-xs text-error hover:bg-error/10 px-2 py-1 rounded transition-colors"
                      :aria-label="`Remove work experience ${index + 1}`"
                      @click="removeWorkExperience(index)">
                      <Trash2 class="h-3.5 w-3.5" />
                      <span>Remove</span>
                    </button>
                  </div>

                  <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                      <label :for="`work-title-${index}`" class="block text-[11px] font-medium text-on-surface-variant mb-1">
                        Job Title / Position
                      </label>
                      <input
                        :id="`work-title-${index}`"
                        v-model="item.job_title"
                        type="text"
                        placeholder="e.g. Senior Business Consultant"
                        class="h-9 w-full rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none focus:ring-1 focus:ring-tertiary" />
                    </div>

                    <div>
                      <label :for="`work-company-${index}`" class="block text-[11px] font-medium text-on-surface-variant mb-1">
                        Company / Organization
                      </label>
                      <input
                        :id="`work-company-${index}`"
                        v-model="item.company_name"
                        type="text"
                        placeholder="e.g. PT Konekto Indonesia"
                        class="h-9 w-full rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none focus:ring-1 focus:ring-tertiary" />
                    </div>
                  </div>

                  <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                      <label :for="`work-start-${index}`" class="block text-[11px] font-medium text-on-surface-variant mb-1">
                        Start Year
                      </label>
                      <input
                        :id="`work-start-${index}`"
                        v-model="item.start_year"
                        type="text"
                        placeholder="e.g. 2021"
                        class="h-9 w-full rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none focus:ring-1 focus:ring-tertiary" />
                    </div>

                    <div>
                      <label :for="`work-end-${index}`" class="block text-[11px] font-medium text-on-surface-variant mb-1">
                        End Year
                      </label>
                      <input
                        :id="`work-end-${index}`"
                        v-model="item.end_year"
                        type="text"
                        placeholder="e.g. Present or 2024"
                        class="h-9 w-full rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none focus:ring-1 focus:ring-tertiary" />
                    </div>
                  </div>

                  <div>
                    <label :for="`work-summary-${index}`" class="block text-[11px] font-medium text-on-surface-variant mb-1">
                      Summary of Responsibilities (Optional)
                    </label>
                    <textarea
                      :id="`work-summary-${index}`"
                      v-model="item.summary"
                      rows="2"
                      placeholder="Key achievements, domain focus, or core responsibilities."
                      class="w-full rounded-lg border border-outline-variant bg-surface p-2.5 text-xs focus:border-tertiary focus:outline-none focus:ring-1 focus:ring-tertiary"></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Certifications & Languages -->
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="rounded-xl border border-outline-variant/60 bg-surface-container-lowest p-4 space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                    <Award class="h-3.5 w-3.5 text-primary" /> Certifications
                  </span>
                  <button type="button" class="text-xs font-semibold text-primary hover:underline" @click="addCertification">
                    + Add Certification
                  </button>
                </div>
                <div v-if="form.certifications.length === 0" class="text-xs text-on-surface-variant italic">
                  No certifications added yet.
                </div>
                <div v-for="(_, index) in form.certifications" :key="`cert-${index}`" class="flex gap-2">
                  <input
                    v-model="form.certifications[index]"
                    type="text"
                    placeholder="Certification Title (e.g. Certified Coach)"
                    class="h-9 flex-1 rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none" />
                  <button type="button" class="text-xs text-error hover:bg-error/10 px-2 rounded transition-colors" @click="removeCertification(index)">
                    <X class="h-4 w-4" />
                  </button>
                </div>
              </div>

              <div class="rounded-xl border border-outline-variant/60 bg-surface-container-lowest p-4 space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                    <Globe class="h-3.5 w-3.5 text-primary" /> Languages Spoken
                  </span>
                  <button type="button" class="text-xs font-semibold text-primary hover:underline" @click="addLanguage">
                    + Add Language
                  </button>
                </div>
                <div v-if="form.languages.length === 0" class="text-xs text-on-surface-variant italic">
                  No languages added yet.
                </div>
                <div v-for="(_, index) in form.languages" :key="`lang-${index}`" class="flex gap-2">
                  <input
                    v-model="form.languages[index]"
                    type="text"
                    placeholder="Language (e.g. Bahasa Indonesia)"
                    class="h-9 flex-1 rounded-lg border border-outline-variant bg-surface px-3 text-xs focus:border-tertiary focus:outline-none" />
                  <button type="button" class="text-xs text-error hover:bg-error/10 px-2 rounded transition-colors" @click="removeLanguage(index)">
                    <X class="h-4 w-4" />
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <InputError :message="submitError" class="mt-5" />

        <button
          type="submit"
          :disabled="!canSubmit"
          class="mt-6 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-bold text-on-primary shadow-modern-sm transition-all hover:bg-primary/90 hover:shadow-modern-md focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-50">
          <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
          <template v-else>
            Submit application for review
            <ArrowRight class="h-4 w-4" />
          </template>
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
  </main>
</template>