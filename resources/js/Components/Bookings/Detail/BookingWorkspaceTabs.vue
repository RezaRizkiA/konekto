<script setup lang="ts">
export interface BookingWorkspaceTab {
  key: string;
  label: string;
}

const props = defineProps<{
  tabs: BookingWorkspaceTab[];
  activeTab: string;
}>();

const emit = defineEmits<{
  "update:activeTab": [value: string];
}>();
</script>

<template>
  <nav
    class="no-scrollbar -mx-4 mt-6 overflow-x-auto px-4 md:mx-0 md:px-0"
    aria-label="Booking detail sections">
    <div class="flex min-w-max border-b border-outline-variant">
      <button
        v-for="tab in props.tabs"
        :key="tab.key"
        type="button"
        :class="[
          'min-h-12 px-5 text-sm font-medium transition-colors',
          props.activeTab === tab.key
            ? 'border-b-2 border-on-surface text-on-surface'
            : 'border-b-2 border-transparent text-on-surface-variant hover:text-primary',
        ]"
        @click="emit('update:activeTab', tab.key)">
        {{ tab.label }}
      </button>
    </div>
  </nav>
</template>

<style scoped>
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.no-scrollbar::-webkit-scrollbar {
  display: none;
}
</style>