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

type PageItem = number | "ellipsis";

const pageItems = computed<PageItem[]>(() => {
  if (props.lastPage <= 7) {
    return Array.from({ length: props.lastPage }, (_, index) => index + 1);
  }

  const pages = new Set<number>([
    1,
    props.lastPage,
    props.currentPage,
    props.currentPage - 1,
    props.currentPage + 1,
  ]);

  if (props.currentPage <= 3) {
    pages.add(2);
    pages.add(3);
    pages.add(4);
  }

  if (props.currentPage >= props.lastPage - 2) {
    pages.add(props.lastPage - 1);
    pages.add(props.lastPage - 2);
    pages.add(props.lastPage - 3);
  }

  const sortedPages = Array.from(pages)
    .filter((page) => page >= 1 && page <= props.lastPage)
    .sort((a, b) => a - b);
  const items: PageItem[] = [];

  sortedPages.forEach((page, index) => {
    const previousPage = sortedPages[index - 1];

    if (previousPage && page - previousPage > 1) {
      items.push("ellipsis");
    }

    items.push(page);
  });

  return items;
});

const pageUrl = (page: number): string | null => {
  if (page === props.currentPage) {
    return null;
  }

  if (page === props.currentPage - 1 && props.previousPageUrl) {
    return props.previousPageUrl;
  }

  if (page === props.currentPage + 1 && props.nextPageUrl) {
    return props.nextPageUrl;
  }

  const baseUrl = props.nextPageUrl ?? props.previousPageUrl;

  if (!baseUrl) {
    return null;
  }

  const url = new URL(baseUrl, "https://konekto.local");

  if (page === 1) {
    url.searchParams.delete("page");
  } else {
    url.searchParams.set("page", String(page));
  }

  return `${url.pathname}${url.search}${url.hash}`;
};

const buttonClass = "inline-flex h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-sm font-medium transition-colors";
const iconButtonClass = "inline-flex h-10 w-10 items-center justify-center rounded-lg border text-sm font-medium transition-colors";
const activeButtonClass = "border-outline-variant bg-surface-container-lowest text-on-surface hover:border-primary hover:bg-surface-container-low hover:text-primary";
const currentButtonClass = "border-primary bg-primary text-on-primary shadow-modern-sm";
const disabledButtonClass = "cursor-not-allowed border-outline-variant bg-surface-container text-on-surface-variant opacity-55";
</script>

<template>
  <nav
    class="flex flex-col gap-3 px-4 py-3 md:flex-row md:items-center md:justify-between"
    aria-label="Pagination tabel">
    <div class="min-w-0">
      <p class="text-sm font-medium text-on-surface-variant">
        {{ rangeLabel }}
      </p>
      <p class="mt-1 text-xs text-on-surface-variant">
        {{ pageLabel }}
      </p>
    </div>

    <div class="flex items-center justify-between gap-2 md:justify-end">
      <Link
        v-if="props.previousPageUrl"
        :href="props.previousPageUrl"
        preserve-scroll
        :class="[iconButtonClass, activeButtonClass]"
        aria-label="Halaman sebelumnya">
        <ChevronLeft class="h-4 w-4" />
      </Link>
      <button
        v-else
        type="button"
        :class="[iconButtonClass, disabledButtonClass]"
        disabled
        aria-label="Tidak ada halaman sebelumnya">
        <ChevronLeft class="h-4 w-4" />
      </button>

      <div class="hidden items-center gap-1 sm:flex">
        <template
          v-for="(item, index) in pageItems"
          :key="`${item}-${index}`">
          <span
            v-if="item === 'ellipsis'"
            class="flex h-10 min-w-8 items-center justify-center px-1 text-sm text-on-surface-variant">
            ...
          </span>

          <span
            v-else-if="item === props.currentPage"
            :class="[buttonClass, currentButtonClass]"
            :aria-current="'page'">
            {{ item }}
          </span>

          <Link
            v-else-if="pageUrl(item)"
            :href="pageUrl(item) ?? '#'"
            preserve-scroll
            :class="[buttonClass, activeButtonClass]"
            :aria-label="`Halaman ${item}`">
            {{ item }}
          </Link>
        </template>
      </div>

      <div class="min-w-24 text-center text-sm font-medium text-on-surface sm:hidden">
        {{ props.currentPage }}/{{ props.lastPage }}
      </div>

      <Link
        v-if="props.nextPageUrl"
        :href="props.nextPageUrl"
        preserve-scroll
        :class="[iconButtonClass, activeButtonClass]"
        aria-label="Halaman berikutnya">
        <ChevronRight class="h-4 w-4" />
      </Link>
      <button
        v-else
        type="button"
        :class="[iconButtonClass, disabledButtonClass]"
        disabled
        aria-label="Tidak ada halaman berikutnya">
        <ChevronRight class="h-4 w-4" />
      </button>
    </div>
  </nav>
</template>
