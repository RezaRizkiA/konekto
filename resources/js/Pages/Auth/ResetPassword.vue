<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
  AlertCircle,
  ArrowLeft,
  Eye,
  EyeOff,
  KeyRound,
  Loader2,
  Mail,
} from "lucide-vue-next";
import AuthPageShell from "@/Components/Auth/AuthPageShell.vue";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";

interface ResetPasswordForm {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
}

const props = defineProps<{
  email: string;
  token: string;
}>();

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const form = useForm<ResetPasswordForm>({
  token: props.token,
  email: props.email,
  password: "",
  password_confirmation: "",
});

const submit = (): void => {
  form.post(route("password.store"), {
    onFinish: () => form.reset("password", "password_confirmation"),
  });
};
</script>

<template>
  <Head title="Reset Password" />

  <AuthPageShell
    title="Create a new password"
    description="Choose a strong password to restore secure access to your account.">
    <template #icon>
      <KeyRound class="h-7 w-7" />
    </template>

    <form class="space-y-5" @submit.prevent="submit">
      <div class="space-y-2">
        <label class="text-sm font-semibold text-on-surface-variant" for="email">
          Email address
        </label>
        <div class="relative">
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            readonly
            autocomplete="username"
            :aria-invalid="Boolean(form.errors.email)"
            :aria-describedby="form.errors.email ? 'email-error' : undefined"
            class="h-14 w-full cursor-not-allowed rounded-lg border bg-surface-container px-4 pr-12 text-sm text-on-surface-variant opacity-80"
            :class="
              form.errors.email ? 'border-error' : 'border-outline-variant'
            " />
          <Mail
            class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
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
          New password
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
            placeholder="Enter a strong password" />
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

      <div class="space-y-2">
        <label
          class="text-sm font-semibold text-on-surface-variant"
          for="password_confirmation">
          Confirm new password
        </label>
        <div class="relative">
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            :type="showPasswordConfirmation ? 'text' : 'password'"
            required
            autocomplete="new-password"
            :aria-invalid="Boolean(form.errors.password_confirmation)"
            :aria-describedby="
              form.errors.password_confirmation
                ? 'password-confirmation-error'
                : undefined
            "
            class="h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2"
            :class="
              form.errors.password_confirmation
                ? 'border-error focus:border-error focus:ring-error/10'
                : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15'
            "
            placeholder="Repeat your new password" />
          <button
            type="button"
            class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
            :aria-label="
              showPasswordConfirmation ? 'Hide password' : 'Show password'
            "
            @click="showPasswordConfirmation = !showPasswordConfirmation">
            <EyeOff v-if="showPasswordConfirmation" class="h-5 w-5" />
            <Eye v-else class="h-5 w-5" />
          </button>
        </div>
        <p
          v-if="form.errors.password_confirmation"
          id="password-confirmation-error"
          role="alert"
          class="flex items-center gap-1.5 text-xs font-medium text-error">
          <AlertCircle class="h-3.5 w-3.5" />
          {{ form.errors.password_confirmation }}
        </p>
      </div>

      <button
        type="submit"
        :disabled="form.processing"
        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
        Reset password
      </button>
    </form>

    <template #footer>
      <Link
        :href="route('welcome', { login: 'true' })"
        class="mx-auto flex w-fit items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary">
        <ArrowLeft class="h-4 w-4" />
        Back to login
      </Link>
    </template>
  </AuthPageShell>
</template>
