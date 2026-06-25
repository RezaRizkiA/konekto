<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";
import type {
  OnboardingProgress,
  ReviewExpert,
  OnboardingSkill,
  OnboardingAvailabilitySlot,
  ReviewPackage,
} from "@/types/expert-onboarding";
import {
  CheckCircle,
  AlertTriangle,
  Loader2,
  ExternalLink,
  FileCheck,
  Edit2,
} from "lucide-vue-next";

interface Props {
  progress: OnboardingProgress;
  expert: ReviewExpert;
  skills: OnboardingSkill[];
  availability: OnboardingAvailabilitySlot[];
  packages: ReviewPackage[];
  is_email_verified: boolean;
}

const props = defineProps<Props>();

const isSubmitting = ref(false);
const verificationSent = ref(false);

const currentStep = 6;

const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const resendVerification = () => {
  router.post(
    route("verification.send"),
    {},
    {
      onSuccess: () => {
        verificationSent.value = true;
      },
    },
  );
};

const submitApplication = () => {
  if (!props.is_email_verified) return;
  isSubmitting.value = true;
  router.post(route("expert.onboarding.submit"), {}, {
    onFinish: () => {
      isSubmitting.value = false;
    },
  });
};

const availableDays = props.availability.filter((s) => s.is_available);

const truncateBio = (bio: string | null, max = 160): string => {
  if (!bio) return "—";
  return bio.length > max ? bio.slice(0, max) + "…" : bio;
};
</script>

<template>
  <div>
    <Head title="Review Application — Konekto" />

    <div
      class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
    >
      <!-- Watermark -->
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
              Review &
              <span class="text-transparent" style="-webkit-text-stroke: 2px black">Submit</span>
            </h1>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Check everything looks good before submitting your expert application.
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

          <div class="space-y-6">
            <!-- Email Verification Banner -->
            <div
              v-if="!is_email_verified"
              class="border-2 border-amber-500 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center gap-4"
            >
              <div class="flex items-start gap-3 flex-1">
                <AlertTriangle class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                <div>
                  <p class="font-bold text-amber-900 text-sm">
                    Verifikasi email Anda sebelum submit
                  </p>
                  <p class="text-xs text-amber-700 font-medium mt-0.5">
                    Kami telah mengirimkan link verifikasi ke
                    <span class="font-bold">{{ expert.email }}</span>
                  </p>
                  <p
                    v-if="verificationSent"
                    class="text-xs text-green-700 font-bold mt-1 flex items-center gap-1"
                  >
                    <CheckCircle class="h-3 w-3" />
                    Email verifikasi telah dikirim ulang!
                  </p>
                </div>
              </div>
              <button
                type="button"
                @click="resendVerification"
                class="border-2 border-amber-600 bg-white text-amber-800 px-4 py-2 text-xs font-bold uppercase tracking-widest hover:bg-amber-600 hover:text-white transition-all shrink-0"
              >
                Kirim Ulang Email Verifikasi
              </button>
            </div>

            <!-- Verified badge -->
            <div
              v-else
              class="flex items-center gap-2 border-2 border-green-500 bg-green-50 px-4 py-3"
            >
              <CheckCircle class="h-5 w-5 text-green-600 shrink-0" />
              <span class="text-sm font-bold text-green-800">Email Terverifikasi ✓</span>
            </div>

            <!-- Section: Profile -->
            <div class="border-2 border-black bg-white">
              <div
                class="flex items-center justify-between border-b-2 border-black px-5 py-3 bg-gray-50"
              >
                <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                  Profil
                </h2>
                <Link
                  :href="route('expert.onboarding.profile')"
                  class="flex items-center gap-1 text-xs font-bold uppercase tracking-widest hover:text-primary transition-colors"
                >
                  <Edit2 class="h-3 w-3" />
                  Edit
                </Link>
              </div>
              <div class="p-5 space-y-3">
                <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                  <div>
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      Name
                    </p>
                    <p class="font-bold">{{ expert.name }}</p>
                  </div>
                  <div>
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      Profession
                    </p>
                    <p class="font-bold">{{ expert.profession ?? "—" }}</p>
                  </div>
                  <div>
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      Experience
                    </p>
                    <p class="font-bold">
                      {{ expert.years_of_experience ? `${expert.years_of_experience} years` : "—" }}
                    </p>
                  </div>
                  <div>
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      Verification Doc
                    </p>
                    <p class="font-bold flex items-center gap-1">
                      <FileCheck
                        v-if="expert.has_verification_doc"
                        class="h-4 w-4 text-green-600"
                      />
                      {{ expert.has_verification_doc ? "Uploaded" : "Not uploaded" }}
                    </p>
                  </div>
                  <div class="col-span-2" v-if="expert.linkedin_url">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      LinkedIn
                    </p>
                    <a
                      :href="expert.linkedin_url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="font-bold text-primary underline decoration-2 underline-offset-2 flex items-center gap-1 hover:opacity-80 transition-opacity"
                    >
                      {{ expert.linkedin_url }}
                      <ExternalLink class="h-3 w-3 shrink-0" />
                    </a>
                  </div>
                  <div class="col-span-2" v-if="expert.bio">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-gray-500 mb-0.5">
                      Bio
                    </p>
                    <p class="text-sm text-gray-700 leading-relaxed">
                      {{ truncateBio(expert.bio) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Section: Skills -->
            <div class="border-2 border-black bg-white">
              <div
                class="flex items-center justify-between border-b-2 border-black px-5 py-3 bg-gray-50"
              >
                <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                  Keahlian
                </h2>
                <Link
                  :href="route('expert.onboarding.skills')"
                  class="flex items-center gap-1 text-xs font-bold uppercase tracking-widest hover:text-primary transition-colors"
                >
                  <Edit2 class="h-3 w-3" />
                  Edit
                </Link>
              </div>
              <div class="p-5">
                <div v-if="skills.length > 0" class="flex flex-wrap gap-2">
                  <span
                    v-for="skill in skills"
                    :key="skill.id"
                    class="bg-black text-white px-3 py-1.5 text-xs font-bold uppercase border-2 border-black"
                  >
                    {{ skill.name }}
                  </span>
                </div>
                <p v-else class="text-sm text-gray-400 italic">
                  Belum diatur — tambahkan keahlian untuk meningkatkan visibilitas.
                </p>
              </div>
            </div>

            <!-- Section: Availability -->
            <div class="border-2 border-black bg-white">
              <div
                class="flex items-center justify-between border-b-2 border-black px-5 py-3 bg-gray-50"
              >
                <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                  Jadwal Tersedia
                </h2>
                <Link
                  :href="route('expert.onboarding.availability')"
                  class="flex items-center gap-1 text-xs font-bold uppercase tracking-widest hover:text-primary transition-colors"
                >
                  <Edit2 class="h-3 w-3" />
                  Edit
                </Link>
              </div>
              <div class="p-5">
                <div v-if="availableDays.length > 0" class="space-y-2">
                  <div
                    v-for="slot in availableDays"
                    :key="slot.day_of_week"
                    class="flex items-center gap-4 text-sm"
                  >
                    <span class="font-mono font-bold uppercase w-28 shrink-0">
                      {{ slot.day_name }}
                    </span>
                    <span class="text-gray-600 font-medium">
                      {{ slot.start_time }} — {{ slot.end_time }}
                    </span>
                  </div>
                </div>
                <p v-else class="text-sm text-gray-400 italic">Belum diatur</p>
              </div>
            </div>

            <!-- Section: Packages -->
            <div class="border-2 border-black bg-white">
              <div
                class="flex items-center justify-between border-b-2 border-black px-5 py-3 bg-gray-50"
              >
                <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                  Paket Konsultasi
                </h2>
                <Link
                  :href="route('expert.onboarding.packages')"
                  class="flex items-center gap-1 text-xs font-bold uppercase tracking-widest hover:text-primary transition-colors"
                >
                  <Edit2 class="h-3 w-3" />
                  Edit
                </Link>
              </div>
              <div class="p-5">
                <div v-if="packages.length > 0" class="space-y-3">
                  <div
                    v-for="pkg in packages"
                    :key="pkg.key"
                    class="flex items-center justify-between border-2 border-black p-3"
                  >
                    <div>
                      <p class="font-bold text-sm uppercase">{{ pkg.name }}</p>
                      <p
                        v-if="pkg.difficulty_level"
                        class="text-xs text-gray-500 font-mono uppercase"
                      >
                        {{ pkg.difficulty_level }}
                      </p>
                    </div>
                    <span class="font-black text-lg">{{ pkg.formatted_price }}</span>
                  </div>
                </div>
                <p v-else class="text-sm text-gray-400 italic">Belum diatur</p>
              </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 relative">
              <button
                type="button"
                @click="submitApplication"
                :disabled="!is_email_verified || isSubmitting"
                :title="!is_email_verified ? 'Verifikasi email Anda terlebih dahulu' : ''"
                class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:shadow-[6px_6px_0px_0px_#000000] disabled:hover:translate-y-0"
              >
                <span class="flex items-center justify-center gap-3">
                  <Loader2 v-if="isSubmitting" class="h-5 w-5 animate-spin" />
                  <span>{{ isSubmitting ? "Submitting..." : "Submit Application" }}</span>
                </span>
              </button>
              <p
                v-if="!is_email_verified"
                class="mt-2 text-center text-xs font-mono text-amber-600 uppercase tracking-widest"
              >
                Verifikasi email diperlukan sebelum submit
              </p>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</template>
