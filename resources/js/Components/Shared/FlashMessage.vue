<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from "vue";
import { CheckCircle2, CircleAlert, Info, TriangleAlert, X } from "lucide-vue-next";

type FlashTone = "error" | "warning" | "success" | "info";

const props = withDefaults(defineProps<{
  message: string | null;
  tone?: FlashTone;
  autoDismissMs?: number | null;
}>(), {
  tone: "info",
  autoDismissMs: null,
});

const emit = defineEmits<{
  dismiss: [];
}>();

const isDismissed = ref<boolean>(false);
let dismissTimer: number | null = null;

const clearDismissTimer = (): void => {
  if (dismissTimer === null || typeof window === "undefined") {
    return;
  }

  window.clearTimeout(dismissTimer);
  dismissTimer = null;
};

const scheduleDismiss = (): void => {
  clearDismissTimer();

  if (
    typeof window === "undefined" ||
    !props.message ||
    props.autoDismissMs === null ||
    props.autoDismissMs <= 0
) {
    return;
  }

  dismissTimer = window.setTimeout(() => {
    isDismissed.value = true;
    emit("dismiss");
  }, props.autoDismissMs);
};

const dismiss = (): void => {
  clearDismissTimer();
  isDismissed.value = true;
  emit("dismiss");
};

const icon = computed(() => {
  if (props.tone === "error") {
    return CircleAlert;
  }

  if (props.tone === "warning") {
    return TriangleAlert;
  }

  if (props.tone === "success") {
    return CheckCircle2;
  }

  return Info;
});

const ariaRole = computed<string>(() => (props.tone === "error" ? "alert" : "status"));
const ariaLive = computed<"assertive" | "polite">(() => (
  props.tone === "error" ? "assertive" : "polite"
));

watch(
  () => [props.message, props.tone],
  () => {
    isDismissed.value = false;
    scheduleDismiss();
  },
  { immediate: true },
);

onUnmounted(clearDismissTimer);
</script>

<template>
  <Transition
    enter-active-class="transition duration-200 ease-out"
    enter-from-class="-translate-y-2 opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transition duration-150 ease-in"
    leave-from-class="translate-y-0 opacity-100"
    leave-to-class="-translate-y-2 opacity-0">
    <div
      v-if="props.message && !isDismissed"
      class="fixed left-1/2 top-20 z-60 flex w-[calc(100%-2rem)] max-w-md -translate-x-1/2 items-start gap-3 rounded-lg border px-4 py-3 text-sm font-medium leading-6 shadow-modern-lg"
      :class="[
        props.tone === 'error'
          ? 'border-error/20 bg-error-container text-on-error-container'
          : props.tone === 'warning'
            ? 'border-warning/25 bg-warning/15 text-warning'
            : props.tone === 'success'
              ? 'border-success/20 bg-success/15 text-success'
              : 'border-tertiary/20 bg-tertiary-container text-on-tertiary-container',
      ]"
      :role="ariaRole"
      :aria-live="ariaLive">
      <component
        :is="icon"
        class="mt-0.5 h-5 w-5 shrink-0" />
      <span class="min-w-0 flex-1">{{ props.message }}</span>
    </div>
  </Transition>
</template>
