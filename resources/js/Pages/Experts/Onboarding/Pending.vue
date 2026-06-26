<script setup lang="ts">
import { useLogout } from "@/composables/auth/useLogout";
import { Head, Link } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowRight,
  CheckCircle2,
  Clock,
  LogOut,
  Mail,
} from "lucide-vue-next";
import { computed } from "vue";

interface Props {
  name: string;
  email: string;
  status: "pending" | "rejected";
}

const props = defineProps<Props>();
const { logout } = useLogout();

const isPending = computed(() => props.status === "pending");

const pageTitle = computed(() =>
  isPending.value ? "Application under review" : "Application needs updates",
);
</script>

<template>
  <Head :title="pageTitle" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          {{ pageTitle }}
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          {{
            isPending
              ? "Your expert profile has been submitted. Our team will review it before your public profile goes live."
              : "Your expert profile needs a few updates before it can be approved."
          }}
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Application submitted
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="5">
            <span
              v-for="step in 5"
              :key="step"
              class="h-1 rounded-full bg-primary"></span>
          </div>
        </div>
      </header>

      <section
        class="rounded-2xl border border-outline-variant bg-surface-container p-5 shadow-modern-lg sm:p-8">
        <div class="mb-6 flex items-start gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
            <Clock v-if="isPending" class="h-5 w-5" />
            <AlertTriangle v-else class="h-5 w-5 text-error" />
          </span>
          <div>
            <h2 class="text-sm font-semibold">
              {{ isPending ? "Review in progress" : "Review not approved" }}
            </h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              {{
                isPending
                  ? "We will notify you when your application status changes."
                  : "You can update your profile or contact support for more detail."
              }}
            </p>
          </div>
        </div>

        <div
          class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <span
              class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg"
              :class="
                isPending
                  ? 'bg-primary/10 text-primary'
                  : 'bg-error/10 text-error'
              ">
              <Clock v-if="isPending" class="h-6 w-6" />
              <AlertTriangle v-else class="h-6 w-6" />
            </span>

            <div class="min-w-0 flex-1">
              <p class="text-base font-semibold">
                {{
                  isPending
                    ? `Thanks, ${name}. Your application is being reviewed.`
                    : `Sorry, ${name}. Your application was not approved yet.`
                }}
              </p>
              <p class="mt-2 text-sm leading-6 text-on-surface-variant">
                <template v-if="isPending">
                  Our team will check your profile, consultation packages,
                  availability, and credential document. We will send updates to
                  <span class="font-semibold text-on-surface">{{ email }}</span>
                  within 1-3 business days.
                </template>
                <template v-else>
                  Please update the information in your expert profile, or
                  contact our team if you need clarification about the review
                  result.
                </template>
              </p>
            </div>
          </div>
        </div>

        <div
          v-if="isPending"
          class="mt-5 rounded-xl border border-outline-variant bg-surface-container-lowest p-5">
          <h3 class="text-sm font-semibold">What happens next</h3>
          <div class="mt-4 grid gap-3">
            <div class="flex items-start gap-3">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <p class="text-sm leading-6 text-on-surface-variant">
                We verify your professional details and uploaded credential.
              </p>
            </div>
            <div class="flex items-start gap-3">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <p class="text-sm leading-6 text-on-surface-variant">
                You receive an email when your profile is approved or needs
                revision.
              </p>
            </div>
            <div class="flex items-start gap-3">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <p class="text-sm leading-6 text-on-surface-variant">
                Once approved, your profile can appear in the expert directory.
              </p>
            </div>
          </div>
        </div>

        <div v-else class="mt-6 grid gap-3 sm:grid-cols-2">
          <a
            href="mailto:support@konekto.id"
            class="flex h-12 items-center justify-center gap-2 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant transition-colors hover:border-primary hover:text-primary">
            <Mail class="h-4 w-4" />
            Contact support
          </a>
          <Link
            :href="route('expert.onboarding.profile')"
            class="flex h-12 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99]">
            Update profile
            <ArrowRight class="h-4 w-4" />
          </Link>
        </div>
      </section>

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
