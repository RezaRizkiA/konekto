<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useValidator } from "@/Composables/useValidator";
import { profileSchema } from "@/Schemas/expert";
import type { OnboardingExpertProfile } from "@/types/expert-onboarding";
import { Head, useForm } from "@inertiajs/vue3";
import {
  ArrowRight,
  Briefcase,
  Clock,
  Linkedin,
  Link as LinkIcon,
  Loader2,
  LogOut,
} from "lucide-vue-next";
import { computed } from "vue";

interface Props {
  expert: OnboardingExpertProfile;
}

interface ProfileForm {
  profession: string;
  linkedin_url: string;
  portfolio_url: string;
  years_of_experience: string;
  bio: string;
}

const props = defineProps<Props>();
const { validate } = useValidator();
const { logout } = useLogout();

const form = useForm<ProfileForm>({
  profession: props.expert.profession ?? "",
  linkedin_url: props.expert.linkedin_url ?? "",
  portfolio_url: props.expert.portfolio_url ?? "",
  years_of_experience: props.expert.years_of_experience?.toString() ?? "",
  bio: props.expert.bio ?? "",
});

const { clearErrorOnBlur, getError } = useFormErrorHandler(form);
const bioLength = computed(() => form.bio.length);

const fieldClass = (field: keyof ProfileForm): string[] => [
  "h-12 w-full rounded-lg border bg-surface-container-lowest px-4 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2",
  getError(field)
    ? "border-error focus:border-error focus:ring-error/10"
    : "border-outline-variant focus:border-tertiary focus:ring-tertiary/15",
];

const saveProfile = (): void => {
  const isValid = validate(form, profileSchema, {
    profession: form.profession,
    linkedin_url: form.linkedin_url,
    portfolio_url: form.portfolio_url,
    years_of_experience: form.years_of_experience,
    bio: form.bio,
  });

  if (!isValid) return;

  form.put(route("expert.onboarding.profile.save"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Set up your expert profile" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Welcome to Konekto!
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Tell clients about your expertise and experience. Complete this step
          before continuing to your skills.
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 1 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="1">
            <span class="h-1 rounded-full bg-primary"></span>
            <span
              v-for="step in 4"
              :key="step"
              class="h-1 rounded-full bg-outline-variant"></span>
          </div>
        </div>
      </header>

      <form
        class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-lg sm:p-8"
        @submit.prevent="saveProfile">
        <div class="grid gap-6 sm:grid-cols-3">
          <div class="space-y-2 sm:col-span-2">
            <label for="profession" class="text-sm font-semibold">
              Profession or title
            </label>
            <div class="relative">
              <input
                id="profession"
                v-model="form.profession"
                type="text"
                required
                autocomplete="organization-title"
                placeholder="Senior Product Designer"
                :class="[...fieldClass('profession'), 'pr-11']"
                @blur="clearErrorOnBlur('profession')" />
              <Briefcase
                class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <InputError :message="getError('profession')" />
          </div>

          <div class="space-y-2">
            <label for="years_of_experience" class="text-sm font-semibold">
              Years of experience
            </label>
            <div class="relative">
              <input
                id="years_of_experience"
                v-model="form.years_of_experience"
                type="number"
                required
                min="1"
                max="50"
                placeholder="5"
                :class="[...fieldClass('years_of_experience'), 'pr-11']"
                @blur="clearErrorOnBlur('years_of_experience')" />
              <Clock
                class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <InputError :message="getError('years_of_experience')" />
          </div>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
          <div class="space-y-2">
            <label for="linkedin_url" class="text-sm font-semibold">
              LinkedIn URL
            </label>
            <div class="relative">
              <input
                id="linkedin_url"
                v-model="form.linkedin_url"
                type="url"
                required
                autocomplete="url"
                placeholder="https://linkedin.com/in/your-profile"
                :class="[...fieldClass('linkedin_url'), 'pr-11']"
                @blur="clearErrorOnBlur('linkedin_url')" />
              <Linkedin
                class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <InputError :message="getError('linkedin_url')" />
          </div>

          <div class="space-y-2">
            <label for="portfolio_url" class="text-sm font-semibold">
              Portfolio URL
              <span class="font-normal text-on-surface-variant">(optional)</span>
            </label>
            <div class="relative">
              <input
                id="portfolio_url"
                v-model="form.portfolio_url"
                type="url"
                autocomplete="url"
                placeholder="https://yourportfolio.com"
                :class="[...fieldClass('portfolio_url'), 'pr-11']"
                @blur="clearErrorOnBlur('portfolio_url')" />
              <LinkIcon
                class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <InputError :message="getError('portfolio_url')" />
          </div>
        </div>

        <div class="mt-6 space-y-2">
          <div class="flex items-center justify-between gap-4">
            <label for="bio" class="text-sm font-semibold">
              Professional bio
            </label>
            <span
              class="text-xs text-on-surface-variant"
              :class="{ 'text-error': bioLength > 2000 }">
              {{ bioLength }} / 2000
            </span>
          </div>
          <textarea
            id="bio"
            v-model="form.bio"
            required
            rows="6"
            maxlength="2000"
            placeholder="Describe your background, achievements, and the problems you help clients solve."
            :class="[...fieldClass('bio'), 'h-auto resize-y py-3']"
            @blur="clearErrorOnBlur('bio')"></textarea>
          <p class="text-xs text-on-surface-variant">
            Minimum 50 characters. This will appear on your public profile.
          </p>
          <InputError :message="getError('bio')" />
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
          <span>{{ form.processing ? "Saving profile..." : "Next Step" }}</span>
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
  </main>
</template>
