<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { step1Schema } from "@/Schemas/expert";
import type { MarketingLayoutPageProps } from "@/types";
import {
  AlertCircle,
  ArrowRight,
  CalendarCheck2,
  Check,
  ChevronLeft,
  Clock3,
  Eye,
  EyeOff,
  Loader2,
  Mail,
  Podcast,
  ShieldCheck,
  Sparkles,
  User,
  Users,
} from "lucide-vue-next";

interface AccountSetupForm {
  name: string;
  email: string;
  password: string;
  website: string;
}

const page = usePage<MarketingLayoutPageProps>();
const { validate } = useValidator();

const form = useForm<AccountSetupForm>({
  name: "",
  email: "",
  password: "",
  website: "",
});

const hasEmailErrors = computed<boolean>(() =>
  ["name", "email", "password", "website"].some(
    (field) => typeof page.props.errors?.[field] === "string",
  ),
);
const oauthError = computed<string | null>(
  () => page.props.errors?.oauth ?? null,
);
const isEmailRegistration = ref<boolean>(hasEmailErrors.value);
const showPassword = ref<boolean>(false);

const { clearErrorOnBlur, getError } = useFormErrorHandler(form);

const currentStep = 1;
const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const benefits = [
  "Showcase your expertise to the right clients",
  "Set your own availability and consultation packages",
  "Manage every session from one focused workspace",
];

const createAccount = (): void => {
  const isValid = validate(form, step1Schema, {
    name: form.name,
    email: form.email,
    password: form.password,
    website: form.website,
  });

  if (!isValid) {
    return;
  }

  form.post(route("register.expert.store"));
};
</script>

<template>
  <Head title="Join as Expert" />

  <main
    class="min-h-screen bg-surface-container-lowest font-jakarta text-on-surface selection:bg-primary selection:text-on-primary lg:grid lg:grid-cols-[minmax(0,0.9fr)_minmax(560px,1.1fr)]"
  >
    <section
      class="flex min-h-screen flex-col px-6 py-7 sm:px-10 lg:px-14 xl:px-20"
    >
      <Link
        :href="route('welcome')"
        class="flex w-fit items-center gap-3"
        aria-label="Konekto home"
      >
        <span
          class="flex h-10 w-10 items-center justify-center rounded-lg bg-tertiary text-on-tertiary shadow-modern-md"
        >
          <Podcast class="h-5 w-5" />
        </span>
        <span class="text-xl font-black tracking-tight uppercase">Konekto</span>
      </Link>

      <div class="flex flex-1 items-center justify-center py-12 lg:py-16">
        <div class="w-full max-w-lg">
          <template v-if="!isEmailRegistration">
            <div
              class="mb-6 inline-flex items-center gap-2 rounded-full bg-surface-container px-3 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-on-surface-variant"
            >
              <Sparkles class="h-3.5 w-3.5 text-tertiary" />
              Expert network
            </div>

            <h1
              class="text-4xl font-black leading-tight tracking-tight text-on-surface sm:text-5xl"
            >
              Build your consulting business with Konekto.
            </h1>
            <p
              class="mt-5 max-w-md text-base leading-7 text-on-surface-variant"
            >
              Create your expert account and turn your experience into focused,
              bookable consultations.
            </p>

            <div
              v-if="oauthError"
              role="alert"
              class="mt-7 flex items-start gap-2 rounded-lg border border-error/20 bg-error-container px-4 py-3 text-sm font-semibold text-on-error-container"
            >
              <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
              <span>{{ oauthError }}</span>
            </div>

            <div class="mt-9 grid gap-3">
              <a
                :href="route('auth.google.expert.redirect')"
                class="flex h-14 items-center justify-center gap-3 rounded-lg bg-primary px-5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
              >
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                    fill="#4285F4"
                  />
                  <path
                    d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                    fill="#34A853"
                  />
                  <path
                    d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                    fill="#FBBC05"
                  />
                  <path
                    d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                    fill="#EA4335"
                  />
                </svg>
                Continue with Google
              </a>

              <div class="flex items-center gap-4 py-2">
                <div class="h-px flex-1 bg-outline-variant"></div>
                <span class="text-xs font-medium text-on-surface-variant">
                  or
                </span>
                <div class="h-px flex-1 bg-outline-variant"></div>
              </div>

              <button
                type="button"
                class="flex h-14 items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary"
                @click="isEmailRegistration = true"
              >
                <Mail class="h-5 w-5" />
                Continue with email
              </button>
            </div>

            <div class="mt-9 space-y-3">
              <div
                v-for="benefit in benefits"
                :key="benefit"
                class="flex items-start gap-3 text-sm text-on-surface-variant"
              >
                <span
                  class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-tertiary text-on-tertiary"
                >
                  <Check class="h-3 w-3 stroke-3" />
                </span>
                <span>{{ benefit }}</span>
              </div>
            </div>
          </template>

          <template v-else>
            <button
              type="button"
              class="mb-7 inline-flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
              @click="isEmailRegistration = false"
            >
              <ChevronLeft class="h-4 w-4" />
              Back to sign up options
            </button>

            <div>
              <p
                class="text-sm font-bold uppercase tracking-[0.2em] text-tertiary"
              >
                Step 1 of 6
              </p>
              <h1
                class="mt-3 text-3xl font-black tracking-tight text-on-surface sm:text-4xl"
              >
                Create your expert account
              </h1>
              <p class="mt-3 text-base text-on-surface-variant">
                Start with your login details. Your professional profile comes
                next.
              </p>
            </div>

            <div class="my-8 flex items-center">
              <template v-for="(step, index) in steps" :key="step.number">
                <div
                  class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                  :class="
                    step.number === currentStep
                      ? 'bg-primary text-on-primary'
                      : 'border border-outline-variant bg-surface-container-low text-on-surface-variant'
                  "
                  :aria-label="step.label"
                >
                  {{ step.number }}
                </div>
                <div
                  v-if="index < steps.length - 1"
                  class="mx-1.5 h-px flex-1 bg-outline-variant"
                ></div>
              </template>
            </div>

            <form class="space-y-5" @submit.prevent="createAccount">
              <input
                id="website"
                v-model="form.website"
                type="text"
                name="website"
                tabindex="-1"
                autocomplete="off"
                class="hidden"
                aria-hidden="true"
              />

              <div class="space-y-2">
                <label
                  for="name"
                  class="text-sm font-semibold text-on-surface-variant"
                >
                  Full name
                </label>
                <div class="relative">
                  <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    placeholder="Your full name"
                    autocomplete="name"
                    :aria-invalid="Boolean(getError('name'))"
                    @blur="clearErrorOnBlur('name')"
                    :class="[
                      'h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2',
                      getError('name')
                        ? 'border-error focus:border-error focus:ring-error/10'
                        : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15',
                    ]"
                  />
                  <User
                    class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant"
                  />
                </div>
                <p
                  v-if="getError('name')"
                  role="alert"
                  class="flex items-center gap-1.5 text-xs font-medium text-error"
                >
                  <AlertCircle class="h-3.5 w-3.5" />
                  {{ getError("name") }}
                </p>
              </div>

              <div class="space-y-2">
                <label
                  for="email"
                  class="text-sm font-semibold text-on-surface-variant"
                >
                  Email address
                </label>
                <div class="relative">
                  <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="you@example.com"
                    autocomplete="email"
                    :aria-invalid="Boolean(getError('email'))"
                    @blur="clearErrorOnBlur('email')"
                    :class="[
                      'h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2',
                      getError('email')
                        ? 'border-error focus:border-error focus:ring-error/10'
                        : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15',
                    ]"
                  />
                  <Mail
                    class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant"
                  />
                </div>
                <p
                  v-if="getError('email')"
                  role="alert"
                  class="flex items-center gap-1.5 text-xs font-medium text-error"
                >
                  <AlertCircle class="h-3.5 w-3.5" />
                  {{ getError("email") }}
                </p>
              </div>

              <div class="space-y-2">
                <label
                  for="password"
                  class="text-sm font-semibold text-on-surface-variant"
                >
                  Password
                </label>
                <div class="relative">
                  <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="Min. 8 characters"
                    autocomplete="new-password"
                    :aria-invalid="Boolean(getError('password'))"
                    @blur="clearErrorOnBlur('password')"
                    :class="[
                      'h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2',
                      getError('password')
                        ? 'border-error focus:border-error focus:ring-error/10'
                        : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15',
                    ]"
                  />
                  <button
                    type="button"
                    class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    :aria-label="
                      showPassword ? 'Hide password' : 'Show password'
                    "
                    @click="showPassword = !showPassword"
                  >
                    <EyeOff v-if="showPassword" class="h-5 w-5" />
                    <Eye v-else class="h-5 w-5" />
                  </button>
                </div>
                <p
                  v-if="getError('password')"
                  role="alert"
                  class="flex items-center gap-1.5 text-xs font-medium text-error"
                >
                  <AlertCircle class="h-3.5 w-3.5" />
                  {{ getError("password") }}
                </p>
                <p class="text-xs text-on-surface-variant">
                  Min 8 chars · 1 uppercase · 1 number · 1 special character
                </p>
              </div>

              <button
                type="submit"
                :disabled="form.processing"
                class="flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
              >
                <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
                <span>
                  {{ form.processing ? "Creating account..." : "Continue" }}
                </span>
                <ArrowRight v-if="!form.processing" class="h-5 w-5" />
              </button>
            </form>
          </template>

          <p class="mt-9 text-sm leading-6 text-on-surface-variant">
            Already have an account?
            <Link
              :href="route('login')"
              class="font-semibold text-primary underline underline-offset-4 transition-colors hover:text-tertiary"
            >
              Sign in
            </Link>
          </p>
          <p class="mt-2 text-xs leading-5 text-on-surface-variant">
            By continuing, you agree to Konekto's Terms of Service and Privacy
            Policy.
          </p>
        </div>
      </div>
    </section>

    <aside
      class="relative hidden min-h-screen overflow-hidden bg-surface-container-low p-8 lg:flex xl:p-12"
      aria-label="Expert workspace preview"
    >
      <div
        class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-tertiary/10 blur-3xl"
        aria-hidden="true"
      ></div>
      <div
        class="absolute -bottom-20 left-10 h-72 w-72 rounded-full bg-primary/10 blur-3xl"
        aria-hidden="true"
      ></div>

      <div
        class="relative my-auto w-full overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
      >
        <div
          class="flex items-center justify-between border-b border-outline-variant px-6 py-5"
        >
          <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-tertiary">
              Expert workspace
            </p>
            <h2 class="mt-1 text-xl font-bold text-on-surface">
              Your consulting, organized.
            </h2>
          </div>
          <div
            class="flex h-11 w-11 items-center justify-center rounded-lg bg-primary text-on-primary"
          >
            <Sparkles class="h-5 w-5" />
          </div>
        </div>

        <div class="grid gap-5 p-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(220px,0.65fr)]">
          <div
            class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest"
          >
            <div
              class="flex items-center justify-between border-b border-outline-variant bg-surface-container-low px-5 py-4"
            >
              <div>
                <p class="text-sm font-bold text-on-surface">
                  Upcoming consultations
                </p>
                <p class="mt-1 text-xs text-on-surface-variant">
                  Your next client sessions
                </p>
              </div>
              <span
                class="rounded-full bg-tertiary/15 px-3 py-1 text-xs font-bold text-tertiary"
              >
                3 scheduled
              </span>
            </div>

            <div class="divide-y divide-outline-variant">
              <div class="flex items-center gap-4 px-5 py-4">
                <div
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-bold text-on-primary"
                >
                  NL
                </div>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-bold text-on-surface">
                    Growth strategy review
                  </p>
                  <p class="mt-1 truncate text-xs text-on-surface-variant">
                    Nadia Lee · Today
                  </p>
                </div>
                <span
                  class="flex items-center gap-1.5 text-xs font-semibold text-on-surface"
                >
                  <Clock3 class="h-3.5 w-3.5 text-tertiary" />
                  10:30
                </span>
              </div>

              <div class="flex items-center gap-4 px-5 py-4">
                <div
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-tertiary text-sm font-bold text-on-tertiary"
                >
                  AR
                </div>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-bold text-on-surface">
                    Product leadership session
                  </p>
                  <p class="mt-1 truncate text-xs text-on-surface-variant">
                    Adam Rahman · Tomorrow
                  </p>
                </div>
                <span
                  class="flex items-center gap-1.5 text-xs font-semibold text-on-surface"
                >
                  <Clock3 class="h-3.5 w-3.5 text-tertiary" />
                  14:00
                </span>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3 bg-surface-container-low p-4">
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center"
              >
                <CalendarCheck2 class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">18</p>
                <p class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Sessions
                </p>
              </div>
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center"
              >
                <Users class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">12</p>
                <p class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Clients
                </p>
              </div>
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center"
              >
                <ShieldCheck class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">4.9</p>
                <p class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Rating
                </p>
              </div>
            </div>
          </div>

          <div class="grid content-start gap-4">
            <div
              class="rounded-xl bg-primary p-5 text-on-primary shadow-modern-sm"
            >
              <p
                class="text-xs font-bold uppercase tracking-[0.16em] text-on-primary/60"
              >
                Profile progress
              </p>
              <p class="mt-3 text-3xl font-black">80%</p>
              <div class="mt-4 h-2 overflow-hidden rounded-full bg-on-primary/15">
                <div class="h-full w-4/5 rounded-full bg-tertiary"></div>
              </div>
              <p class="mt-3 text-xs leading-5 text-on-primary/70">
                Add your consultation packages to start accepting bookings.
              </p>
            </div>

            <div
              class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5"
            >
              <p class="text-sm font-bold text-on-surface">This week</p>
              <div class="mt-4 grid grid-cols-7 gap-1.5" aria-hidden="true">
                <span
                  v-for="day in 21"
                  :key="day"
                  class="aspect-square rounded-sm"
                  :class="
                    [2, 4, 5, 8, 10, 11, 12, 16, 18, 19, 21].includes(day)
                      ? 'bg-tertiary'
                      : 'bg-surface-container'
                  "
                ></span>
              </div>
              <p class="mt-4 text-xs leading-5 text-on-surface-variant">
                Your availability stays clear and easy to manage.
              </p>
            </div>
          </div>
        </div>

        <div
          class="grid gap-4 border-t border-outline-variant bg-surface-container-low px-6 py-5 sm:grid-cols-3"
        >
          <div class="flex items-center gap-3">
            <CalendarCheck2 class="h-5 w-5 shrink-0 text-tertiary" />
            <span class="text-xs font-semibold text-on-surface">
              Flexible availability
            </span>
          </div>
          <div class="flex items-center gap-3">
            <Users class="h-5 w-5 shrink-0 text-tertiary" />
            <span class="text-xs font-semibold text-on-surface">
              Relevant client matches
            </span>
          </div>
          <div class="flex items-center gap-3">
            <ShieldCheck class="h-5 w-5 shrink-0 text-tertiary" />
            <span class="text-xs font-semibold text-on-surface">
              Secure consultations
            </span>
          </div>
        </div>
      </div>
    </aside>
  </main>
</template>
