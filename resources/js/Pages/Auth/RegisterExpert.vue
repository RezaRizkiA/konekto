<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { step1Schema } from "@/Schemas/expert";
import { User, Mail, Eye, EyeOff, ArrowRight } from "lucide-vue-next";

const { validate } = useValidator();

interface AccountSetupForm {
  name: string;
  email: string;
  password: string;
  website: string;
}

const form = useForm<AccountSetupForm>({
  name: "",
  email: "",
  password: "",
  website: "",
});

const showPassword = ref(false);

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

const createAccount = () => {
  const isValid = validate(form, step1Schema, {
    name: form.name,
    email: form.email,
    password: form.password,
    website: form.website,
  });
  if (!isValid) return;
  form.post(route("register.expert.store"));
};
</script>

<template>
  <div>
    <Head title="Join as Expert" />

    <div
      class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
    >
      <!-- Watermark background -->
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
              Join The
              <span class="text-transparent" style="-webkit-text-stroke: 2px black">
                Network
              </span>
            </h1>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Create your account to start your expert journey.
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
          <form @submit.prevent="createAccount" class="space-y-6">
            <!-- Honeypot -->
            <input
              type="text"
              id="website"
              name="website"
              v-model="form.website"
              tabindex="-1"
              autocomplete="off"
              class="hidden"
              aria-hidden="true"
            />

            <!-- Name -->
            <div class="space-y-2">
              <label
                for="name"
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
              >
                Full Name
              </label>
              <div class="relative group">
                <input
                  id="name"
                  v-model="form.name"
                  type="text"
                  placeholder="Your full name"
                  autocomplete="name"
                  @blur="clearErrorOnBlur('name')"
                  :class="[
                    'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                    getError('name') ? 'border-red-500 ring-2 ring-red-200' : '',
                  ]"
                />
                <div
                  class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                >
                  <User class="h-5 w-5 text-black" />
                </div>
              </div>
              <InputError :message="getError('name')" />
            </div>

            <!-- Email -->
            <div class="space-y-2">
              <label
                for="email"
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
              >
                Email Address
              </label>
              <div class="relative group">
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  placeholder="you@example.com"
                  autocomplete="email"
                  @blur="clearErrorOnBlur('email')"
                  :class="[
                    'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                    getError('email') ? 'border-red-500 ring-2 ring-red-200' : '',
                  ]"
                />
                <div
                  class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none"
                >
                  <Mail class="h-5 w-5 text-black" />
                </div>
              </div>
              <InputError :message="getError('email')" />
            </div>

            <!-- Password -->
            <div class="space-y-2">
              <label
                for="password"
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
              >
                Password
              </label>
              <div class="relative group">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  placeholder="Min. 8 characters"
                  autocomplete="new-password"
                  @blur="clearErrorOnBlur('password')"
                  :class="[
                    'block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all pr-12',
                    getError('password') ? 'border-red-500 ring-2 ring-red-200' : '',
                  ]"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-500 hover:text-black transition-colors"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                >
                  <EyeOff v-if="showPassword" class="h-5 w-5" />
                  <Eye v-else class="h-5 w-5" />
                </button>
              </div>
              <InputError :message="getError('password')" />
              <p class="text-[10px] font-mono text-gray-500 uppercase">
                Min 8 chars · 1 uppercase · 1 number · 1 special char
              </p>
            </div>

            <!-- Submit -->
            <div class="pt-4">
              <button
                type="submit"
                :disabled="form.processing"
                class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed"
              >
                <span class="flex items-center justify-center gap-3">
                  <span>{{ form.processing ? "Creating Account..." : "Create Account" }}</span>
                  <ArrowRight class="h-5 w-5" />
                </span>
              </button>
            </div>

            <!-- Divider -->
            <div class="relative flex items-center gap-4 py-2">
              <div class="flex-1 h-0.5 bg-black"></div>
              <span class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500">
                OR
              </span>
              <div class="flex-1 h-0.5 bg-black"></div>
            </div>

            <!-- Google OAuth -->
            <Link
              :href="route('auth.google.expert.redirect')"
              class="flex items-center justify-center gap-3 w-full border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all group"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="20"
                height="20"
                viewBox="0 0 24 24"
                class="flex-shrink-0 group-hover:hidden"
              >
                <path
                  fill="#4285F4"
                  d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                />
                <path
                  fill="#34A853"
                  d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                />
                <path
                  fill="#FBBC05"
                  d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                />
                <path
                  fill="#EA4335"
                  d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                />
              </svg>
              <!-- White G shown on hover -->
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="20"
                height="20"
                viewBox="0 0 24 24"
                class="flex-shrink-0 hidden group-hover:block"
                fill="white"
              >
                <path
                  d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                />
                <path
                  d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                />
                <path
                  d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                />
                <path
                  d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                />
              </svg>
              Continue with Google
            </Link>

            <!-- Login link -->
            <div class="text-center">
              <p class="text-sm font-medium text-gray-600">
                Already have an account?
                <Link
                  :href="route('login')"
                  class="font-bold text-black underline decoration-2 underline-offset-2 hover:text-primary transition-colors"
                >
                  Log In
                </Link>
              </p>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>
</template>
