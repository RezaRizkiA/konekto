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
  success: "bg-success/15 text-success",
  warning: "bg-warning/15 text-warning",
  danger: "bg-error-container text-on-error-container",
  info: "bg-tertiary-container text-on-tertiary-container",
  neutral: "bg-surface-container text-on-surface-variant",
};
</script>

<template>
  <span
    :class="[
      'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-none',
      toneClasses[tone],
    ]">
    {{ label }}
  </span>
</template>
