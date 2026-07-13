<script setup lang="ts">
import { ref } from "vue";

defineProps<{
  id: string;
  label: string;
  modelValue: string | number;
  type?: string;
  placeholder?: string;
  autocomplete?: string;
  error?: string | null;
  describedBy?: string;
  required?: boolean;
}>();

const emit = defineEmits<{
  (e: "update:modelValue", value: string | number): void;
  (e: "blur"): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);

const focus = () => {
  inputRef.value?.focus();
};

defineExpose({
  focus,
  inputRef,
});
</script>

<template>
  <div class="space-y-2">
    <div class="flex items-center justify-between gap-3">
      <label :for="id" class="text-sm font-semibold text-on-surface-variant">
        {{ label }}
      </label>
      <slot name="label-action" />
    </div>
    <div class="relative">
      <input
        ref="inputRef"
        :id="id"
        :type="type ?? 'text'"
        :value="modelValue"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :required="required"
        :aria-invalid="Boolean(error)"
        :aria-describedby="describedBy"
        @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        @blur="emit('blur')"
        :class="[
          'h-14 w-full rounded-lg border bg-surface-container-lowest px-4 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:outline-none focus:ring-2',
          $slots.suffix ? 'pr-24' : 'pr-12',
          error
            ? 'border-error focus:border-error focus:ring-error/10'
            : 'border-outline-variant focus:border-tertiary focus:ring-tertiary/15',
        ]" />
      <div
        class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant">
        <slot name="icon" />
      </div>
      <div
        v-if="$slots.suffix"
        class="absolute right-3 top-1/2 -translate-y-1/2">
        <slot name="suffix" />
      </div>
    </div>
    <p
      v-if="error"
      :id="`${id}-error`"
      role="alert"
      class="flex items-center gap-1.5 text-xs font-medium text-error">
      <slot name="error-icon">
        <span aria-hidden="true">!</span>
      </slot>
      <span>{{ error }}</span>
    </p>
    <div v-if="$slots.description">
      <slot name="description" />
    </div>
  </div>
</template>
