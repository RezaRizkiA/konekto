<script setup lang="ts">
interface Props {
  show: boolean;
}

defineProps<Props>();
</script>

<template>
  <Transition
    enter-active-class="transition duration-150 ease-out"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition duration-150 ease-in"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0">
    <div
      v-if="show"
      class="fixed inset-0 z-50 flex items-center justify-center bg-surface/45 px-4 backdrop-blur-[2px]">
      <div class="flex items-center gap-3 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-3 shadow-modern-sm">
        <span class="grid h-9 w-9 place-items-center rounded-full bg-primary/10 text-primary">
          <span class="h-5 w-5 animate-spin rounded-full border-2 border-primary/20 border-t-primary" />
        </span>

        <div>
          <p class="text-sm font-black text-primary">Memuat halaman...</p>
          <p class="text-xs font-medium text-on-surface-variant">Mohon tunggu sebentar.</p>
        </div>
      </div>
    </div>
  </Transition>
</template>
