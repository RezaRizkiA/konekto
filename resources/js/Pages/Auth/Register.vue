<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import AuthField from "@/Components/Auth/AuthField.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import type { MarketingLayoutPageProps } from "@/types";
import {
  BadgeCheck,
  MessageSquareText,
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

interface RegisterForm {
  name: string;
  email: string;
  password: string;
  redirect_to: string;
  website: string;
}

const showPassword = ref(false);
const isLoginModalOpen = ref(false);
const page = usePage<MarketingLayoutPageProps>();
const oauthError = computed<string | null>(
  () => page.props.errors?.oauth ?? null,
);

const form = useForm<RegisterForm>({
  name: "",
  email: "",
  password: "",
  redirect_to: "",
  website: "",
});

const getRedirectTo = (): string => {
  if (typeof window === "undefined") {
    return "/experts";
  }

  const params = new URLSearchParams(window.location.search);
  const redirectTo = params.get("redirect_to");

  if (
    redirectTo !== null &&
    redirectTo.startsWith("/") &&
    !redirectTo.startsWith("//") &&
    !redirectTo.includes("\\")
  ) {
    return redirectTo;
  }

  return "/experts";
};

const submit = (): void => {
  form.redirect_to = getRedirectTo();

  form.post(route("register.store"), {
    onFinish: () => {
      form.reset("password");
    },
  });
};

const features = [
  {
    title: "Curated experts",
    description:
      "Discover verified advisors across strategy, growth, and operations.",
    icon: BadgeCheck,
  },
  {
    title: "Protected sessions",
    description: "Book, pay, and meet with confidence through Konekto.",
    icon: ShieldCheck,
  },
  {
    title: "Direct collaboration",
    description:
      "Move from discovery to clear next steps with focused communication.",
    icon: MessageSquareText,
  },
];
</script>

<template>
  <Head title="Sign Up - Individual" />

  <main
    class="min-h-screen bg-surface-container-lowest text-on-surface font-jakarta selection:bg-primary selection:text-on-primary lg:grid lg:grid-cols-[minmax(0,0.9fr)_minmax(560px,1.1fr)]">
    <section
      class="flex min-h-screen flex-col bg-surface-container-lowest px-6 py-10 sm:px-10 lg:px-16">
      <!-- logo -->
      <div class="mb-8">
        <Link
          :href="route('welcome')"
          class="flex w-fit items-center gap-3"
          aria-label="Konekto home">
          <span
            class="flex h-10 w-10 items-center justify-center rounded-lg bg-tertiary text-on-tertiary shadow-modern-md">
            <Podcast class="h-5 w-5" />
          </span>
          <span class="text-xl font-black tracking-tight uppercase"
            >Konekto</span
          >
        </Link>
      </div>

      <div class="flex flex-1 items-center justify-center">
        <div class="w-full max-w-md">
          <header class="mb-8">
            <h2
              class="text-3xl font-semibold tracking-normal text-on-surface sm:text-4xl">
              Create Your Account
            </h2>
            <p class="mt-3 text-base leading-relaxed text-on-surface-variant">
              Start building your personal network of expert advisors.
            </p>
          </header>

          <!-- register with google -->
          <div class="grid gap-3">
            <div
              v-if="oauthError"
              role="alert"
              class="flex items-start gap-2 rounded-lg border border-error/20 bg-error-container px-4 py-3 text-sm font-semibold text-on-error-container">
              <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
              <span>{{ oauthError }}</span>
            </div>

            <a
              :href="
                route('auth.google.redirect', { redirect_to: getRedirectTo() })
              "
              class="flex h-14 items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low hover:text-primary">
              <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path
                  d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                  fill="#4285F4" />
                <path
                  d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                  fill="#34A853" />
                <path
                  d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                  fill="#FBBC05" />
                <path
                  d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                  fill="#EA4335" />
              </svg>
              Google
            </a>
          </div>

          <div class="my-8 flex items-center gap-4">
            <div class="h-px flex-1 bg-outline-variant"></div>
            <span
              class="text-xs font-bold uppercase tracking-[0.22em] text-on-surface-variant">
              Or continue with email
            </span>
            <div class="h-px flex-1 bg-outline-variant"></div>
          </div>

          <form @submit.prevent="submit" class="space-y-5">
            <AuthField
              id="name"
              v-model="form.name"
              type="text"
              label="Full Name"
              placeholder="Johnathan Miller"
              autocomplete="name"
              required
              :error="form.errors.name ?? null"
              :described-by="form.errors.name ? 'name-error' : undefined">
              <template #icon>
                <User class="h-5 w-5" />
              </template>
              <template #error-icon>
                <AlertCircle class="h-3.5 w-3.5" />
              </template>
            </AuthField>

            <AuthField
              id="email"
              v-model="form.email"
              type="email"
              label="Email Address"
              placeholder="name@company.com"
              autocomplete="email"
              required
              :error="form.errors.email ?? null"
              :described-by="form.errors.email ? 'email-error' : undefined">
              <template #icon>
                <Mail class="h-5 w-5" />
              </template>
              <template #error-icon>
                <AlertCircle class="h-3.5 w-3.5" />
              </template>
            </AuthField>

            <AuthField
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              label="Password"
              placeholder="Create a strong password"
              autocomplete="new-password"
              required
              :error="form.errors.password ?? null"
              :described-by="
                form.errors.password
                  ? 'password-strength password-error'
                  : 'password-strength'
              ">
              <template #suffix>
                <button
                  type="button"
                  class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                  @click="showPassword = !showPassword">
                  <EyeOff v-if="showPassword" class="h-5 w-5" />
                  <Eye v-else class="h-5 w-5" />
                </button>
              </template>
              <template #error-icon>
                <AlertCircle class="h-3.5 w-3.5" />
              </template>
              <template #description>
                <PasswordStrengthIndicator
                  id="password-strength"
                  :password="form.password" />
              </template>
            </AuthField>

            <div class="hidden" aria-hidden="true">
              <label for="website">Website</label>
              <input
                id="website"
                v-model="form.website"
                type="text"
                name="website"
                tabindex="-1"
                autocomplete="off" />
            </div>

            <button
              type="submit"
              :disabled="form.processing"
              class="flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
              <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
              <span>
                {{ form.processing ? "Processing..." : "Create Account" }}
              </span>
              <ArrowRight v-if="!form.processing" class="h-5 w-5" />
            </button>

            <p class="mt-2 text-xs leading-5 text-on-surface-variant">
              By continuing, you agree to Konekto's
              <Link
                :href="route('terms')"
                class="font-semibold text-tertiary hover:underline">
                Terms of Service
              </Link>
              and
              <Link
                :href="route('privacy')"
                class="font-semibold text-tertiary hover:underline">
                Privacy Policy.</Link
              >.
            </p>
          </form>

          <footer class="mt-8 text-center">
            <p class="text-base text-on-surface-variant">
              Already have an account?
              <button
                type="button"
                class="font-semibold text-primary underline underline-offset-4 transition-colors hover:text-tertiary"
                @click="isLoginModalOpen = true">
                Sign in
              </button>
            </p>
          </footer>
        </div>
      </div>
    </section>

    <aside
      class="relative hidden min-h-screen overflow-hidden bg-surface-container-low p-8 lg:flex xl:p-12"
      aria-label="Expert workspace preview">
      <div
        class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-tertiary/10 blur-3xl"
        aria-hidden="true"></div>
      <div
        class="absolute -bottom-20 left-10 h-72 w-72 rounded-full bg-primary/10 blur-3xl"
        aria-hidden="true"></div>

      <div
        class="relative my-auto w-full overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg">
        <div
          class="flex items-center justify-between border-b border-outline-variant px-6 py-5">
          <div>
            <p
              class="text-xs font-bold uppercase tracking-[0.18em] text-tertiary">
              Expert workspace
            </p>
            <h2 class="mt-1 text-xl font-bold text-on-surface">
              Your consulting, organized.
            </h2>
          </div>
          <div
            class="flex h-11 w-11 items-center justify-center rounded-lg bg-primary text-on-primary">
            <Sparkles class="h-5 w-5" />
          </div>
        </div>

        <div
          class="grid gap-5 p-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(220px,0.65fr)]">
          <div
            class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest">
            <div
              class="flex items-center justify-between border-b border-outline-variant bg-surface-container-low px-5 py-4">
              <div>
                <p class="text-sm font-bold text-on-surface">
                  Upcoming consultations
                </p>
                <p class="mt-1 text-xs text-on-surface-variant">
                  Your next client sessions
                </p>
              </div>
              <span
                class="rounded-full bg-tertiary/15 px-3 py-1 text-xs font-bold text-tertiary">
                3 scheduled
              </span>
            </div>

            <div class="divide-y divide-outline-variant">
              <div class="flex items-center gap-4 px-5 py-4">
                <div
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-bold text-on-primary">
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
                  class="flex items-center gap-1.5 text-xs font-semibold text-on-surface">
                  <Clock3 class="h-3.5 w-3.5 text-tertiary" />
                  10:30
                </span>
              </div>

              <div class="flex items-center gap-4 px-5 py-4">
                <div
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-tertiary text-sm font-bold text-on-tertiary">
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
                  class="flex items-center gap-1.5 text-xs font-semibold text-on-surface">
                  <Clock3 class="h-3.5 w-3.5 text-tertiary" />
                  14:00
                </span>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3 bg-surface-container-low p-4">
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center">
                <CalendarCheck2 class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">18</p>
                <p
                  class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Sessions
                </p>
              </div>
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center">
                <Users class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">12</p>
                <p
                  class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Clients
                </p>
              </div>
              <div
                class="rounded-lg bg-surface-container-lowest p-3 text-center">
                <ShieldCheck class="mx-auto h-4 w-4 text-tertiary" />
                <p class="mt-2 text-lg font-black text-on-surface">4.9</p>
                <p
                  class="text-[10px] uppercase tracking-wider text-on-surface-variant">
                  Rating
                </p>
              </div>
            </div>
          </div>

          <div class="grid content-start gap-4">
            <div
              class="rounded-xl bg-primary p-5 text-on-primary shadow-modern-sm">
              <p
                class="text-xs font-bold uppercase tracking-[0.16em] text-on-primary/60">
                Profile progress
              </p>
              <p class="mt-3 text-3xl font-black">80%</p>
              <div
                class="mt-4 h-2 overflow-hidden rounded-full bg-on-primary/15">
                <div class="h-full w-4/5 rounded-full bg-tertiary"></div>
              </div>
              <p class="mt-3 text-xs leading-5 text-on-primary/70">
                Add your consultation packages to start accepting bookings.
              </p>
            </div>

            <div
              class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5">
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
                  "></span>
              </div>
              <p class="mt-4 text-xs leading-5 text-on-surface-variant">
                Your availability stays clear and easy to manage.
              </p>
            </div>
          </div>
        </div>

        <div
          class="grid gap-4 border-t border-outline-variant bg-surface-container-low px-6 py-5 sm:grid-cols-3">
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

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
  </main>
</template>
