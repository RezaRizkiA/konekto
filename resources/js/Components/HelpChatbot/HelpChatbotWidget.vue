<script setup lang="ts">
import axios from "axios";
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import type {
  HelpChatbotCategory,
  HelpChatbotQuestion,
  HelpChatbotResponse,
} from "@/types";

const isOpen = ref(false);
const isLoading = ref(false);
const hasLoaded = ref(false);
const errorMessage = ref<string | null>(null);
const categories = ref<HelpChatbotCategory[]>([]);
const selectedCategoryId = ref<number | null>(null);
const selectedQuestion = ref<HelpChatbotQuestion | null>(null);

const selectedCategory = computed<HelpChatbotCategory | null>(() => {
  if (selectedCategoryId.value === null) {
    return categories.value[0] ?? null;
  }

  return categories.value.find((category) => category.id === selectedCategoryId.value) ?? null;
});

const questions = computed<HelpChatbotQuestion[]>(() => selectedCategory.value?.questions ?? []);

const loadHelp = async (): Promise<void> => {
  if (hasLoaded.value || isLoading.value) {
    return;
  }

  isLoading.value = true;
  errorMessage.value = null;

  try {
    const response = await axios.get<HelpChatbotResponse>(route("help-chatbot.index"));
    categories.value = response.data.categories;
    selectedCategoryId.value = response.data.categories[0]?.id ?? null;
    hasLoaded.value = true;
  } catch {
    errorMessage.value = "Bantuan belum bisa dimuat. Coba buka lagi sebentar lagi.";
  } finally {
    isLoading.value = false;
  }
};

const openWidget = (): void => {
  isOpen.value = true;
  void loadHelp();
};

const selectCategory = (category: HelpChatbotCategory): void => {
  selectedCategoryId.value = category.id;
  selectedQuestion.value = null;
};

const selectQuestion = (question: HelpChatbotQuestion): void => {
  selectedQuestion.value = question;
};

watch(isOpen, (open) => {
  if (open) {
    void loadHelp();
  }
});
</script>

<template>
  <div class="fixed bottom-5 right-5 z-50">
    <button
      v-if="!isOpen"
      type="button"
      class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-primary text-on-primary shadow-lg ring-1 ring-black/10 transition hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
      aria-label="Buka bantuan"
      @click="openWidget">
      <span class="text-lg font-semibold">?</span>
    </button>

    <section
      v-else
      class="w-[calc(100vw-2.5rem)] max-w-sm overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl"
      aria-label="Chatbot bantuan klien">
      <header class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
        <div>
          <h2 class="text-sm font-semibold text-slate-900">Bantuan Klien</h2>
          <p class="text-xs text-slate-500">Pilih pertanyaan yang tersedia.</p>
        </div>
        <button
          type="button"
          class="rounded-md px-2 py-1 text-sm text-slate-500 hover:bg-slate-100 hover:text-slate-800"
          aria-label="Tutup bantuan"
          @click="isOpen = false">
          Tutup
        </button>
      </header>

      <div class="max-h-[70vh] overflow-y-auto p-4">
        <div v-if="isLoading" class="py-8 text-center text-sm text-slate-500">
          Memuat bantuan...
        </div>

        <div v-else-if="errorMessage" class="rounded-md bg-red-50 p-3 text-sm text-red-700">
          {{ errorMessage }}
        </div>

        <div v-else-if="categories.length === 0" class="py-8 text-center text-sm text-slate-500">
          Konten bantuan belum tersedia.
        </div>

        <div v-else class="space-y-4">
          <div class="flex gap-2 overflow-x-auto pb-1">
            <button
              v-for="category in categories"
              :key="category.id"
              type="button"
              class="shrink-0 rounded-md border px-3 py-1.5 text-xs font-medium transition"
              :class="category.id === selectedCategory?.id
                ? 'border-primary bg-primary text-on-primary'
                : 'border-slate-200 bg-white text-slate-700 hover:border-primary/50'"
              @click="selectCategory(category)">
              {{ category.name }}
            </button>
          </div>

          <button
            v-if="selectedQuestion"
            type="button"
            class="text-xs font-medium text-primary hover:text-primary/80"
            @click="selectedQuestion = null">
            Kembali ke pertanyaan
          </button>

          <div v-if="!selectedQuestion" class="space-y-2">
            <button
              v-for="question in questions"
              :key="question.id"
              type="button"
              class="w-full rounded-md border border-slate-200 px-3 py-2 text-left text-sm font-medium text-slate-800 transition hover:border-primary/50 hover:bg-slate-50"
              @click="selectQuestion(question)">
              {{ question.question }}
            </button>
          </div>

          <article v-else class="space-y-3">
            <h3 class="text-sm font-semibold text-slate-900">
              {{ selectedQuestion.question }}
            </h3>
            <p class="whitespace-pre-line text-sm leading-6 text-slate-700">
              {{ selectedQuestion.answer }}
            </p>
            <ol
              v-if="selectedQuestion.steps.length > 0"
              class="list-decimal space-y-1 pl-5 text-sm text-slate-700">
              <li v-for="step in selectedQuestion.steps" :key="step">
                {{ step }}
              </li>
            </ol>
            <Link
              v-if="selectedQuestion.cta"
              :href="route(selectedQuestion.cta.routeName)"
              class="inline-flex items-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-on-primary transition hover:bg-primary/90">
              {{ selectedQuestion.cta.label }}
            </Link>
          </article>
        </div>
      </div>
    </section>
  </div>
</template>
