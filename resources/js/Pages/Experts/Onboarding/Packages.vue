<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import { useFormErrorHandler } from "@/Composables/useFormErrorHandler";
import { useValidator } from "@/Composables/useValidator";
import { packagesSchema } from "@/Schemas/expert";
import { useLogout } from "@/composables/auth/useLogout";
import type {
  OnboardingPackage,
  OnboardingProgress,
} from "@/types/expert-onboarding";
import { Head, router, useForm } from "@inertiajs/vue3";
import {
  ArrowRight,
  Loader2,
  LogOut,
  Package,
  Plus,
  X,
} from "lucide-vue-next";
import { ref } from "vue";

interface Props {
  progress: OnboardingProgress;
  packages: OnboardingPackage[];
}

interface PackageItemForm {
  key: "basic" | "standard" | "advanced";
  price: number | null;
  features: string[];
  is_active: boolean;
}

interface PackagesForm {
  packages: PackageItemForm[];
}

const props = defineProps<Props>();
const { logout } = useLogout();
const { validate } = useValidator();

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

const addFeature = (packageIndex: number): void => {
  const value = newFeatures.value[packageIndex].trim();
  const features = form.packages[packageIndex].features;

  if (value === "" || features.length >= 10) return;

  features.push(value);
  newFeatures.value[packageIndex] = "";
};

const removeFeature = (packageIndex: number, featureIndex: number): void => {
  form.packages[packageIndex].features.splice(featureIndex, 1);
};

const togglePackage = (index: number): void => {
  form.packages[index].is_active = !form.packages[index].is_active;
};

const skipPackages = (): void => {
  router.visit(route("expert.onboarding.review"));
};

const savePackages = (): void => {
  const isValid = validate(form, packagesSchema, {
    packages: form.packages,
  });

  if (!isValid) return;

  form.put(route("expert.onboarding.packages.save"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Set your packages" />

  <main
    class="min-h-screen bg-surface-container-low font-jakarta text-on-surface selection:bg-primary selection:text-on-primary">
    <div class="mx-auto w-full max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
      <header class="mx-auto mb-8 w-full max-w-sm">
        <h1
          class="text-2xl font-black tracking-tight text-on-surface sm:text-3xl">
          Set your packages
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          Choose the consultation packages clients can book and set clear
          pricing for each active option.
        </p>

        <div class="mt-5 w-full">
          <p class="text-xs font-semibold text-on-surface-variant">
            Step 4 of 5
          </p>
          <div
            class="mt-2 grid grid-cols-5 gap-1.5"
            role="progressbar"
            aria-label="Expert onboarding progress"
            aria-valuemin="1"
            aria-valuemax="5"
            aria-valuenow="4">
            <span
              v-for="step in 4"
              :key="`complete-${step}`"
              class="h-1 rounded-full bg-primary"></span>
            <span
              v-for="step in 1"
              :key="`remaining-${step}`"
              class="h-1 rounded-full bg-outline-variant"></span>
          </div>
        </div>
      </header>

      <form
        class="rounded-2xl border border-outline-variant bg-surface-container p-5 shadow-modern-lg sm:p-8"
        @submit.prevent="savePackages">
        <div class="mb-5 flex items-start gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
            <Package class="h-5 w-5" />
          </span>
          <div>
            <h2 class="text-sm font-semibold">Consultation packages</h2>
            <p class="mt-1 text-xs leading-5 text-on-surface-variant">
              Enable the packages you want to offer, add a price, and list what
              clients receive.
            </p>
          </div>
        </div>

        <div
          class="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest">
          <div
            v-for="(pkg, packageIndex) in form.packages"
            :key="pkg.key"
            class="border-b border-outline-variant p-4 last:border-b-0">
            <div class="flex items-start gap-3">
              <button
                type="button"
                role="switch"
                :aria-checked="pkg.is_active"
                :aria-label="`Toggle ${props.packages[packageIndex]?.name ?? pkg.key}`"
                class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20"
                :class="
                  pkg.is_active ? 'bg-primary' : 'bg-outline-variant'
                "
                @click="togglePackage(packageIndex)">
                <span
                  class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                  :class="
                    pkg.is_active ? 'translate-x-5' : 'translate-x-0'
                  "></span>
              </button>

              <div class="min-w-0 flex-1">
                <div
                  class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                  <div>
                    <h3
                      class="text-sm font-semibold"
                      :class="
                        pkg.is_active
                          ? 'text-on-surface'
                          : 'text-on-surface-variant'
                      ">
                      {{ props.packages[packageIndex]?.name ?? pkg.key }}
                    </h3>
                    <p
                      v-if="props.packages[packageIndex]?.subtitle"
                      class="mt-1 text-xs leading-5 text-on-surface-variant">
                      {{ props.packages[packageIndex]?.subtitle }}
                    </p>
                  </div>
                  <span
                    class="w-fit rounded-full bg-surface-container px-2.5 py-1 text-[11px] font-semibold uppercase text-on-surface-variant">
                    {{
                      props.packages[packageIndex]?.difficulty_level ?? pkg.key
                    }}
                  </span>
                </div>

                <Transition name="fade" mode="out-in">
                  <div
                    v-if="pkg.is_active"
                    :key="`active-${pkg.key}`"
                    class="mt-4 space-y-4">
                    <div class="space-y-2">
                      <label
                        :for="`price_${pkg.key}`"
                        class="text-xs font-semibold text-on-surface-variant">
                        Price
                      </label>
                      <div class="relative">
                        <span
                          class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-semibold text-on-surface-variant">
                          Rp
                        </span>
                        <input
                          :id="`price_${pkg.key}`"
                          v-model.number="form.packages[packageIndex].price"
                          type="number"
                          min="50000"
                          step="10000"
                          placeholder="50000"
                          class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-lowest pl-10 pr-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15" />
                      </div>
                      <p
                        v-if="pkg.price !== null && pkg.price > 0"
                        class="text-xs text-on-surface-variant">
                        {{ formatPrice(pkg.price) }}
                      </p>
                    </div>

                    <div class="space-y-2">
                      <label
                        :for="`feature_${pkg.key}`"
                        class="text-xs font-semibold text-on-surface-variant">
                        Features
                      </label>
                      <ul
                        v-if="pkg.features.length > 0"
                        class="flex flex-wrap gap-2">
                        <li
                          v-for="(feature, featureIndex) in pkg.features"
                          :key="`${pkg.key}-${featureIndex}`"
                          class="flex min-w-0 max-w-full items-center gap-2 rounded-full bg-surface-container px-3 py-1.5 text-xs font-medium text-on-surface">
                          <span class="truncate">{{ feature }}</span>
                          <button
                            type="button"
                            class="shrink-0 text-on-surface-variant transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :aria-label="`Remove feature ${feature}`"
                            @click="
                              removeFeature(packageIndex, featureIndex)
                            ">
                            <X class="h-3.5 w-3.5" />
                          </button>
                        </li>
                      </ul>

                      <div class="grid grid-cols-[1fr_auto] gap-2">
                        <input
                          :id="`feature_${pkg.key}`"
                          v-model="newFeatures[packageIndex]"
                          type="text"
                          placeholder="Add a feature"
                          :disabled="pkg.features.length >= 10"
                          class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15 disabled:cursor-not-allowed disabled:opacity-60"
                          @keydown.enter.prevent="addFeature(packageIndex)" />
                        <button
                          type="button"
                          :disabled="pkg.features.length >= 10"
                          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60"
                          :aria-label="`Add feature to ${props.packages[packageIndex]?.name ?? pkg.key}`"
                          @click="addFeature(packageIndex)">
                          <Plus class="h-4 w-4" />
                        </button>
                      </div>
                    </div>
                  </div>
                  <p
                    v-else
                    :key="`inactive-${pkg.key}`"
                    class="mt-4 text-sm text-on-surface-variant">
                    Not offered
                  </p>
                </Transition>
              </div>
            </div>
          </div>
        </div>

        <InputError :message="getError('packages')" class="mt-4" />

        <button
          type="submit"
          :disabled="form.processing"
          class="mt-8 flex h-14 w-full items-center justify-center gap-3 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">
          <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
          <span>
            {{ form.processing ? "Saving packages..." : "Next Step" }}
          </span>
          <ArrowRight v-if="!form.processing" class="h-5 w-5" />
        </button>

        <button
          type="button"
          class="mx-auto mt-5 flex text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary"
          @click="skipPackages">
          Skip for now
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
