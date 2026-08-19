<script setup lang="ts">
import { AlertCircle } from 'lucide-vue-next';

defineProps<{
  message?: string;
}>();
</script>

<template>
  <!-- Selalu render slot agar layout tidak bergeser saat error muncul/hilang -->
  <p
    class="mt-1 flex min-h-4 items-center gap-1 text-xs font-bold text-red-500"
    role="alert"
    aria-live="polite">
    <template v-if="message">
      <AlertCircle class="h-3 w-3 shrink-0" />
      {{ message }}
    </template>
  </p>
</template>