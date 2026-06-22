<script setup lang="ts">
type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

interface Props {
  label: string;
  tone?: StatusTone;
}

withDefaults(defineProps<Props>(), {
  tone: "neutral",
});

const toneClasses: Record<StatusTone, string> = {
  success: "border-success/20 bg-success/15 text-success",
  warning: "border-warning/25 bg-warning/15 text-warning",
  danger: "border-error/20 bg-error-container text-on-error-container",
  info: "border-tertiary/20 bg-tertiary-container text-on-tertiary-container",
  neutral: "border-outline-variant bg-surface-container text-on-surface-variant",
};
</script>

<template>
  <span
    :class="[
      'inline-flex min-h-7 max-w-full items-center overflow-hidden truncate whitespace-nowrap rounded-full border px-3 py-1.5 text-xs font-medium leading-4',
      toneClasses[tone],
    ]">
    {{ label }}
  </span>
</template>
