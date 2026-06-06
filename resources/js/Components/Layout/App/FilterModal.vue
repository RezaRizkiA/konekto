<script setup lang="ts">
import { ref, watch } from "vue";
import { Icon } from "@iconify/vue";

const props = defineProps<{
  show: boolean;
  activeSort?: string;
}>();

const emit = defineEmits<{
  close: [];
  apply: [sort: string];
}>();

const selectedSort = ref(props.activeSort || "recommended");

watch(
  () => props.show,
  (newVal) => {
    if (newVal) {
      selectedSort.value = props.activeSort || "recommended";
    }
  },
);

const sortOptions = [
  {
    value: "recommended",
    label: "Recommended",
    description: "Best match for your filters",
    icon: "lucide:sparkles",
  },
  {
    value: "price_high_low",
    label: "Price High - Low",
    description: "Premium consultation first",
    icon: "lucide:arrow-down-up",
  },
  {
    value: "price_low_high",
    label: "Price Low - High",
    description: "Most affordable first",
    icon: "lucide:arrow-up-down",
  },
  {
    value: "highest_ratings",
    label: "Highest Ratings",
    description: "Top rated experts first",
    icon: "lucide:star",
  },
  {
    value: "most_reviewed",
    label: "Most Reviewed",
    description: "Experts with the most feedback",
    icon: "lucide:message-circle",
  },
];

const handleReset = () => {
  selectedSort.value = "recommended";
};

const handleApply = () => {
  emit('apply', selectedSort.value);
  emit('close');
};
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="show"
        class="fixed inset-0 z-100 flex items-end justify-center p-3 sm:items-center sm:p-6">
        <button
          type="button"
          aria-label="Close filters"
          class="absolute inset-0 bg-scrim/50 backdrop-blur-sm transition-opacity"
          @click="emit('close')"></button>

        <Transition
          enter-active-class="transition duration-300 ease-out delay-75"
          enter-from-class="translate-y-8 opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100 translate-y-0"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="translate-y-6 opacity-0 scale-95">
          <div
            v-if="show"
            class="relative z-10 flex max-h-[90dvh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-lg">
            <div class="flex items-start justify-between gap-4 border-b border-outline-variant px-5 py-4 sm:px-6">
              <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                  <Icon icon="lucide:sliders-horizontal" class="h-5 w-5" />
                </div>
                <div>
                  <h2 class="text-lg font-black tracking-normal text-on-surface">
                    Filters
                  </h2>
                  <p class="mt-1 text-sm leading-5 text-on-surface-variant">
                    Choose how experts are ordered.
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-3">
                <button
                  type="button"
                  @click="handleReset"
                  class="text-sm font-semibold text-on-surface-variant transition-colors hover:text-primary">
                  Reset
                </button>
                <button
                  type="button"
                  @click="emit('close')"
                  class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                  aria-label="Close filters">
                  <Icon icon="lucide:x" class="h-5 w-5" />
                </button>
              </div>
            </div>

            <div class="overflow-y-auto px-5 py-5 sm:px-6">
              <section>
                <h3 class="text-sm font-black uppercase tracking-wider text-on-surface">
                  Sort by
                </h3>
                <div class="mt-3 grid gap-2">
                  <label
                    v-for="option in sortOptions"
                    :key="option.value"
                    class="group flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition-all"
                    :class="
                      selectedSort === option.value
                        ? 'border-primary bg-primary/5 shadow-modern-sm'
                        : 'border-outline-variant bg-surface-container-lowest hover:border-primary/60 hover:bg-surface-container-low'
                    ">
                    <input
                      v-model="selectedSort"
                      type="radio"
                      :value="option.value"
                      class="sr-only" />

                    <span
                      class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg transition-colors"
                      :class="
                        selectedSort === option.value
                          ? 'bg-primary text-on-primary'
                          : 'bg-surface-container text-on-surface-variant group-hover:text-primary'
                      ">
                      <Icon :icon="option.icon" class="h-5 w-5" />
                    </span>

                    <span class="min-w-0 flex-1">
                      <span
                        class="block text-sm font-black"
                        :class="selectedSort === option.value ? 'text-primary' : 'text-on-surface'">
                        {{ option.label }}
                      </span>
                      <span class="mt-0.5 block text-xs leading-5 text-on-surface-variant">
                        {{ option.description }}
                      </span>
                    </span>

                    <span
                      class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-colors"
                      :class="
                        selectedSort === option.value
                          ? 'border-primary bg-primary text-on-primary'
                          : 'border-outline-variant text-transparent'
                      ">
                      <Icon icon="lucide:check" class="h-3.5 w-3.5" />
                    </span>
                  </label>
                </div>
              </section>
            </div>

            <div class="border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
              <button
                type="button"
                @click="handleApply"
                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
                Apply Filters
                <Icon icon="lucide:arrow-right" class="h-4 w-4" />
              </button>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
