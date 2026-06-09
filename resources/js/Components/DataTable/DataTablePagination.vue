<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ChevronLeft, ChevronRight } from "lucide-vue-next";

const props = withDefaults(defineProps<{
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  previousPageUrl: string | null;
  nextPageUrl: string | null;
  itemLabel?: string;
}>(), {
  itemLabel: "data",
});

const firstItem = computed<number>(() => {
  if (props.total === 0) {
    return 0;
  }

  return ((props.currentPage - 1) * props.perPage) + 1;
});

const lastItem = computed<number>(() => Math.min(
  props.currentPage * props.perPage,
  props.total,
));

const rangeLabel = computed<string>(() => (
  props.total === 0
    ? `Tidak ada ${props.itemLabel}`
    : `Menampilkan ${firstItem.value}-${lastItem.value} dari ${props.total} ${props.itemLabel}`
));

const pageLabel = computed<string>(() => (
  `Halaman ${props.currentPage} dari ${props.lastPage}`
));

const buttonClass = "inline-flex h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-sm font-semibold transition-colors";
const activeButtonClass = "border-outline-variant bg-surface-container-lowest text-primary hover:border-primary hover:bg-surface-container";
const disabledButtonClass = "cursor-not-allowed border-outline-variant bg-surface-container text-on-surface-variant opacity-60";
</script>

<template>
  <nav
    class="flex flex-col gap-3 px-4 py-3 md:flex-row md:items-center md:justify-between"
    aria-label="Pagination tabel">
    <div class="min-w-0">
      <p class="text-sm font-medium text-on-surface">
        {{ rangeLabel }}
      </p>
      <p class="mt-1 text-xs font-medium text-on-surface-variant">
        {{ pageLabel }}
      </p>
    </div>

    <div class="flex items-center gap-2">
      <Link
        v-if="props.previousPageUrl"
        :href="props.previousPageUrl"
        preserve-scroll
        :class="[buttonClass, activeButtonClass]"
        aria-label="Halaman sebelumnya">
        <ChevronLeft class="h-4 w-4" />
        <span class="ml-2 hidden sm:inline">Sebelumnya</span>
      </Link>
      <button
        v-else
        type="button"
        :class="[buttonClass, disabledButtonClass]"
        disabled
        aria-label="Tidak ada halaman sebelumnya">
        <ChevronLeft class="h-4 w-4" />
        <span class="ml-2 hidden sm:inline">Sebelumnya</span>
      </button>

      <Link
        v-if="props.nextPageUrl"
        :href="props.nextPageUrl"
        preserve-scroll
        :class="[buttonClass, activeButtonClass]"
        aria-label="Halaman berikutnya">
        <span class="mr-2 hidden sm:inline">Berikutnya</span>
        <ChevronRight class="h-4 w-4" />
      </Link>
      <button
        v-else
        type="button"
        :class="[buttonClass, disabledButtonClass]"
        disabled
        aria-label="Tidak ada halaman berikutnya">
        <span class="mr-2 hidden sm:inline">Berikutnya</span>
        <ChevronRight class="h-4 w-4" />
      </button>
    </div>
  </nav>
</template>
