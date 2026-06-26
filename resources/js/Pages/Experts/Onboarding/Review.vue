<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useValidator } from "@/Composables/useValidator";
import { reviewDetailsSchema } from "@/Schemas/expert";
import type { ReviewExpert } from "@/types/expert-onboarding";
import { Head, router, useForm } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowRight,
  CheckCircle,
  FileCheck,
  Loader2,
  LogOut,
  Plus,
  ShieldCheck,
  X,
} from "lucide-vue-next";
import { computed, ref } from "vue";

interface Props {
  expert: ReviewExpert;
  is_email_verified: boolean;
}

interface ReviewForm {
  education: string;
  certifications: string[];
  languages: string[];
  professional_credential_document: File | null;
}

const props = defineProps<Props>();
const { logout } = useLogout();
const { validate } = useValidator();

const form = useForm<ReviewForm>({
  education: props.expert.education ?? "",
  certifications:
    props.expert.certifications.length > 0
      ? [...props.expert.certifications]
      : [""],
  languages:
    props.expert.languages.length > 0 ? [...props.expert.languages] : [""],
  professional_credential_document: null,
});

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

const addCertification = (): void => {
  if (form.certifications.length >= 10) return;

  form.certifications.push("");
};

const removeCertification = (index: number): void => {
  form.certifications.splice(index, 1);
  if (form.certifications.length === 0) {
    form.certifications.push("");
  }

  form.clearErrors("certifications");
};

const addLanguage = (): void => {
  if (form.languages.length >= 10) return;

  form.languages.push("");
};

const removeLanguage = (index: number): void => {
  form.languages.splice(index, 1);
  if (form.languages.length === 0) {
    form.languages.push("");
  }

  form.clearErrors("languages");
};

const reviewDetailsPayload = (): ReviewForm => {
  return {
    education: form.education,
    certifications: form.certifications
      .map((certification) => certification.trim())
      .filter(Boolean),
    languages: form.languages.map((language) => language.trim()).filter(Boolean),
    professional_credential_document: form.professional_credential_document,
  };
};

const selectCredential = (event: Event): void => {
  const input = event.target as HTMLInputElement;
  form.professional_credential_document = input.files?.[0] ?? null;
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

  form.certifications = payload.certifications;
  form.languages = payload.languages;

  form.post(route("expert.onboarding.submit"), {
    forceFormData: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Additional details and review" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Additional details & review
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Add the professional details our team will review, then confirm your
          application before submitting.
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
              <p class="text-sm font-semibold text-amber-950">
                Verify your email before submitting
              </p>
              <p class="mt-1 text-xs leading-5 text-amber-800">
                We sent the verification link to {{ expert.email }}.
              </p>
              <p
                v-if="verificationSent"
                class="mt-2 flex items-center gap-1 text-xs font-semibold text-green-700">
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
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
            <ShieldCheck class="h-5 w-5" />
          </span>
          <div>
            <h2 class="text-sm font-semibold">Professional review details</h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              These details help our team review your professional background
              before your profile is approved.
            </p>
          </div>
        </div>

        <div class="space-y-6">
          <div class="space-y-2">
            <label for="education" class="text-sm font-semibold">
              Education
              <span class="font-normal text-on-surface-variant">(optional)</span>
            </label>
            <textarea
              id="education"
              v-model="form.education"
              rows="3"
              maxlength="500"
              placeholder="Relevant degree, institution, or training background."
              class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15"></textarea>
            <InputError :message="form.errors.education" />
          </div>

          <div class="grid gap-6 sm:grid-cols-2">
            <section class="space-y-2">
              <div class="flex items-center justify-between gap-4">
                <label
                  for="certification-0"
                  class="text-sm font-semibold">
                  Certifications
                </label>
                <span class="text-xs text-on-surface-variant">
                  {{ form.certifications.length }}/10
                </span>
              </div>
              <div class="space-y-2">
                <div
                  v-for="(_, index) in form.certifications"
                  :key="`certification-${index}`"
                  class="grid grid-cols-[1fr_auto] gap-2">
                  <input
                    :id="`certification-${index}`"
                    v-model="form.certifications[index]"
                    type="text"
                    maxlength="200"
                    :placeholder="
                      index === 0
                        ? 'Professional certificate'
                        : 'Additional certification'
                    "
                    class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15"
                    @input="form.clearErrors('certifications')" />
                  <button
                    type="button"
                    class="flex h-11 w-11 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary"
                    :aria-label="`Remove certification ${index + 1}`"
                    @click="removeCertification(index)">
                    <X class="h-4 w-4" />
                  </button>
                </div>
              </div>
              <button
                type="button"
                :disabled="form.certifications.length >= 10"
                class="inline-flex h-9 items-center gap-2 rounded-lg px-2 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
                @click="addCertification">
                <Plus class="h-4 w-4" />
                Add certification
              </button>
              <InputError :message="form.errors.certifications" />
            </section>

            <section class="space-y-2">
              <div class="flex items-center justify-between gap-4">
                <label for="language-0" class="text-sm font-semibold">
                  Languages
                </label>
                <span class="text-xs text-on-surface-variant">
                  {{ form.languages.length }}/10
                </span>
              </div>
              <div class="space-y-2">
                <div
                  v-for="(_, index) in form.languages"
                  :key="`language-${index}`"
                  class="grid grid-cols-[1fr_auto] gap-2">
                  <input
                    :id="`language-${index}`"
                    v-model="form.languages[index]"
                    type="text"
                    maxlength="50"
                    :placeholder="index === 0 ? 'English' : 'Additional language'"
                    class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15"
                    @input="form.clearErrors('languages')" />
                  <button
                    type="button"
                    class="flex h-11 w-11 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary"
                    :aria-label="`Remove language ${index + 1}`"
                    @click="removeLanguage(index)">
                    <X class="h-4 w-4" />
                  </button>
                </div>
              </div>
              <button
                type="button"
                :disabled="form.languages.length >= 10"
                class="inline-flex h-9 items-center gap-2 rounded-lg px-2 text-xs font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
                @click="addLanguage">
                <Plus class="h-4 w-4" />
                Add language
              </button>
              <InputError :message="form.errors.languages" />
            </section>
          </div>

          <section
            class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4">
            <div class="flex items-start gap-3">
              <FileCheck class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <h3 class="text-sm font-semibold">
                    Professional credential document
                  </h3>
                  <span
                    class="rounded-full bg-surface-container px-2 py-0.5 text-[11px] font-semibold text-on-surface-variant">
                    Required · PDF up to 5 MB
                  </span>
                </div>
                <p class="mt-2 text-xs leading-5 text-on-surface-variant">
                  Upload one document that verifies your expertise, such as a
                  CV, professional certificate, relevant diploma, employment
                  letter, or professional license.
                </p>
                <ul class="mt-3 grid gap-1 text-xs text-on-surface-variant sm:grid-cols-2">
                  <li>CV or current resume</li>
                  <li>Professional certificate</li>
                  <li>Relevant diploma</li>
                  <li>Employment letter</li>
                  <li>Professional license proof</li>
                  <li>Professional portfolio PDF</li>
                </ul>
                <div class="mt-4">
                  <label
                    for="professional_credential_document"
                    class="flex min-h-24 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container px-4 py-5 text-center transition-colors hover:border-primary hover:text-primary">
                    <span class="text-sm font-semibold">
                      Choose or drop a PDF
                    </span>
                    <span
                      v-if="selectedCredentialName"
                      class="mt-1 max-w-full truncate text-xs text-on-surface-variant">
                      {{ selectedCredentialName }}
                    </span>
                  </label>
                  <input
                    id="professional_credential_document"
                    type="file"
                    accept="application/pdf,.pdf"
                    required
                    class="sr-only"
                    @change="selectCredential" />
                </div>
                <InputError
                  :message="form.errors.professional_credential_document"
                  class="mt-2" />
              </div>
            </div>
          </section>
        </div>

        <InputError :message="submitError" class="mt-5" />

        <button
          type="submit"
          :disabled="!canSubmit"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
          <span>
            {{ form.processing ? "Submitting..." : "Submit Application" }}
          </span>
          <ArrowRight v-if="!form.processing" class="h-5 w-5" />
        </button>

        <p
          v-if="!is_email_verified"
          class="mt-3 text-center text-xs font-semibold text-amber-700">
          Email verification is required before submit.
        </p>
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
