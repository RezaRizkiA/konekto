<script setup lang="ts">
import { ref, watch } from "vue";
import { Icon } from "@iconify/vue";

const props = defineProps<{
  initialSearch?: string;
}>();

const emit = defineEmits<{
  "update:search": [value: string];
}>();

const searchQuery = ref<string>(props.initialSearch ?? "");

watch(
  () => props.initialSearch,
  (search) => {
    searchQuery.value = search ?? "";
  },
);

const handleSearch = (): void => {
  emit("update:search", searchQuery.value.trim());
};
</script>

<template>
  <section class="border-b border-outline-variant bg-surface-container-low">
    <div class="app-container py-12 md:py-16">
      <div class="mx-auto flex max-w-3xl flex-col items-center text-center">
        <h1 class="text-3xl font-bold tracking-normal text-primary md:text-5xl">
          Temukan Pakar Pilihan Anda
        </h1>

        <form
          class="mt-6 w-full"
          @submit.prevent="handleSearch">
          <div class="relative">
            <Icon
              icon="lucide:search"
              class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-outline" />

            <input
              v-model="searchQuery"
              type="search"
              class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-4 pl-12 pr-4 text-base text-on-surface shadow-modern-sm outline-none transition-colors placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary"
              placeholder="Cari berdasarkan nama, keahlian, atau industri..." />
          </div>
        </form>
      </div>
    </div>
  </section>
</template>
