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

type ExpertStatus = "pending" | "rejected" | "approved" | "suspended";

interface Props {
  name: string;
  email: string;
  status: ExpertStatus;
}

const props = defineProps<Props>();
const { logout } = useLogout();

const isPending = computed(() => props.status === "pending");
const isRejected = computed(() => props.status === "rejected");
const isSuspended = computed(() => props.status === "suspended");

const pageTitle = computed(() => {
  if (isPending.value) {
    return "Application under review";
  }

  if (isRejected.value) {
    return "Application needs updates";
  }

  if (isSuspended.value) {
    return "Expert account suspended";
  }

  return "Application approved";
});

const pageDescription = computed(() => {
  if (isPending.value) {
    return "Your expert profile has been submitted. Our team will review it before your public profile goes live.";
  }

  if (isRejected.value) {
    return "Your expert profile needs a few updates before it can be approved.";
  }

  if (isSuspended.value) {
    return "Your expert access is currently suspended. Please contact support for more information.";
  }

  return "Your expert profile has been approved.";
});

const statusHeading = computed(() => {
  if (isPending.value) {
    return "Review in progress";
  }

  if (isRejected.value) {
    return "Review not approved";
  }

  if (isSuspended.value) {
    return "Account access suspended";
  }

  return "Application approved";
});

const statusSummary = computed(() => {
  if (isPending.value) {
    return "We will notify you when your application status changes.";
  }

  if (isRejected.value) {
    return "You can update your profile or contact support for more detail.";
  }

  if (isSuspended.value) {
    return "Contact support if you need clarification about this account status.";
  }

  return "You can continue to your expert dashboard.";
});

const messageTitle = computed(() => {
  if (isPending.value) {
    return `Thanks, ${props.name}. Your application is being reviewed.`;
  }

  if (isRejected.value) {
    return `Sorry, ${props.name}. Your application was not approved yet.`;
  }

  if (isSuspended.value) {
    return `${props.name}, your expert access is currently suspended.`;
  }

  return `Thanks, ${props.name}. Your application has been approved.`;
});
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
          {{ pageDescription }}
        </p>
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
              {{ statusHeading }}
            </h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              {{ statusSummary }}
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
                {{ messageTitle }}
              </p>
              <p class="mt-2 text-sm leading-6 text-on-surface-variant">
                <template v-if="isPending">
                  Our team will check your profile, consultation packages,
                  availability, and credential document. We will send updates to
                  <span class="font-semibold text-on-surface">{{ email }}</span>
                  within 1-3 business days.
                </template>
                <template v-else>
                  <span v-if="isRejected">
                    Please update the information in your expert profile, or
                    contact our team if you need clarification about the review
                    result.
                  </span>
                  <span v-else-if="isSuspended">
                    Your profile is not available for bookings while this status
                    is active. We will send any account updates to {{ email }}.
                  </span>
                  <span v-else>
                    Your expert profile has already been approved. You can
                    continue from the expert dashboard.
                  </span>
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

        <div
          v-else
          class="mt-6 grid gap-3"
          :class="isRejected ? 'sm:grid-cols-2' : 'sm:grid-cols-1'">
          <a
            href="mailto:support@konekto.id"
            class="flex h-12 items-center justify-center gap-2 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant transition-colors hover:border-primary hover:text-primary">
            <Mail class="h-4 w-4" />
            Contact support
          </a>
          <Link
            v-if="isRejected"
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
