<script setup lang="ts">
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { useValidator } from "@/Composables/useValidator";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { packagesSchema } from "@/Schemas/expert";
import type { OnboardingProgress, OnboardingPackage } from "@/types/expert-onboarding";
import { Plus, X, Star } from "lucide-vue-next";
import InputError from "@/Components/InputError.vue";

interface Props {
  progress: OnboardingProgress;
  packages: OnboardingPackage[];
}

const props = defineProps<Props>();

const { validate } = useValidator();

interface PackageItemForm {
  key: 'basic' | 'standard' | 'advanced';
  price: number | null;
  features: string[];
  is_active: boolean;
}

interface PackagesForm {
  packages: PackageItemForm[];
}

const form = useForm<PackagesForm>({
  packages: props.packages.map((pkg) => ({
    key: pkg.key,
    price: pkg.price,
    features: [...pkg.features],
    is_active: pkg.is_active,
  })),
});

const { getError } = useFormErrorHandler(form);

const newFeatures = ref<string[]>(props.packages.map(() => ""));

const formatPrice = (price: number): string =>
  "Rp " + price.toLocaleString("id-ID");

const addFeature = (pkgIdx: number) => {
  const val = newFeatures.value[pkgIdx].trim();
  const features = form.packages[pkgIdx].features;
  if (val && features && features.length < 10) {
    features.push(val);
    newFeatures.value[pkgIdx] = "";
  }
};

const removeFeature = (pkgIdx: number, featureIdx: number) => {
  form.packages[pkgIdx].features?.splice(featureIdx, 1);
};

const difficultyBadgeClass = (level: string): string => {
  const normalized = level.toLowerCase();
  if (normalized === "beginner" || normalized === "basic")
    return "bg-green-100 text-green-800 border-green-400";
  if (normalized === "intermediate" || normalized === "standard")
    return "bg-blue-100 text-blue-800 border-blue-400";
  return "bg-purple-100 text-purple-800 border-purple-400";
};

const currentStep = 5;

const steps: Array<{ number: number; label: string }> = [
  { number: 1, label: "Account" },
  { number: 2, label: "Profile" },
  { number: 3, label: "Skills" },
  { number: 4, label: "Availability" },
  { number: 5, label: "Packages" },
  { number: 6, label: "Review" },
];

const skipPackages = () => {
  router.visit(route("expert.onboarding.review"));
};

const savePackages = () => {
  const isValid = validate(form, packagesSchema, {
    packages: form.packages,
  });
  if (!isValid) return;
  form.put(route("expert.onboarding.packages.save"));
};
</script>

<template>
  <div>
    <Head title="Consultation Packages — Konekto" />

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
      <main class="flex-1 w-full mx-auto px-4 py-12 md:py-16 relative z-10 max-w-6xl">
        <div
          class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative"
        >
          <!-- Heading -->
          <div class="mb-10 text-center">
            <div class="flex items-center justify-center gap-3 mb-4">
              <h1
                class="text-4xl md:text-5xl font-black uppercase tracking-tighter leading-none"
              >
                Consultation
                <span class="text-transparent" style="-webkit-text-stroke: 2px black">
                  Packages
                </span>
              </h1>
              <span
                class="bg-amber-400 border-2 border-black px-2 py-1 text-xs font-black uppercase tracking-widest shadow-[2px_2px_0px_0px_#000] shrink-0"
              >
                Optional
              </span>
            </div>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Set pricing and features for your consultation packages. You can update them anytime.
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

          <!-- Package Cards -->
          <form @submit.prevent="savePackages" class="space-y-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div
                v-for="(pkg, pkgIdx) in form.packages"
                :key="pkg.key"
                class="border-2 border-black relative transition-all"
                :class="pkg.is_active ? 'bg-white shadow-[6px_6px_0px_0px_#000]' : 'bg-gray-50 opacity-70'"
              >
                <!-- Popular badge for standard -->
                <div
                  v-if="pkg.key === 'standard'"
                  class="absolute -top-3 left-1/2 -translate-x-1/2"
                >
                  <span
                    class="bg-primary text-white border-2 border-black px-3 py-0.5 text-xs font-black uppercase tracking-widest shadow-[2px_2px_0px_0px_#000] flex items-center gap-1"
                  >
                    <Star class="h-3 w-3 fill-current" />
                    Popular
                  </span>
                </div>

                <!-- Card Header -->
                <div class="border-b-2 border-black p-5">
                  <div class="flex items-start justify-between mb-2">
                    <div>
                      <h3 class="text-xl font-black uppercase tracking-tight">
                        {{ props.packages[pkgIdx]?.name ?? pkg.key }}
                      </h3>
                      <p class="text-xs text-gray-500 font-medium mt-0.5">
                        {{ props.packages[pkgIdx]?.subtitle ?? "" }}
                      </p>
                    </div>
                    <!-- Active toggle -->
                    <button
                      type="button"
                      @click="pkg.is_active = !pkg.is_active"
                      class="relative w-11 h-6 border-2 border-black transition-all shrink-0 ml-2"
                      :class="pkg.is_active ? 'bg-primary' : 'bg-gray-200'"
                      :aria-label="`Toggle ${props.packages[pkgIdx]?.name}`"
                    >
                      <span
                        class="absolute top-0.5 w-4 h-4 bg-white border border-black transition-all"
                        :class="pkg.is_active ? 'left-4' : 'left-0.5'"
                      ></span>
                    </button>
                  </div>
                  <span
                    class="inline-block border-2 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest"
                    :class="difficultyBadgeClass(props.packages[pkgIdx]?.difficulty_level ?? pkg.key)"
                  >
                    {{ props.packages[pkgIdx]?.difficulty_level ?? pkg.key }}
                  </span>
                </div>

                <!-- Card Body -->
                <div class="p-5 space-y-4" :class="{ 'opacity-50 pointer-events-none': !pkg.is_active }">
                  <!-- Price Input -->
                  <div class="space-y-2">
                    <label
                      :for="`price_${pkg.key}`"
                      class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    >
                      Price (IDR)
                    </label>
                    <div class="relative">
                      <span
                        class="absolute inset-y-0 left-0 flex items-center pl-3 font-bold text-sm text-gray-600 pointer-events-none"
                      >
                        Rp
                      </span>
                      <input
                        :id="`price_${pkg.key}`"
                        v-model.number="pkg.price"
                        type="number"
                        min="50000"
                        step="10000"
                        placeholder="50000"
                        class="block w-full border-2 border-black bg-white pl-10 pr-4 py-3 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                      />
                    </div>
                    <p v-if="pkg.price && pkg.price > 0" class="text-xs font-mono text-gray-500">
                      {{ formatPrice(pkg.price) }}
                    </p>
                  </div>

                  <!-- Features -->
                  <div class="space-y-2">
                    <label class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                      Features
                    </label>
                    <ul v-if="pkg.features && pkg.features.length > 0" class="space-y-1.5">
                      <li
                        v-for="(feat, featIdx) in pkg.features"
                        :key="featIdx"
                        class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 px-3 py-1.5"
                      >
                        <span class="text-xs font-bold truncate">{{ feat }}</span>
                        <button
                          type="button"
                          @click="removeFeature(pkgIdx, featIdx)"
                          class="text-red-400 hover:text-red-600 transition-colors shrink-0"
                          :aria-label="`Remove feature ${feat}`"
                        >
                          <X class="h-3 w-3" />
                        </button>
                      </li>
                    </ul>
                    <div class="flex gap-2">
                      <input
                        v-model="newFeatures[pkgIdx]"
                        type="text"
                        placeholder="Add a feature..."
                        @keydown.enter.prevent="addFeature(pkgIdx)"
                        :disabled="(pkg.features?.length ?? 0) >= 10"
                        class="flex-1 border-2 border-black bg-white p-2 text-xs font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[2px_2px_0px_0px_#135bec] transition-all disabled:opacity-50"
                      />
                      <button
                        type="button"
                        @click="addFeature(pkgIdx)"
                        :disabled="(pkg.features?.length ?? 0) >= 10"
                        class="border-2 border-black p-2 hover:bg-black hover:text-white transition-all disabled:opacity-50"
                      >
                        <Plus class="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Inactive overlay message -->
                <div
                  v-if="!pkg.is_active"
                  class="px-5 pb-5 text-center"
                >
                  <p class="text-xs font-mono text-gray-400 uppercase tracking-widest">
                    Toggle on to activate this package
                  </p>
                </div>
              </div>
            </div>

            <!-- Global error from refine -->
            <InputError :message="getError('packages')" />

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 pt-4">
              <button
                type="button"
                @click="skipPackages"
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
