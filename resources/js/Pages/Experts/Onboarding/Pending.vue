<script setup lang="ts">
import { useLogout } from "@/composables/auth/useLogout";
import { Head, Link } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowRight,
  CheckCircle,
  CheckCircle2,
  Clock,
  Home,
  LogOut,
  Mail,
  ShieldAlert,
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
const isApproved = computed(() => props.status === "approved");

const pageTitle = computed(() => {
  if (isPending.value) return "Application Under Review";
  if (isRejected.value) return "Action Required";
  if (isSuspended.value) return "Account Suspended";
  return "Application Approved";
});

const statusBadgeText = computed(() => {
  if (isPending.value) return "Review in Progress";
  if (isRejected.value) return "Updates Needed";
  if (isSuspended.value) return "Suspended";
  return "Active & Approved";
});

const statusBadgeClass = computed(() => {
  if (isPending.value) return "bg-primary/10 text-primary border-primary/20";
  if (isRejected.value) return "bg-amber-50 text-amber-800 border-amber-300";
  if (isSuspended.value) return "bg-error/10 text-error border-error/20";
  return "bg-emerald-50 text-emerald-800 border-emerald-300";
});

const messageTitle = computed(() => {
  if (isPending.value)
    return `Thanks, ${props.name}. Your application is being reviewed.`;
  if (isRejected.value)
    return `Hello ${props.name}, your application needs a few updates.`;
  if (isSuspended.value)
    return `${props.name}, your expert access is currently suspended.`;
  return `Congratulations ${props.name}! Your expert profile is live.`;
});
</script>

<template>
  <Head :title="pageTitle" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-md text-center">
        <span
          class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold"
          :class="statusBadgeClass">
          <Clock v-if="isPending" class="h-3.5 w-3.5" />
          <AlertTriangle v-else-if="isRejected" class="h-3.5 w-3.5" />
          <ShieldAlert v-else-if="isSuspended" class="h-3.5 w-3.5" />
          <CheckCircle v-else class="h-3.5 w-3.5 text-emerald-600" />
          {{ statusBadgeText }}
        </span>

        <h1
          class="mt-3 text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          {{ pageTitle }}
        </h1>
      </header>

      <section
        class="space-y-6 rounded-2xl border border-outline-variant bg-surface-container p-6 shadow-modern-lg sm:p-8">
        <!-- Status Hero Banner -->
        <div
          class="rounded-xl border border-outline-variant/60 bg-surface-container-lowest p-6 text-center sm:text-left">
          <div
            class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
            <span
              class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
              :class="
                isPending
                  ? 'bg-primary/10 text-primary'
                  : isApproved
                  ? 'bg-emerald-100 text-emerald-700'
                  : 'bg-error/10 text-error'
              ">
              <Clock v-if="isPending" class="h-6 w-6" />
              <AlertTriangle v-else-if="isRejected" class="h-6 w-6" />
              <ShieldAlert v-else-if="isSuspended" class="h-6 w-6" />
              <CheckCircle v-else class="h-6 w-6" />
            </span>

            <div class="min-w-0 flex-1">
              <h2 class="text-base font-bold text-on-surface">
                {{ messageTitle }}
              </h2>
              <p class="mt-2 text-sm leading-relaxed text-on-surface-variant">
                <template v-if="isPending">
                  Our verification team is reviewing your profile, consultation
                  packages, availability, and credential document. We will send
                  updates to
                  <strong class="font-semibold text-on-surface">{{
                    email
                  }}</strong>
                  within 1-3 business days.
                </template>
                <template v-else-if="isRejected">
                  Please review the requested changes or update your profile
                  details to resubmit your application.
                </template>
                <template v-else-if="isSuspended">
                  Your profile is temporarily unavailable for bookings. Please
                  contact support for more details regarding this status
                  update.
                </template>
                <template v-else>
                  Your expert profile has been approved and is ready to accept
                  client bookings.
                </template>
              </p>
            </div>
          </div>
        </div>

        <!-- Dynamic Content Section -->
        <div
          v-if="isPending"
          class="space-y-3 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-5">
          <h3
            class="text-xs font-bold uppercase tracking-wider text-on-surface">
            What happens next
          </h3>
          <div class="grid gap-3">
            <div class="flex items-start gap-3 text-xs text-on-surface-variant">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span
                >We verify your identity and uploaded credential
                document.</span
              >
            </div>
            <div class="flex items-start gap-3 text-xs text-on-surface-variant">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span
                >You will receive an email notification as soon as review
                completes.</span
              >
            </div>
            <div class="flex items-start gap-3 text-xs text-on-surface-variant">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span>Once approved, your profile becomes publicly bookable.</span>
            </div>
          </div>
        </div>

        <!-- Action Buttons for Non-Pending States -->
        <div
          v-else
          class="grid gap-3"
          :class="isRejected ? 'sm:grid-cols-2' : 'sm:grid-cols-1'">
          <a
            href="mailto:support@konekto.id"
            class="flex h-11 items-center justify-center gap-2 rounded-xl border border-outline-variant px-4 text-xs font-bold text-on-surface-variant transition-colors hover:border-primary hover:text-primary">
            <Mail class="h-4 w-4" />
            Contact Support
          </a>
          <Link
            v-if="isRejected"
            :href="route('expert.onboarding.profile')"
            class="flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-bold text-on-primary shadow-modern-sm transition-colors hover:bg-primary/90">
            Update Profile
            <ArrowRight class="h-4 w-4" />
          </Link>
        </div>
      </section>

      <!-- Home & Logout Navigation -->
      <div class="mt-8 flex items-center justify-center gap-6 text-sm font-semibold text-on-surface-variant">
        <Link
          :href="route('welcome')"
          class="flex items-center gap-2 transition-colors hover:text-primary">
          <Home class="h-4 w-4" />
          Back to Home
        </Link>
        <span class="h-4 w-[1px] bg-outline-variant/60"></span>
        <button
          type="button"
          class="flex items-center gap-2 transition-colors hover:text-primary"
          @click="logout">
          <LogOut class="h-4 w-4" />
          Sign out
        </button>
      </div>
    </div>
  </main>
</template>
