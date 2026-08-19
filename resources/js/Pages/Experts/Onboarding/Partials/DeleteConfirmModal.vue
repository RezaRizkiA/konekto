<script setup lang="ts">
import { AlertTriangle, Loader2 } from "lucide-vue-next";
import type { ConsultationPackage } from "@/types/expert";

defineProps<{
  isOpen: boolean;
  packageItem: ConsultationPackage | null;
  isDeleting: boolean;
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "confirm"): void;
}>();
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-100 flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div
          class="absolute inset-0 bg-on-surface/40 dark:bg-black/60 backdrop-blur-sm transition-opacity"
          @click="emit('close')"></div>

        <!-- Container -->
        <div
          class="relative w-full max-w-md transform overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 text-center text-on-surface shadow-modern-lg transition-all space-y-5">
          <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-error/10 text-error">
            <AlertTriangle class="h-7 w-7" />
          </div>
          <div>
            <h3 class="text-xl font-bold tracking-tight text-on-surface">Hapus Paket Layanan?</h3>
            <p class="mt-2 text-sm leading-relaxed text-on-surface-variant">
              Apakah Anda yakin ingin menghapus paket <span class="font-bold text-on-surface">"{{ packageItem?.name }}"</span>? Tindakan ini
              tidak dapat dibatalkan.
            </p>
          </div>
          <div class="flex items-center justify-center gap-3 pt-2">
            <button
              type="button"
              class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
              @click="emit('close')">
              Batal
            </button>
            <button
              type="button"
              :disabled="isDeleting"
              class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-error px-4 text-sm font-semibold text-on-error shadow-modern-sm transition-all hover:bg-error/90 disabled:opacity-50"
              @click="emit('confirm')">
              <Loader2 v-if="isDeleting" class="h-4 w-4 animate-spin" />
              <span>Hapus Paket</span>
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
