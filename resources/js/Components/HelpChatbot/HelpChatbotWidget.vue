<script setup lang="ts">
import axios from "axios";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import { Bot, MessageCircle, X } from "lucide-vue-next";
import type {
  HelpChatbotCategory,
  HelpChatbotQuestion,
  HelpChatbotResponse,
} from "@/types";

interface Props {
  position?: "left" | "right";
}

const props = withDefaults(defineProps<Props>(), {
  position: "left",
});

const fabPositionClasses = computed<string>(() =>
  props.position === "right" ? "right-5 sm:right-6" : "left-5 sm:left-6",
);

const panelPositionClasses = computed<string>(() =>
  props.position === "right" ? "sm:left-auto sm:right-6" : "sm:left-6 sm:right-auto",
);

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

const resetQuestion = (): void => {
  selectedQuestion.value = null;
};

watch(isOpen, (open) => {
  if (open) {
    void loadHelp();
  }
});

const handleOpenEvent = (): void => {
  openWidget();
};

onMounted(() => {
  window.addEventListener("open-help-chatbot", handleOpenEvent);
});

onUnmounted(() => {
  window.removeEventListener("open-help-chatbot", handleOpenEvent);
});
</script>

<template>
  <div class="fixed bottom-40 z-60 lg:bottom-24" :class="fabPositionClasses">
    <button
      v-if="!isOpen"
      type="button"
      class="group inline-flex h-14 w-14 items-center justify-center rounded-full bg-primary text-on-primary shadow-xl ring-1 ring-black/10 transition hover:-translate-y-1 hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
      aria-label="Buka bantuan"
      @click="openWidget">
      <MessageCircle class="h-6 w-6 transition group-hover:scale-105" aria-hidden="true" />
    </button>

    <section
      v-else
      class="fixed inset-x-3 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] flex h-[min(640px,calc(100dvh-8rem))] overflow-hidden rounded-lg border border-outline dark:border-hairline bg-canvas dark:bg-surface-dark shadow-2xl sm:inset-x-auto sm:w-100 lg:bottom-24 lg:h-150 lg:w-102.5"
      :class="panelPositionClasses"
      aria-label="Chatbot bantuan klien">
      <div class="flex min-h-0 w-full flex-col">
        <header class="flex items-center justify-between bg-slate-950 px-4 py-4 text-white">
          <div class="flex min-w-0 items-center gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
              <Bot class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h2 class="truncate text-base font-semibold">Bantuan Klien</h2>
              <p class="text-xs text-emerald-200">Online • Siap membantu</p>
            </div>
          </div>
          <button
            type="button"
            class="inline-flex h-9 w-9 items-center justify-center rounded-full text-inverse-surface dark:text-inverse-on-surface transition hover:bg-canvas dark:bg-surface-dark/10 dark:bg-surface-bright/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60"
            aria-label="Tutup bantuan"
            @click="isOpen = false">
            <X class="h-5 w-5" aria-hidden="true" />
          </button>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto bg-surface dark:bg-surface px-4 py-4">
          <div v-if="isLoading" class="space-y-3">
            <div class="flex items-start gap-2">
              <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
                <Bot class="h-4 w-4" aria-hidden="true" />
              </div>
              <div class="max-w-[82%] rounded-lg rounded-tl-sm bg-canvas dark:bg-surface-dark px-4 py-3 text-sm text-body dark:text-on-surface-variant shadow-sm">
                Memuat bantuan...
                <div class="mt-3 flex gap-1">
                  <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                  <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                  <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                </div>
              </div>
            </div>
          </div>

          <div v-else-if="errorMessage" class="flex items-start gap-2">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
              <Bot class="h-4 w-4" aria-hidden="true" />
            </div>
            <div class="max-w-[82%] rounded-lg rounded-tl-sm border border-red-100 bg-red-50 px-4 py-3 text-sm leading-6 text-red-700 shadow-sm">
              {{ errorMessage }}
              <button
                type="button"
                class="mt-3 block rounded-md bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700"
                @click="hasLoaded = false; loadHelp()">
                Coba lagi
              </button>
            </div>
          </div>

          <div v-else-if="categories.length === 0" class="flex items-start gap-2">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
              <Bot class="h-4 w-4" aria-hidden="true" />
            </div>
            <div class="max-w-[82%] rounded-lg rounded-tl-sm bg-canvas dark:bg-surface-dark px-4 py-3 text-sm leading-6 text-body dark:text-on-surface-variant shadow-sm">
              Konten bantuan belum tersedia.
            </div>
          </div>

          <div v-else class="space-y-4">
            <div class="flex items-start gap-2">
              <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
                <Bot class="h-4 w-4" aria-hidden="true" />
              </div>
              <div class="max-w-[86%] rounded-lg rounded-tl-sm bg-canvas dark:bg-surface-dark px-4 py-3 text-sm leading-6 text-slate-700 shadow-sm">
                Halo, saya bisa bantu jelaskan alur pemesanan konsultasi di Konekto. Pilih kategori bantuan dulu ya.
              </div>
            </div>

            <div class="ml-10 flex flex-wrap gap-2">
              <button
                v-for="category in categories"
                :key="category.id"
                type="button"
                class="rounded-full border px-3 py-2 text-xs font-semibold transition"
                :class="category.id === selectedCategory?.id
                  ? 'border-primary bg-primary text-on-primary shadow-sm'
                  : 'border-outline dark:border-hairline bg-canvas dark:bg-surface-dark text-slate-700 hover:border-primary/50 hover:text-primary'"
                @click="selectCategory(category)">
                {{ category.name }}
              </button>
            </div>

            <div v-if="selectedCategory" class="flex items-start gap-2">
              <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
                <Bot class="h-4 w-4" aria-hidden="true" />
              </div>
              <div class="max-w-[86%] rounded-lg rounded-tl-sm bg-canvas dark:bg-surface-dark px-4 py-3 text-sm leading-6 text-slate-700 shadow-sm">
                <p class="font-semibold text-slate-900">{{ selectedCategory.name }}</p>
                <p v-if="selectedCategory.description" class="mt-1 text-body dark:text-on-surface-variant">
                  {{ selectedCategory.description }}
                </p>
                <p class="mt-2 text-body dark:text-on-surface-variant">Silakan pilih pertanyaan yang paling sesuai.</p>
              </div>
            </div>

            <div v-if="!selectedQuestion" class="ml-10 flex flex-wrap gap-2">
              <button
                v-for="question in questions"
                :key="question.id"
                type="button"
                class="rounded-full border border-outline dark:border-hairline bg-canvas dark:bg-surface-dark px-3 py-2 text-left text-xs font-semibold leading-5 text-slate-700 shadow-sm transition hover:border-primary/50 hover:text-primary"
                @click="selectQuestion(question)">
                {{ question.question }}
              </button>
            </div>

            <template v-if="selectedQuestion">
              <div class="flex justify-end">
                <div class="max-w-[84%] rounded-lg rounded-tr-sm bg-primary px-4 py-3 text-sm leading-6 text-on-primary shadow-sm">
                  {{ selectedQuestion.question }}
                </div>
              </div>

              <div class="flex items-start gap-2">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas dark:bg-surface-dark text-primary shadow-sm">
                  <Bot class="h-4 w-4" aria-hidden="true" />
                </div>
                <div class="max-w-[86%] rounded-lg rounded-tl-sm bg-canvas dark:bg-surface-dark px-4 py-3 text-sm leading-6 text-slate-700 shadow-sm">
                  <p class="whitespace-pre-line">{{ selectedQuestion.answer }}</p>

                  <ol
                    v-if="selectedQuestion.steps.length > 0"
                    class="mt-3 space-y-2">
                    <li
                      v-for="(step, index) in selectedQuestion.steps"
                      :key="step"
                      class="flex gap-2">
                      <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-body dark:text-on-surface-variant">
                        {{ index + 1 }}
                      </span>
                      <span>{{ step }}</span>
                    </li>
                  </ol>

                  <Link
                    v-if="selectedQuestion.cta"
                    :href="route(selectedQuestion.cta.routeName)"
                    class="mt-4 inline-flex items-center rounded-md bg-slate-950 px-3 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">
                    {{ selectedQuestion.cta.label }}
                  </Link>
                </div>
              </div>

              <div class="ml-10 flex flex-wrap gap-2">
                <button
                  type="button"
                  class="rounded-full border border-outline dark:border-hairline bg-canvas dark:bg-surface-dark px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-primary/50 hover:text-primary"
                  @click="resetQuestion">
                  Pilih pertanyaan lain
                </button>
              </div>
            </template>
          </div>
        </div>

        <footer class="border-t border-outline dark:border-hairline bg-canvas dark:bg-surface-dark px-4 py-3 text-center text-xs font-medium text-slate-500">
          Pilih pertanyaan yang tersedia
        </footer>
      </div>
    </section>
  </div>
</template>
