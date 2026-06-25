<script setup lang="ts">
import { computed, onUnmounted, ref } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import { Loader2, LogOut, MailCheck, RotateCw } from "lucide-vue-next";
import AuthPageShell from "@/Components/Auth/AuthPageShell.vue";
import { useLogout } from "@/composables/auth/useLogout";

type VerificationForm = Record<string, never>;

const props = defineProps<{
  status?: string;
}>();

const form = useForm<VerificationForm>({});
const cooldown = ref(0);
const { logout } = useLogout();
let cooldownTimer: number | null = null;

const verificationLinkSent = computed<boolean>(
  () => props.status === "verification-link-sent",
);

const startCooldown = (): void => {
  cooldown.value = 60;

  if (cooldownTimer !== null) {
    window.clearInterval(cooldownTimer);
  }

  cooldownTimer = window.setInterval(() => {
    cooldown.value--;

    if (cooldown.value <= 0 && cooldownTimer !== null) {
      window.clearInterval(cooldownTimer);
      cooldownTimer = null;
    }
  }, 1000);
};

const submit = (): void => {
  form.post(route("verification.send"), {
    preserveScroll: true,
    onSuccess: startCooldown,
  });
};

onUnmounted(() => {
  if (cooldownTimer !== null) {
    window.clearInterval(cooldownTimer);
  }
});
</script>

<template>
  <Head title="Verify Email" />

  <AuthPageShell
    title="Verify your email"
    description="We sent a verification link to your email address. Open your inbox and follow the link to activate your account.">
    <template #icon>
      <MailCheck class="h-7 w-7" />
    </template>

    <div
      v-if="verificationLinkSent"
      role="status"
      class="mb-5 rounded-lg border border-success/20 bg-success-container px-4 py-3 text-sm font-medium text-on-success-container">
      A new verification link has been sent.
    </div>

    <div
      class="rounded-lg border border-outline-variant bg-surface-container-low p-4 text-sm leading-6 text-on-surface-variant">
      Check the inbox for the address used during registration. In local
      development, the message will appear in your Mailtrap Sandbox inbox.
    </div>

    <form class="mt-6" @submit.prevent="submit">
      <button
        type="submit"
        :disabled="form.processing || cooldown > 0"
        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
        <RotateCw v-else class="h-4 w-4" />
        <span>
          {{ cooldown > 0 ? `Resend in ${cooldown}s` : "Resend verification link" }}
        </span>
      </button>
    </form>

    <template #footer>
      <button
        type="button"
        class="mx-auto flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
        @click="logout">
        <LogOut class="h-4 w-4" />
        Log out
      </button>
    </template>
  </AuthPageShell>
</template>
