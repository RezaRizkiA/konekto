<script setup lang="ts">
import { CalendarDays, LayoutGrid, Table2 } from "lucide-vue-next";
import type { Component } from "vue";
import type { BookingViewMode } from "@/types";

const props = defineProps<{
  activeView: BookingViewMode;
}>();

const emit = defineEmits<{
  "update-view": [view: BookingViewMode];
}>();

const viewOptions: Array<{
  value: BookingViewMode;
  label: string;
  icon: Component;
}> = [
  { value: "card", label: "Card", icon: LayoutGrid },
  { value: "table", label: "Table", icon: Table2 },
  { value: "calendar", label: "Calendar", icon: CalendarDays },
];
</script>

<template>
  <div class="inline-grid grid-cols-3 overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest text-xs font-medium shadow-modern-sm sm:text-sm">
    <button
      v-for="option in viewOptions"
      :key="option.value"
      type="button"
      :class="[
        'inline-flex min-h-10 items-center justify-center gap-2 border-l border-outline-variant px-3 transition-colors first:border-l-0 sm:px-4',
        props.activeView === option.value
          ? 'bg-primary text-on-primary'
          : 'text-on-surface-variant hover:bg-surface-container-low hover:text-primary',
      ]"
      @click="emit('update-view', option.value)">
      <component
        :is="option.icon"
        class="h-4 w-4" />
      <span class="hidden sm:inline">{{ option.label }}</span>
    </button>
  </div>
</template>
