<script setup lang="ts">
import { ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { CategoryFilterOption } from "@/types";

const props = withDefaults(
  defineProps<{
    initialSearch?: string;
    initialCategory?: string;
    initialAvailable?: string | null;
    categories?: CategoryFilterOption[];
  }>(),
  {
    initialSearch: "",
    initialCategory: "all",
    initialAvailable: null,
    categories: () => [],
  }
);

const emit = defineEmits<{
  (event: "search", filters: { search: string; category: string; available: string | null }): void;
}>();

const resolveDateValue = (val?: string | null): string => {
  if (!val) return "";
  if (val === "today") return new Date().toISOString().substring(0, 10);
  return val;
};

const searchQuery = ref<string>(props.initialSearch);
const selectedDate = ref<string>(resolveDateValue(props.initialAvailable));
const selectedCategory = ref<string>(props.initialCategory);

watch(
  () => [props.initialSearch, props.initialCategory, props.initialAvailable],
  ([newSearch, newCategory, newAvailable]) => {
    searchQuery.value = (newSearch as string) ?? "";
    selectedCategory.value = (newCategory as string) ?? "all";
    selectedDate.value = resolveDateValue(newAvailable as string | null);
  }
);

const submitSearch = (): void => {
  emit("search", {
    search: searchQuery.value.trim(),
    category: selectedCategory.value,
    available: selectedDate.value ? (selectedDate.value === new Date().toISOString().substring(0, 10) ? "today" : selectedDate.value) : null,
  });
};
</script>

<template>
  <!-- Hero & Smart Search -->
  <section class="bg-white py-section border-b border-hairline">
    <div class="app-container px-6 lg:px-16">
      <div class="max-w-3xl mb-8">
        <h1 class="font-display-xl text-display-xl mb-sm leading-tight">
          Temukan profesional pilihan Anda. <br>
          <span class="text-primary font-bold">Cari, pesan jadwal, dan kelola sesi pertemuan instan dalam beberapa klik.</span>
        </h1>
      </div>
      <div class="relative max-w-full mb-8">
        <form 
          @submit.prevent="submitSearch" 
          class="flex flex-col md:flex-row items-center bg-white rounded-2xl md:rounded-full shadow-modern-md border border-hairline p-1.5 md:h-16 gap-2 md:gap-0"
        >
          <!-- Keyword Input -->
          <div class="flex-1 w-full flex items-center gap-sm px-4 md:px-lg py-2 md:py-0">
            <Icon icon="lucide:search" class="text-muted text-xl shrink-0" />
            <input 
              v-model="searchQuery" 
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md placeholder:text-muted/60 p-0 outline-none" 
              placeholder="Keahlian atau masalah bisnis (e.g. Scaling, Audit)" 
              type="text"
            />
          </div>
          
          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>
          
          <!-- Date Picker -->
          <div class="w-full md:w-48 flex items-center gap-sm px-4 md:px-lg py-2 md:py-0 relative">
            <Icon icon="lucide:calendar" class="text-muted text-xl shrink-0" />
            <input 
              v-model="selectedDate" 
              type="date"
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md text-muted/80 p-0 outline-none cursor-pointer" 
            />
          </div>
          
          <div class="hidden md:block h-8 w-px bg-hairline shrink-0"></div>
          
          <!-- Category Selector Dropdown -->
          <div class="w-full md:w-48 flex items-center gap-sm px-4 md:px-lg py-2 md:py-0 relative">
            <Icon icon="lucide:layout-grid" class="text-muted text-xl shrink-0" />
            <select 
              v-model="selectedCategory" 
              class="w-full border-none focus:ring-0 bg-transparent text-sm md:text-base font-body-md text-muted/80 p-0 outline-none cursor-pointer appearance-none bg-none"
            >
              <option value="all">Pilih Kategori</option>
              <option 
                v-for="cat in props.categories" 
                :key="cat.slug" 
                :value="cat.slug"
              >
                {{ cat.label }}
              </option>
            </select>
          </div>
          
          <!-- Search button -->
          <button 
            type="submit" 
            class="w-full md:w-auto bg-ink-active text-on-primary px-xl h-12 md:h-full rounded-xl md:rounded-full font-button text-button hover:bg-primary transition-all active:scale-95 flex items-center justify-center shrink-0"
          >
            Cari
          </button>
        </form>
      </div>
    </div>
  </section>
</template>

<style scoped>
select::-ms-expand {
  display: none;
}
</style>
