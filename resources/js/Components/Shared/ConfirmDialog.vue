<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from "vue";
import { Icon } from "@iconify/vue";

type DialogVariant = "danger" | "primary";

const props = withDefaults(defineProps<{
  open: boolean;
  title: string;
  message: string;
  confirmLabel?: string;
  cancelLabel?: string;
  loading?: boolean;
  variant?: DialogVariant;
}>(), {
  confirmLabel: "Konfirmasi",
  cancelLabel: "Batal",
  loading: false,
  variant: "primary",
});

const emit = defineEmits<{
  close: [];
  confirm: [];
}>();

const iconName = computed<string>(() => (
  props.variant === "danger"
    ? "solar:danger-triangle-bold-duotone"
    : "solar:info-circle-bold-duotone"
));

const iconClass = computed<string>(() => (
  props.variant === "danger"
    ? "border-error/20 bg-error-container text-error"
    : "border-primary/15 bg-primary/10 text-primary"
));

const confirmButtonClass = computed<string>(() => (
  props.variant === "danger"
    ? "bg-error text-on-error hover:bg-error/90"
    : "bg-tertiary text-on-tertiary hover:bg-tertiary/90"
));

const titleId = computed<string>(() => (
  `confirm-dialog-${props.title.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "") || "title"}`
));

const closeDialog = (): void => {
  if (props.loading) {
    return;
  }

  emit("close");
};

const handleKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && props.open) {
    closeDialog();
  }
};

watch(() => props.open, (isOpen) => {
  if (typeof document === "undefined") {
    return;
  }

  document.body.style.overflow = isOpen ? "hidden" : "";
}, { immediate: true });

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
        v-if="open"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm sm:items-center sm:py-6"
        role="presentation"
        @click.self="closeDialog">
        <Transition
          appear
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="translate-y-3 scale-95 opacity-0"
          enter-to-class="translate-y-0 scale-100 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="translate-y-0 scale-100 opacity-100"
          leave-to-class="translate-y-3 scale-95 opacity-0">
          <section
            class="w-full max-w-md overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="titleId">
            <div class="p-5 sm:p-6">
              <div class="flex items-start gap-4">
                <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border sm:h-11 sm:w-11', iconClass]">
                  <Icon :icon="iconName" class="h-5 w-5 sm:h-5.5 sm:w-5.5" />
                </div>

                <div class="min-w-0 flex-1">
                  <h2 :id="titleId" class="text-base font-bold leading-6 text-on-surface sm:text-lg">
                    {{ title }}
                  </h2>
                  <p class="mt-1.5 text-sm leading-6 text-on-surface-variant">
                    {{ message }}
                  </p>
                </div>
              </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
              <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="loading"
                @click="closeDialog">
                {{ cancelLabel }}
              </button>

              <button
                type="button"
                :class="['inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold shadow-modern-sm transition-colors disabled:cursor-not-allowed disabled:opacity-60', confirmButtonClass]"
                :disabled="loading"
                @click="emit('confirm')">
                <Icon
                  v-if="loading"
                  icon="solar:refresh-circle-bold-duotone"
                  class="h-4 w-4 animate-spin" />
                <span>{{ loading ? "Memproses..." : confirmLabel }}</span>
              </button>
            </div>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
