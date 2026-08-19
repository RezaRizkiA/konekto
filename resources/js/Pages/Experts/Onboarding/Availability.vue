<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useLogout } from "@/composables/auth/useLogout";
import { availabilitySchema } from "@/Schemas/expert";
import type { OnboardingAvailabilitySlot } from "@/types/expert-onboarding";
import { Head, useForm } from "@inertiajs/vue3";
import { ArrowRight, Clock, Copy, Loader2, LogOut } from "lucide-vue-next";
import { computed } from "vue";

interface Props {
  availability: OnboardingAvailabilitySlot[];
}

interface AvailabilitySlotForm {
  day_of_week: number;
  is_available: boolean;
  start_time: string;
  end_time: string;
}

interface AvailabilityForm {
  availability: AvailabilitySlotForm[];
}

const props = defineProps<Props>();
const { logout } = useLogout();
const { validate } = useValidator();

const form = useForm<AvailabilityForm>({
  availability: props.availability.map((slot) => ({
    day_of_week: slot.day_of_week,
    is_available: slot.is_available,
    start_time: slot.start_time,
    end_time: slot.end_time,
  })),
});

const { getError } = useFormErrorHandler(form);

const activeSlotsCount = computed<number>(
  () => form.availability.filter((slot) => slot.is_available).length,
);

const toggleAvailability = (index: number): void => {
  form.availability[index].is_available =
    !form.availability[index].is_available;
  form.clearErrors("availability");
};

const copyAvailability = (sourceIndex: number): void => {
  const source = form.availability[sourceIndex];

  form.availability.forEach((slot, index) => {
    if (index === sourceIndex || !slot.is_available) return;

    slot.start_time = source.start_time;
    slot.end_time = source.end_time;
  });

  form.clearErrors("availability");
};

const saveAvailability = (): void => {
  const isValid = validate(form, availabilitySchema, {
    availability: form.availability,
  });

  if (!isValid) return;

  form.put(route("expert.onboarding.availability.save"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Set your availability" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Set your availability
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Let clients know when you are generally available for consultations.
          You can update these hours later.
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 3 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="3">
            <span
              v-for="step in 3"
              :key="`complete-${step}`"
              class="h-1 rounded-full bg-primary"></span>
            <span
              v-for="step in 2"
              :key="`remaining-${step}`"
              class="h-1 rounded-full bg-outline-variant"></span>
          </div>
        </div>
      </header>

      <form
        class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-lg sm:p-8"
        @submit.prevent="saveAvailability">
        <!-- header -->
        <div class="mb-5 flex items-start justify-between gap-4">
          <div class="flex items-start gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
              <Clock class="h-5 w-5" />
            </span>
            <div>
              <h2 class="text-sm font-semibold text-on-surface">Weekly schedule</h2>
              <p class="mt-1 text-xs leading-5 text-on-surface-variant">
                Enable the days you accept sessions and set the available time
                range.
              </p>
            </div>
          </div>
          <span
            class="shrink-0 rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant"
            :class="{ 'text-success': activeSlotsCount > 0 }">
            {{ activeSlotsCount }} / 7 days available
          </span>
        </div>

        <div
          class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest">
          <div
            v-for="(slot, index) in form.availability"
            :key="slot.day_of_week"
            class="flex flex-col gap-4 border-b border-outline-variant p-4 last:border-b-0 sm:flex-row sm:items-center">
            <div class="flex items-center gap-3 sm:w-44 sm:shrink-0">
              <button
                type="button"
                role="switch"
                :aria-checked="slot.is_available"
                :aria-label="`Toggle ${props.availability[index]?.day_name}`"
                class="relative h-6 w-11 shrink-0 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20"
                :class="
                  slot.is_available
                    ? 'bg-primary'
                    : 'bg-outline-variant'
                "
                @click="toggleAvailability(index)">
                <span
                  class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                  :class="
                    slot.is_available
                      ? 'translate-x-5'
                      : 'translate-x-0'
                  "></span>
              </button>
              <span
                class="text-sm font-semibold"
                :class="
                  slot.is_available
                    ? 'text-on-surface'
                    : 'text-on-surface-variant'
                ">
                {{
                  props.availability[index]?.day_name ??
                  `Day ${slot.day_of_week}`
                }}
              </span>
            </div>

            <Transition name="fade" mode="out-in">
              <div
                v-if="slot.is_available"
                :key="`time-${slot.day_of_week}`"
                class="flex-1 space-y-1">
                <div class="grid grid-cols-[1fr_auto_1fr_auto] items-center gap-3">
                  <label class="sr-only" :for="`start_${slot.day_of_week}`">
                    Start time
                  </label>
                  <input
                    :id="`start_${slot.day_of_week}`"
                    v-model="form.availability[index].start_time"
                    type="time"
                    required
                    class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15" />
                  <span class="text-xs font-medium text-on-surface-variant">
                    to
                  </span>
                  <label class="sr-only" :for="`end_${slot.day_of_week}`">
                    End time
                  </label>
                  <input
                    :id="`end_${slot.day_of_week}`"
                    v-model="form.availability[index].end_time"
                    type="time"
                    required
                    class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15" />
                  <button
                    type="button"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    :aria-label="`Copy ${props.availability[index]?.day_name ?? `day ${slot.day_of_week}`} hours to other active days`"
                    @click="copyAvailability(index)">
                    <Copy class="h-4 w-4" />
                  </button>
                </div>
                <InputError :message="(form.errors as Record<string, string | undefined>)[`availability.${index}.end_time`] || (form.errors as Record<string, string | undefined>)[`availability.${index}.start_time`]" />
              </div>
              <p
                v-else
                :key="`unavailable-${slot.day_of_week}`"
                class="flex-1 text-sm text-on-surface-variant">
                Unavailable
              </p>
            </Transition>
          </div>
        </div>

        <InputError class="mt-3" :message="getError('availability')" />

        <button
          type="submit"
          :disabled="form.processing"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
          <span>
            {{ form.processing ? "Saving availability..." : "Next Step" }}
          </span>
          <ArrowRight v-if="!form.processing" class="h-5 w-5" />
        </button>
      </form>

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

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
