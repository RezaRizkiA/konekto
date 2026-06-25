<script setup lang="ts">
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import type { OnboardingProgress, OnboardingAvailabilitySlot } from "@/types/expert-onboarding";

interface Props {
  progress: OnboardingProgress;
  availability: OnboardingAvailabilitySlot[];
}

const props = defineProps<Props>();

interface AvailabilitySlotForm {
  day_of_week: number;
  is_available: boolean;
  start_time: string;
  end_time: string;
}

interface AvailabilityForm {
  availability: AvailabilitySlotForm[];
}

const form = useForm<AvailabilityForm>({
  availability: props.availability.map((slot) => ({
    day_of_week: slot.day_of_week,
    is_available: slot.is_available,
    start_time: slot.start_time,
    end_time: slot.end_time,
  })),
});

const currentStep = 4;

const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const skipAvailability = () => {
  router.visit(route("expert.onboarding.packages"));
};

const saveAvailability = () => {
  form.put(route("expert.onboarding.availability.save"));
};
</script>

<template>
  <div>
    <Head title="Availability — Konekto" />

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
            <div class="flex items-center justify-center gap-3 mb-4">
              <h1
                class="text-4xl md:text-5xl font-black uppercase tracking-tighter leading-none"
              >
                Set Your
                <span class="text-transparent" style="-webkit-text-stroke: 2px black">
                  Schedule
                </span>
              </h1>
              <span
                class="bg-amber-400 border-2 border-black px-2 py-1 text-xs font-black uppercase tracking-widest shadow-[2px_2px_0px_0px_#000] shrink-0"
              >
                Optional
              </span>
            </div>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Let clients know when you're available for consultations. You can update this anytime.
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

          <!-- Availability rows -->
          <form @submit.prevent="saveAvailability" class="space-y-8">
            <div class="space-y-3">
              <div
                v-for="(slot, idx) in form.availability"
                :key="slot.day_of_week"
                class="border-2 border-black p-4 flex flex-col sm:flex-row sm:items-center gap-4 transition-all"
                :class="slot.is_available ? 'bg-white' : 'bg-gray-50'"
              >
                <!-- Day name + toggle -->
                <div class="flex items-center gap-4 sm:w-40 shrink-0">
                  <!-- Toggle -->
                  <button
                    type="button"
                    @click="form.availability[idx].is_available = !form.availability[idx].is_available"
                    class="relative w-12 h-6 border-2 border-black transition-all shrink-0"
                    :class="slot.is_available ? 'bg-primary' : 'bg-gray-200'"
                    :aria-label="`Toggle ${props.availability[idx]?.day_name}`"
                  >
                    <span
                      class="absolute top-0.5 w-4 h-4 bg-white border border-black transition-all"
                      :class="slot.is_available ? 'left-5' : 'left-0.5'"
                    ></span>
                  </button>
                  <span
                    class="font-mono text-sm font-bold uppercase tracking-widest"
                    :class="slot.is_available ? 'text-black' : 'text-gray-400'"
                  >
                    {{ props.availability[idx]?.day_name ?? `Day ${slot.day_of_week}` }}
                  </span>
                </div>

                <!-- Time inputs (shown when available) -->
                <Transition name="fade">
                  <div v-if="slot.is_available" class="flex items-center gap-3 flex-1">
                    <div class="flex items-center gap-2 flex-1">
                      <label
                        :for="`start_${slot.day_of_week}`"
                        class="font-mono text-xs font-bold uppercase tracking-widest text-gray-600 shrink-0"
                      >
                        From
                      </label>
                      <input
                        :id="`start_${slot.day_of_week}`"
                        v-model="form.availability[idx].start_time"
                        type="time"
                        class="flex-1 border-2 border-black bg-white p-2 text-sm font-bold focus:outline-none focus:shadow-[2px_2px_0px_0px_#135bec] transition-all"
                      />
                    </div>
                    <span class="font-bold text-gray-500">—</span>
                    <div class="flex items-center gap-2 flex-1">
                      <label
                        :for="`end_${slot.day_of_week}`"
                        class="font-mono text-xs font-bold uppercase tracking-widest text-gray-600 shrink-0"
                      >
                        To
                      </label>
                      <input
                        :id="`end_${slot.day_of_week}`"
                        v-model="form.availability[idx].end_time"
                        type="time"
                        class="flex-1 border-2 border-black bg-white p-2 text-sm font-bold focus:outline-none focus:shadow-[2px_2px_0px_0px_#135bec] transition-all"
                      />
                    </div>
                  </div>
                  <div v-else class="flex-1">
                    <span class="text-xs font-mono text-gray-400 uppercase tracking-widest">
                      Not available
                    </span>
                  </div>
                </Transition>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-4">
              <button
                type="button"
                @click="skipAvailability"
                class="border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all"
              >
                Skip for now
              </button>
              <button
                type="submit"
                :disabled="form.processing"
                class="flex-1 bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed"
              >
                {{ form.processing ? "Saving..." : "Save & Continue" }}
              </button>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
