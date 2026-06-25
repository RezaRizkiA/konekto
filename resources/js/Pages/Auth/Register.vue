<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import type { MarketingLayoutPageProps } from "@/types";
import {
  AlertCircle,
  ArrowRight,
  BadgeCheck,
  Eye,
  EyeOff,
  Loader2,
  Mail,
  MessageSquareText,
  Podcast,
  ShieldCheck,
  User,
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
    class="min-h-screen bg-surface-container-lowest text-on-surface font-jakarta selection:bg-primary selection:text-on-primary lg:grid lg:grid-cols-[minmax(0,1.15fr)_minmax(420px,0.85fr)]">
    <section
      class="relative hidden lg:flex min-h-screen flex-col justify-between overflow-hidden bg-primary px-6 py-8 text-on-primary sm:px-10 lg:min-h-screen lg:px-16 lg:py-14">
      <div
        class="absolute inset-0 pointer-events-none opacity-[0.08]"
        aria-hidden="true">
        <div
          class="absolute -right-24 top-24 h-72 w-72 rounded-full border border-on-primary/40"></div>
        <div
          class="absolute bottom-24 left-10 h-36 w-36 rounded-full border border-on-primary/30"></div>
        <div
          class="absolute bottom-0 right-0 h-px w-full bg-on-primary/20"></div>
      </div>

      <Link
        :href="route('welcome')"
        class="relative z-10 flex w-fit items-center gap-3">
        <span
          class="flex h-10 w-10 items-center justify-center rounded-lg bg-tertiary text-on-tertiary shadow-modern-md">
          <Podcast class="h-5 w-5" />
        </span>
        <span class="text-2xl font-black tracking-tight uppercase"
          >Konekto</span
        >
      </Link>

      <div class="relative z-10 my-12 max-w-3xl lg:my-0">
        <p
          class="mb-5 text-sm font-bold uppercase tracking-[0.24em] text-on-primary/60">
          Personal Advisory Access
        </p>
        <h1
          class="max-w-4xl text-4xl font-black leading-tight tracking-normal text-on-primary sm:text-5xl lg:text-6xl">
          Book trusted experts when you need clarity.
        </h1>

        <div class="mt-10 grid gap-5 sm:max-w-xl">
          <div
            v-for="feature in features"
            :key="feature.title"
            class="flex items-center gap-4">
            <span
              class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-tertiary text-on-tertiary shadow-modern-sm">
              <component :is="feature.icon" class="h-6 w-6" />
            </span>
            <span>
              <span class="block text-base font-semibold text-on-primary">
                {{ feature.title }}
              </span>
              <span class="block text-sm text-on-primary/70">
                {{ feature.description }}
              </span>
            </span>
          </div>
        </div>
      </div>

      <div
        class="relative z-10 max-w-3xl rounded-lg border border-on-primary/10 bg-on-primary/4 p-6 backdrop-blur-sm">
        <p class="text-base italic leading-relaxed text-on-primary sm:text-lg">
          "Konekto helps us find sharp outside perspective exactly when a
          project needs it. The process feels focused, fast, and professional."
        </p>
        <div class="mt-5 flex items-center gap-3">
          <div
            class="flex h-11 w-11 items-center justify-center rounded-lg bg-tertiary text-sm font-semibold text-on-tertiary">
            AC
          </div>
          <div>
            <p class="font-semibold text-on-primary">Alyssa Chen</p>
            <p class="text-sm text-on-primary/60">
              Operations Lead, SaaS Growth Team
            </p>
          </div>
        </div>
        <div
          class="mt-5 flex flex-col gap-3 border-t border-on-primary/10 pt-5 text-sm text-on-primary/70 sm:flex-row sm:items-center sm:justify-between">
          <span>Trusted by teams booking focused advisory sessions.</span>
          <div class="flex gap-2" aria-hidden="true">
            <span class="h-2.5 w-14 rounded-full bg-on-primary/15"></span>
            <span class="h-2.5 w-10 rounded-full bg-tertiary/70"></span>
            <span class="h-2.5 w-12 rounded-full bg-on-primary/15"></span>
          </div>
        </div>
      </div>
    </section>

    <section
      class="flex min-h-screen items-center justify-center bg-surface-container-lowest px-6 py-10 sm:px-10 lg:px-16">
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
          <div class="space-y-2">
            <label
              class="text-sm font-semibold text-on-surface-variant"
              for="name">
              Full Name
            </label>
            <div class="relative">
              <input
                id="name"
                v-model="form.name"
                type="text"
                required
                autocomplete="name"
                :aria-invalid="Boolean(form.errors.name)"
                :aria-describedby="form.errors.name ? 'name-error' : undefined"
                class="h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2"
                :class="
                  form.errors.name
                    ? 'border-error focus:border-error focus:ring-error/10'
                    : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15'
                "
                placeholder="Johnathan Miller" />
              <User
                class="absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <p
              v-if="form.errors.name"
              id="name-error"
              role="alert"
              class="flex items-center gap-1.5 text-xs font-medium text-error">
              <AlertCircle class="h-3.5 w-3.5" />
              {{ form.errors.name }}
            </p>
          </div>

          <div class="space-y-2">
            <label
              class="text-sm font-semibold text-on-surface-variant"
              for="email">
              Email Address
            </label>
            <div class="relative">
              <input
                id="email"
                v-model="form.email"
                type="email"
                required
                autocomplete="email"
                :aria-invalid="Boolean(form.errors.email)"
                :aria-describedby="form.errors.email ? 'email-error' : undefined"
                class="h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2"
                :class="
                  form.errors.email
                    ? 'border-error focus:border-error focus:ring-error/10'
                    : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15'
                "
                placeholder="name@company.com" />
              <Mail
                class="absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
            </div>
            <p
              v-if="form.errors.email"
              id="email-error"
              role="alert"
              class="flex items-center gap-1.5 text-xs font-medium text-error">
              <AlertCircle class="h-3.5 w-3.5" />
              {{ form.errors.email }}
            </p>
          </div>

          <div class="space-y-2">
            <label
              class="text-sm font-semibold text-on-surface-variant"
              for="password">
              Password
            </label>
            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="new-password"
                :aria-invalid="Boolean(form.errors.password)"
                :aria-describedby="
                  form.errors.password
                    ? 'password-strength password-error'
                    : 'password-strength'
                "
                class="h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2"
                :class="
                  form.errors.password
                    ? 'border-error focus:border-error focus:ring-error/10'
                    : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15'
                "
                placeholder="Create a strong password" />
              <button
                type="button"
                class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                @click="showPassword = !showPassword">
                <EyeOff v-if="showPassword" class="h-5 w-5" />
                <Eye v-else class="h-5 w-5" />
              </button>
            </div>
            <p
              v-if="form.errors.password"
              id="password-error"
              role="alert"
              class="flex items-center gap-1.5 text-xs font-medium text-error">
              <AlertCircle class="h-3.5 w-3.5" />
              {{ form.errors.password }}
            </p>
            <PasswordStrengthIndicator
              id="password-strength"
              :password="form.password" />
          </div>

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

          <p
            class="text-center text-xs leading-relaxed text-on-surface-variant">
            By creating an account, you agree to our
            <Link
              :href="route('terms')"
              class="font-semibold text-tertiary hover:underline">
              Terms
            </Link>
            and
            <Link
              :href="route('privacy')"
              class="font-semibold text-tertiary hover:underline">
              Privacy Policy </Link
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
    </section>

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
  </main>
</template>
