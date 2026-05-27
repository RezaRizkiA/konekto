<script setup lang="ts">
import { AlertCircle } from 'lucide-vue-next';

defineProps<{
  message?: string;
}>();
</script>

<template>
  <p v-if="message" class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
    <AlertCircle class="h-3 w-3" />
    {{ message }}
  </p>
</template>