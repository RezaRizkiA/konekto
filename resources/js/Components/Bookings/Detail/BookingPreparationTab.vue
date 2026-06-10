<script setup lang="ts">
import { CheckCircle2, ClipboardList, FileUp, Link2, UploadCloud } from "lucide-vue-next";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  noteText: string;
}>();
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 border-b border-outline-variant pb-5 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="text-2xl font-semibold text-on-surface">Persiapan Sesi</h2>
        <p class="mt-1 text-sm text-on-surface-variant">
          Lengkapi informasi penting sebelum konsultasi dimulai.
        </p>
      </div>
      <span class="w-fit rounded-lg bg-tertiary-container px-4 py-2 text-sm font-semibold text-on-tertiary-container">
        {{ props.booking.preparationProgress.completed }}/{{ props.booking.preparationProgress.total }} selesai
      </span>
    </div>

    <div class="mt-6 space-y-5">
      <article class="rounded-lg border border-outline-variant p-5">
        <div class="flex items-start gap-4">
          <ClipboardList class="mt-1 h-5 w-5 shrink-0 text-primary" />
          <div class="min-w-0">
            <h3 class="text-lg font-semibold text-on-surface">Brief kebutuhan konsultasi</h3>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant">{{ props.noteText }}</p>
            <button
              type="button"
              disabled
              class="mt-4 text-sm font-medium text-on-surface-variant">
              Edit brief segera hadir
            </button>
          </div>
        </div>
      </article>

      <article class="rounded-lg border border-outline-variant p-5">
        <div class="flex items-start gap-4">
          <FileUp class="mt-1 h-5 w-5 shrink-0 text-primary" />
          <div class="min-w-0 flex-1">
            <h3 class="text-lg font-semibold text-on-surface">Upload dokumen pendukung</h3>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              PDF, PPT, atau Excel. Fitur upload akan tersedia pada versi berikutnya.
            </p>
            <div class="mt-4 flex min-h-36 cursor-not-allowed flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-low text-center">
              <UploadCloud class="h-9 w-9 text-on-surface-variant" />
              <p class="mt-3 text-sm font-medium text-on-surface-variant">Drop files here or click to upload</p>
              <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-error">Segera hadir</p>
            </div>
          </div>
        </div>
      </article>

      <article class="grid gap-4 rounded-lg bg-surface-container-low p-5 sm:grid-cols-[1fr_auto] sm:items-center">
        <div class="flex items-start gap-4">
          <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
          <div>
            <h3 class="font-semibold text-on-surface">Cek jadwal</h3>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Jadwal konsultasi tersimpan di detail booking Anda.
            </p>
          </div>
        </div>
        <button
          type="button"
          disabled
          class="rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-medium text-on-surface-variant">
          Add to Calendar
        </button>
      </article>

      <article class="rounded-lg bg-surface-container-low p-5">
        <div class="flex items-start gap-4">
          <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
          <div class="min-w-0 flex-1">
            <h3 class="font-semibold text-on-surface">Cek link meeting</h3>
            <div class="mt-3 flex min-w-0 items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3">
              <Link2 class="h-5 w-5 shrink-0 text-primary" />
              <p class="truncate text-sm font-medium text-on-surface">
                {{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}
              </p>
            </div>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>
