<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { SlidersHorizontal, X } from "lucide-vue-next";
import type { BookingStatusTab } from "@/types";

export interface BookingSortOption {
  value: string;
  label: string;
}

const props = defineProps<{
  show: boolean;
  statusTabs: BookingStatusTab[];
  sortOptions: BookingSortOption[];
  activeStatus: string;
  activeSort: string;
  mode: "filters" | "sort";
  resourceLabel?: string;
}>();

const emit = defineEmits<{
  close: [];
  apply: [filters: { status: string; sort: string }];
}>();

const titleId = "booking-filter-modal-title";
const draftStatus = ref<string>(props.activeStatus);
const draftSort = ref<string>(props.activeSort);

const activeFilterCount = computed<number>(() => (
  draftStatus.value === "all" ? 0 : 1
));

const resetCount = computed<number>(() => {
  if (props.mode === "sort") {
    return draftSort.value === "schedule_asc" ? 0 : 1;
  }

  return activeFilterCount.value;
});

const modalTitle = computed<string>(() => (
  props.mode === "sort" ? `Urutkan ${props.resourceLabel ?? "Booking"}` : `Filter ${props.resourceLabel ?? "Booking"}`
));

const modalDescription = computed<string>(() => (
  props.mode === "sort"
    ? `Pilih urutan daftar ${(props.resourceLabel ?? "booking").toLowerCase()} Anda.`
    : `Pilih status ${(props.resourceLabel ?? "booking").toLowerCase()} yang ingin ditampilkan.`
));

const syncDraftFromProps = (): void => {
  draftStatus.value = props.activeStatus;
  draftSort.value = props.activeSort;
};

const closeModal = (): void => {
  emit("close");
};

const clearDraft = (): void => {
  if (props.mode === "sort") {
    draftSort.value = "schedule_asc";
    return;
  }

  draftStatus.value = "all";
};

const applyDraft = (): void => {
  emit("apply", {
    status: draftStatus.value,
    sort: draftSort.value,
  });
};

const handleKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && props.show) {
    closeModal();
  }
};

watch(
  () => props.show,
  (isOpen) => {
    if (typeof document === "undefined") {
      return;
    }

    document.body.style.overflow = isOpen ? "hidden" : "";

    if (isOpen) {
      syncDraftFromProps();
    }
  },
  { immediate: true },
);

if (typeof window !== "undefined") {
  window.addEventListener("keydown", handleKeydown);
}

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("keydown", handleKeydown);
  }

  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="props.show"
        class="fixed inset-0 z-100 bg-black/40 backdrop-blur-sm"
        role="presentation"
        @click.self="closeModal">
        <Transition
          appear
          enter-active-class="transition duration-250 ease-out"
          enter-from-class="translate-y-6 opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="translate-y-0 opacity-100"
          leave-to-class="translate-y-6 opacity-0">
          <section
            class="ml-auto flex h-dvh w-full max-w-lg flex-col overflow-hidden bg-surface-container-lowest text-on-surface shadow-modern-lg md:h-full md:border-l md:border-outline-variant"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="titleId">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-5 py-4">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                  <SlidersHorizontal class="h-5 w-5" />
                </div>

                <div class="min-w-0">
                  <h2
                    :id="titleId"
                    class="text-lg font-semibold tracking-normal text-on-surface">
                    {{ modalTitle }}
                  </h2>
                  <p class="mt-1 text-sm leading-5 text-on-surface-variant">
                    {{ modalDescription }}
                  </p>
                </div>
              </div>

              <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                aria-label="Tutup filter booking"
                @click="closeModal">
                <X class="h-5 w-5" />
              </button>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5">
              <section
                v-if="props.mode === 'filters'"
                class="space-y-4">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-primary">
                  Status {{ props.resourceLabel ?? "Booking" }}
                </h3>

                <div class="grid gap-2">
                  <label
                    v-for="tab in props.statusTabs"
                    :key="tab.value"
                    class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 text-sm font-medium transition-colors"
                    :class="
                      draftStatus === tab.value
                        ? 'border-primary bg-primary text-on-primary'
                        : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low'
                    ">
                    <input
                      v-model="draftStatus"
                      type="radio"
                      name="booking-status"
                      :value="tab.value"
                      class="sr-only" />
                    <span>{{ tab.label }}</span>
                  </label>
                </div>
              </section>

              <section
                v-if="props.mode === 'sort'"
                class="space-y-4">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-primary">
                  Urutkan
                </h3>

                <div class="grid gap-2">
                  <label
                    v-for="option in props.sortOptions"
                    :key="option.value"
                    class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 text-sm font-medium transition-colors"
                    :class="
                      draftSort === option.value
                        ? 'border-primary bg-primary text-on-primary'
                        : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low'
                    ">
                    <input
                      v-model="draftSort"
                      type="radio"
                      name="booking-sort"
                      :value="option.value"
                      class="sr-only" />
                    <span>{{ option.label }}</span>
                  </label>
                </div>
              </section>
            </div>

            <footer class="flex shrink-0 gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4">
              <button
                type="button"
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
                @click="clearDraft">
                Reset
                <span
                  v-if="resetCount > 0"
                  class="ml-2 rounded-full bg-surface-container px-2 py-0.5 text-xs text-on-surface-variant">
                  {{ resetCount }}
                </span>
              </button>

              <button
                type="button"
                class="inline-flex min-w-0 flex-1 items-center justify-center rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
                @click="applyDraft">
                Terapkan
              </button>
            </footer>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
