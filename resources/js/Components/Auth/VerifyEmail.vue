<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed, onUnmounted, ref } from "vue";
import {
  ArrowRight,
  CheckCircle,
  Loader2,
  LogOut,
  Mail,
  Podcast,
  Send,
} from "lucide-vue-next";
import { useLogout } from "@/composables/auth/useLogout";

interface Props {
  email: string;
  status?: string | null;
  variant: "user" | "expert";
}

const props = defineProps<Props>();

const showSentMessage = ref(props.status === "verification-link-sent");
const isResending = ref(false);
const cooldown = ref(0);
const { logout } = useLogout();
let cooldownTimer: number | null = null;

const nextStepDescription = computed(() =>
  props.variant === "expert"
    ? "After verification, we will take you directly to the first step of your expert profile setup."
    : "After verification, we will take you back to the page you wanted to visit.",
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

const resendVerification = (): void => {
  isResending.value = true;

  router.post(
    route("verification.send"),
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        showSentMessage.value = true;
        startCooldown();
      },
      onFinish: () => {
        isResending.value = false;
      },
    },
  );
};

onUnmounted(() => {
  if (cooldownTimer !== null) {
    window.clearInterval(cooldownTimer);
  }
});
</script>

<template>
  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="flex min-h-screen flex-col px-6 py-7 sm:px-10 lg:px-14">
      <Link
        :href="route('welcome')"
        class="flex w-fit items-center gap-3"
        aria-label="Konekto home">
        <span
          class="flex h-10 w-10 items-center justify-center rounded-lg bg-tertiary text-on-tertiary shadow-modern-md">
          <Podcast class="h-5 w-5" />
        </span>
        <span class="text-xl font-black tracking-tight uppercase">Konekto</span>
      </Link>

      <div class="flex flex-1 items-center justify-center py-12 lg:py-16">
        <section class="w-full max-w-xl text-center">
          <div
            class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-primary text-on-primary shadow-modern-md">
            <Mail class="h-7 w-7" />
          </div>

          <p
            class="mt-7 text-sm font-bold uppercase tracking-[0.2em] text-tertiary">
            One last step
          </p>
          <h1
            class="mt-3 text-4xl font-black tracking-tight text-on-surface sm:text-5xl">
            Verify your email
          </h1>
          <p
            class="mx-auto mt-4 max-w-md text-base leading-7 text-on-surface-variant">
            We sent a verification link to
            <span class="block break-all font-bold text-on-surface">
              {{ email }}
            </span>
          </p>

          <div
            class="mt-9 rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 text-left shadow-modern-lg sm:p-8">
            <Transition name="slide-down">
              <div
                v-if="showSentMessage"
                role="status"
                class="mb-5 flex items-start gap-3 rounded-lg bg-primary-container px-4 py-3 text-sm font-semibold text-on-primary-container">
                <CheckCircle class="mt-0.5 h-5 w-5 shrink-0" />
                <span>A new verification email has been sent.</span>
              </div>
            </Transition>

            <div class="flex items-start gap-4">
              <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
                <ArrowRight class="h-5 w-5" />
              </span>
              <div>
                <h2 class="text-sm font-bold text-on-surface">
                  Open the link in your inbox
                </h2>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                  {{ nextStepDescription }}
                </p>
              </div>
            </div>

            <button
              type="button"
              :disabled="isResending || cooldown > 0"
              class="mt-7 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
              @click="resendVerification">
              <Loader2 v-if="isResending" class="h-5 w-5 animate-spin" />
              <Send v-else class="h-5 w-5" />
              <span v-if="isResending">Sending...</span>
              <span v-else-if="cooldown > 0">Resend in {{ cooldown }}s</span>
              <span v-else>Resend verification email</span>
            </button>

            <p class="mt-5 text-center text-xs leading-5 text-on-surface-variant">
              Cannot find it? Check your spam or promotions folder.
            </p>
          </div>

          <button
            v-if="variant === 'user'"
            type="button"
            class="mx-auto mt-7 flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
            @click="logout">
            <LogOut class="h-4 w-4" />
            Log out
          </button>
        </section>
      </div>
    </div>
  </main>
</template>

<style scoped>
.slide-down-enter-active,
.slide-down-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.3s ease;
}

.slide-down-enter-from,
.slide-down-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
