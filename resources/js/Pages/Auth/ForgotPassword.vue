<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
  AlertCircle,
  ArrowLeft,
  CheckCircle2,
  KeyRound,
  Loader2,
  Mail,
} from "lucide-vue-next";
import AuthPageShell from "@/Components/Auth/AuthPageShell.vue";

interface ForgotPasswordForm {
  email: string;
}

defineProps<{
  status?: string;
}>();

const form = useForm<ForgotPasswordForm>({
  email: "",
});

const submit = (): void => {
  form.post(route("password.email"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Forgot Password" />

  <AuthPageShell
    title="Reset your password"
    description="Enter your account email and we'll send you a secure password reset link.">
    <template #icon>
      <KeyRound class="h-7 w-7" />
    </template>

    <div
      v-if="status"
      role="status"
      class="mb-5 flex items-start gap-3 rounded-lg border border-success/20 bg-success-container px-4 py-3 text-sm font-medium text-on-success-container">
      <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
      <span>{{ status }}</span>
    </div>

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
            autofocus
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

      <button
        type="submit"
        :disabled="form.processing || !form.email"
        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
        Send reset link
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
