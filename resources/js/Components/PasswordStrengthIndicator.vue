<script setup lang="ts">
import { computed } from "vue";

type StrengthLevel = "empty" | "weak" | "fair" | "strong";

const props = defineProps<{
  password: string;
}>();

const strengthScore = computed<number>(() => {
  const password = props.password;
  let score = 0;

  if (password.length >= 8) score++;
  if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
  if (/[0-9]/.test(password)) score++;
  if (/[^a-zA-Z0-9]/.test(password)) score++;

  return score;
});

const strengthLevel = computed<StrengthLevel>(() => {
  if (props.password.length === 0) return "empty";
  if (strengthScore.value <= 1) return "weak";
  if (strengthScore.value <= 3) return "fair";
  return "strong";
});

const strengthLabel = computed<string>(() => {
  const labels: Record<StrengthLevel, string> = {
    empty: "Not entered",
    weak: "Weak",
    fair: "Fair",
    strong: "Strong",
  };

  return labels[strengthLevel.value];
});

const labelClass = computed<string>(() => {
  const classes: Record<StrengthLevel, string> = {
    empty: "text-on-surface-variant",
    weak: "text-error",
    fair: "text-warning",
    strong: "text-success",
  };

  return classes[strengthLevel.value];
});

const segmentClass = (segment: number): string => {
  if (strengthScore.value < segment) {
    return "bg-surface-container-highest";
  }

  const activeClasses: Record<Exclude<StrengthLevel, "empty">, string> = {
    weak: "bg-error",
    fair: "bg-warning",
    strong: "bg-success",
  };

  return strengthLevel.value === "empty"
    ? "bg-surface-container-highest"
    : activeClasses[strengthLevel.value];
};
</script>

<template>
  <div
    class="min-h-12"
    aria-live="polite"
    aria-label="Password strength">
    <div class="flex items-center justify-between gap-3">
      <span class="text-xs font-medium text-on-surface-variant">
        Password strength
      </span>
      <span class="text-xs font-semibold" :class="labelClass">
        {{ strengthLabel }}
      </span>
    </div>

    <div class="mt-2 grid grid-cols-4 gap-1.5" aria-hidden="true">
      <span
        v-for="segment in 4"
        :key="segment"
        class="h-1.5 rounded-full transition-colors duration-200"
        :class="segmentClass(segment)"></span>
    </div>

    <p class="mt-2 text-xs leading-5 text-on-surface-variant">
      Use 8+ characters with uppercase, lowercase, number, and symbol.
    </p>
  </div>
</template>
