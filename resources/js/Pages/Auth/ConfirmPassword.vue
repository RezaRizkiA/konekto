<script setup lang="ts">
import { ref } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import {
  AlertCircle,
  Eye,
  EyeOff,
  KeyRound,
  Loader2,
} from "lucide-vue-next";
import AuthPageShell from "@/Components/Auth/AuthPageShell.vue";

interface ConfirmPasswordForm {
  password: string;
}

const showPassword = ref(false);
const form = useForm<ConfirmPasswordForm>({
  password: "",
});

const submit = (): void => {
  form.post(route("password.confirm"), {
    onFinish: () => form.reset("password"),
  });
};
</script>

<template>
  <Head title="Confirm Password" />

  <AuthPageShell
    title="Confirm your password"
    description="This is a secure area. Re-enter your password before continuing.">
    <template #icon>
      <KeyRound class="h-7 w-7" />
    </template>

    <form class="space-y-5" @submit.prevent="submit">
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
            autofocus
            autocomplete="current-password"
            :aria-invalid="Boolean(form.errors.password)"
            :aria-describedby="
              form.errors.password ? 'password-error' : undefined
            "
            class="h-14 w-full rounded-lg border bg-surface-container-lowest px-4 pr-12 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2"
            :class="
              form.errors.password
                ? 'border-error focus:border-error focus:ring-error/10'
                : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15'
            "
            placeholder="Enter your password" />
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
      </div>

      <button
        type="submit"
        :disabled="form.processing"
        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
        Confirm password
      </button>
    </form>
  </AuthPageShell>
</template>
