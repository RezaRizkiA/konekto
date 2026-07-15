<script setup lang="ts">
import {
  CalendarDays,
  Check,
  ClipboardList,
  Edit2,
  Eye,
  EyeOff,
  Loader2,
  RefreshCw,
  Star,
  Trash2,
} from "lucide-vue-next";
import type { ConsultationPackage } from "@/types/expert";

const props = defineProps<{
  packageItem: ConsultationPackage;
  isToggling: boolean;
}>();

const emit = defineEmits<{
  (e: "edit", pkg: ConsultationPackage): void;
  (e: "delete", pkg: ConsultationPackage): void;
  (e: "toggle-active", pkg: ConsultationPackage): void;
}>();

const getBadgeColorClass = (color?: string | null): string => {
  switch (color) {
    case "blue":
      return "bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20";
    case "purple":
      return "bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20";
    case "orange":
      return "bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20";
    default:
      return "bg-surface-container-high text-on-surface-variant border-outline-variant";
  }
};
</script>

<template>
  <div
    :class="[
      'group relative flex flex-col justify-between rounded-2xl border bg-surface-container-lowest p-6 shadow-modern-sm transition-all hover:shadow-modern-md',
      packageItem.isPopular ?? packageItem.popular
        ? 'border-primary/40 ring-1 ring-primary/20'
        : 'border-outline-variant',
      !(packageItem.isActive ?? true) ? 'opacity-75 bg-surface-container-low/40' : '',
    ]">
    <div>
      <!-- Header badges + active toggle -->
      <div class="flex items-center justify-between gap-2 mb-4">
        <div class="flex flex-wrap items-center gap-1.5">
          <span
            v-if="packageItem.isPopular ?? packageItem.popular"
            class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400 border border-amber-500/30">
            <Star class="h-3 w-3 fill-current" />
            Populer
          </span>
          <span
            :class="[
              'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium uppercase',
              getBadgeColorClass(packageItem.tierColor ?? packageItem.difficultyColor),
            ]">
            {{ packageItem.tierLabel ?? packageItem.tier ?? packageItem.difficultyLabel ?? 'Basic' }}
          </span>
          <span
            class="inline-flex items-center rounded-full border border-outline-variant bg-surface-container-high px-2.5 py-0.5 text-xs font-medium text-on-surface-variant">
            {{ packageItem.subcategoryName || 'Umum' }}
          </span>
        </div>

        <!-- Toggle active button -->
        <button
          type="button"
          :title="packageItem.isActive ?? true ? 'Nonaktifkan paket' : 'Aktifkan paket'"
          class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-medium transition-colors focus:outline-none"
          :class="
            packageItem.isActive ?? true
              ? 'text-emerald-600 bg-emerald-500/10 hover:bg-emerald-500/20'
              : 'text-on-surface-variant bg-surface-container-high hover:bg-surface-container-highest'
          "
          :disabled="isToggling"
          @click="emit('toggle-active', packageItem)">
          <Loader2 v-if="isToggling" class="h-3.5 w-3.5 animate-spin" />
          <template v-else>
            <Eye v-if="packageItem.isActive ?? true" class="h-3.5 w-3.5" />
            <EyeOff v-else class="h-3.5 w-3.5" />
          </template>
          <span>{{ packageItem.isActive ?? true ? 'Aktif' : 'Nonaktif' }}</span>
        </button>
      </div>

      <!-- Title & Subtitle -->
      <h3 class="text-xl font-bold text-on-surface group-hover:text-primary transition-colors">
        {{ packageItem.name }}
      </h3>
      <p v-if="packageItem.subtitle" class="mt-1 text-xs font-medium text-on-surface-variant">
        {{ packageItem.subtitle }}
      </p>

      <!-- Price & Duration -->
      <div class="mt-4 flex items-baseline justify-between">
        <div class="flex items-baseline gap-1">
          <span class="text-2xl font-extrabold text-on-surface">
            {{ packageItem.formattedPrice }}
          </span>
          <span class="text-xs text-on-surface-variant font-medium">/ sesi</span>
        </div>
        <span class="text-xs font-semibold text-primary bg-primary/10 px-2.5 py-1 rounded-lg border border-primary/20">
          {{ packageItem.durationMinutes ?? 60 }} Menit
        </span>
      </div>

      <!-- Description -->
      <p v-if="packageItem.description" class="mt-3 text-xs leading-5 text-on-surface-variant line-clamp-3">
        {{ packageItem.description }}
      </p>

      <!-- Features -->
      <div v-if="packageItem.features && packageItem.features.length > 0" class="mt-5 border-t border-outline-variant/60 pt-4 space-y-2.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Fitur Layanan:</p>
        <ul class="space-y-2">
          <li
            v-for="(feat, idx) in packageItem.features"
            :key="idx"
            class="flex items-start gap-2 text-xs text-on-surface">
            <Check class="h-4 w-4 text-primary shrink-0 mt-0.5" />
            <span>{{ feat }}</span>
          </li>
        </ul>
      </div>

      <!-- Scope of Work -->
      <div
        v-if="(packageItem.revisionsCount ?? 0) > 0 || (packageItem.deliverables && packageItem.deliverables.length > 0) || (packageItem.followUpDays ?? 0) > 0 || (packageItem.preConsultationQuestions && packageItem.preConsultationQuestions.length > 0)"
        class="mt-4 border-t border-outline-variant/60 pt-4 space-y-2.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Cakupan Kerja:</p>
        <div class="flex flex-wrap gap-2">
          <span
            v-if="(packageItem.revisionsCount ?? 0) > 0"
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-500/10 px-2.5 py-1 text-xs font-medium text-blue-700 dark:text-blue-400 border border-blue-500/20">
            <RefreshCw class="h-3 w-3" />
            {{ packageItem.revisionsCount }}x Revisi
          </span>
          <span
            v-if="(packageItem.followUpDays ?? 0) > 0"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-400 border border-emerald-500/20">
            <CalendarDays class="h-3 w-3" />
            {{ packageItem.followUpDays }} Hari Follow-up
          </span>
          <span
            v-if="packageItem.preConsultationQuestions && packageItem.preConsultationQuestions.length > 0"
            class="inline-flex items-center gap-1.5 rounded-lg bg-purple-500/10 px-2.5 py-1 text-xs font-medium text-purple-700 dark:text-purple-400 border border-purple-500/20">
            <ClipboardList class="h-3 w-3" />
            {{ packageItem.preConsultationQuestions.length }} Pertanyaan Pra-Konsultasi
          </span>
        </div>
        <ul v-if="packageItem.deliverables && packageItem.deliverables.length > 0" class="space-y-1.5">
          <li
            v-for="(item, idx) in packageItem.deliverables"
            :key="idx"
            class="flex items-start gap-2 text-xs text-on-surface">
            <ClipboardList class="h-3.5 w-3.5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <span>{{ item }}</span>
          </li>
        </ul>
      </div>
    </div>

    <!-- Card actions footer -->
    <div class="mt-6 flex items-center justify-end gap-2 border-t border-outline-variant/60 pt-4">
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-medium text-on-surface transition-colors hover:bg-surface-container hover:text-primary"
        @click="emit('edit', packageItem)">
        <Edit2 class="h-3.5 w-3.5" />
        <span>Edit</span>
      </button>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-medium text-error transition-colors hover:bg-error/10"
        @click="emit('delete', packageItem)">
        <Trash2 class="h-3.5 w-3.5" />
        <span>Hapus</span>
      </button>
    </div>
  </div>
</template>
