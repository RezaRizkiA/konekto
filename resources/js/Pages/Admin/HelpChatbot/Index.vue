<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import { Bot, HelpCircle, List, ArrowUpRight, Plus, RefreshCw, Pencil, CheckCircle2, EyeOff, LayoutGrid } from "lucide-vue-next";
import type {
  AdminHelpChatbotCategory,
  AdminHelpChatbotQuestion,
} from "@/types";

interface CategoryForm {
  name: string;
  slug: string;
  description: string;
  sort_order: number;
  is_active: boolean;
}

interface QuestionForm {
  chatbot_help_category_id: number | null;
  question: string;
  answer: string;
  stepsText: string;
  cta_label: string;
  cta_route_name: string;
  sort_order: number;
  is_active: boolean;
}

const props = defineProps<{
  categories: AdminHelpChatbotCategory[];
  allowedCtaRoutes: string[];
}>();

const selectedCategoryId = ref<number | null>(props.categories[0]?.id ?? null);
const editingCategoryId = ref<number | null>(null);
const editingQuestionId = ref<number | null>(null);
const processingKey = ref<string | null>(null);

const categoryForm = reactive<CategoryForm>({
  name: "",
  slug: "",
  description: "",
  sort_order: 0,
  is_active: true,
});

const questionForm = reactive<QuestionForm>({
  chatbot_help_category_id: props.categories[0]?.id ?? null,
  question: "",
  answer: "",
  stepsText: "",
  cta_label: "",
  cta_route_name: "",
  sort_order: 0,
  is_active: true,
});

const selectedCategory = computed<AdminHelpChatbotCategory | null>(() =>
  props.categories.find((category) => category.id === selectedCategoryId.value) ?? props.categories[0] ?? null,
);

const activeCategories = computed(() => props.categories.filter((category) => category.isActive).length);
const activeQuestions = computed(() =>
  props.categories.reduce(
    (total, category) => total + category.questions.filter((question) => question.isActive).length,
    0,
  ),
);

const resetCategoryForm = (): void => {
  editingCategoryId.value = null;
  categoryForm.name = "";
  categoryForm.slug = "";
  categoryForm.description = "";
  categoryForm.sort_order = 0;
  categoryForm.is_active = true;
};

const resetQuestionForm = (): void => {
  editingQuestionId.value = null;
  questionForm.chatbot_help_category_id = selectedCategory.value?.id ?? props.categories[0]?.id ?? null;
  questionForm.question = "";
  questionForm.answer = "";
  questionForm.stepsText = "";
  questionForm.cta_label = "";
  questionForm.cta_route_name = "";
  questionForm.sort_order = 0;
  questionForm.is_active = true;
};

const editCategory = (category: AdminHelpChatbotCategory): void => {
  editingCategoryId.value = category.id;
  categoryForm.name = category.name;
  categoryForm.slug = category.slug;
  categoryForm.description = category.description ?? "";
  categoryForm.sort_order = category.sortOrder;
  categoryForm.is_active = category.isActive;
};

const editQuestion = (question: AdminHelpChatbotQuestion): void => {
  editingQuestionId.value = question.id;
  questionForm.chatbot_help_category_id = question.categoryId;
  questionForm.question = question.question;
  questionForm.answer = question.answer;
  questionForm.stepsText = question.steps.join("\n");
  questionForm.cta_label = question.ctaLabel ?? "";
  questionForm.cta_route_name = question.ctaRouteName ?? "";
  questionForm.sort_order = question.sortOrder;
  questionForm.is_active = question.isActive;
};

const questionPayload = () => ({
  chatbot_help_category_id: questionForm.chatbot_help_category_id,
  question: questionForm.question,
  answer: questionForm.answer,
  steps: questionForm.stepsText
    .split("\n")
    .map((step) => step.trim())
    .filter((step) => step.length > 0),
  cta_label: questionForm.cta_label || null,
  cta_route_name: questionForm.cta_route_name || null,
  sort_order: questionForm.sort_order,
  is_active: questionForm.is_active,
});

const submitCategory = (): void => {
  const payload = {
    name: categoryForm.name,
    slug: categoryForm.slug || null,
    description: categoryForm.description || null,
    sort_order: categoryForm.sort_order,
    is_active: categoryForm.is_active,
  };

  processingKey.value = "category-form";

  if (editingCategoryId.value) {
    router.put(route("admin.help-chatbot.categories.update", { category: editingCategoryId.value }), payload, {
      preserveScroll: true,
      onSuccess: resetCategoryForm,
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.help-chatbot.categories.store"), payload, {
    preserveScroll: true,
    onSuccess: resetCategoryForm,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const submitQuestion = (): void => {
  if (!questionForm.chatbot_help_category_id) {
    return;
  }

  processingKey.value = "question-form";

  if (editingQuestionId.value) {
    router.put(route("admin.help-chatbot.questions.update", { question: editingQuestionId.value }), questionPayload(), {
      preserveScroll: true,
      onSuccess: resetQuestionForm,
      onFinish: () => {
        processingKey.value = null;
      },
    });
    return;
  }

  router.post(route("admin.help-chatbot.questions.store"), questionPayload(), {
    preserveScroll: true,
    onSuccess: resetQuestionForm,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const toggleCategory = (category: AdminHelpChatbotCategory): void => {
  processingKey.value = `category-${category.id}`;
  router.patch(route("admin.help-chatbot.categories.toggle", { category: category.id }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateCategory = (category: AdminHelpChatbotCategory): void => {
  processingKey.value = `category-${category.id}`;
  router.delete(route("admin.help-chatbot.categories.destroy", { category: category.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const toggleQuestion = (question: AdminHelpChatbotQuestion): void => {
  processingKey.value = `question-${question.id}`;
  router.patch(route("admin.help-chatbot.questions.toggle", { question: question.id }), {}, {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};

const deactivateQuestion = (question: AdminHelpChatbotQuestion): void => {
  processingKey.value = `question-${question.id}`;
  router.delete(route("admin.help-chatbot.questions.destroy", { question: question.id }), {
    preserveScroll: true,
    onFinish: () => {
      processingKey.value = null;
    },
  });
};
</script>

<template>
  <Head title="Help Chatbot" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div class="flex items-center gap-3">
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <Bot class="h-6 w-6" />
            </div>
            <div>
              <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Help Chatbot</h1>
              <p class="mt-1 text-sm text-on-surface-variant">
                Kelola kategori dan quick questions untuk widget bantuan klien baru.
              </p>
            </div>
          </div>
        </div>

        <!-- Dashboard Stats -->
        <div class="grid gap-4 md:grid-cols-3 mb-8">
          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Kategori Aktif</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ activeCategories }}</h3>
            </div>
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <LayoutGrid class="h-6 w-6" />
            </div>
          </div>

          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Pertanyaan Aktif</p>
              <h3 class="mt-2 text-3xl font-extrabold text-on-surface">{{ activeQuestions }}</h3>
            </div>
            <div class="rounded-xl bg-tertiary/10 p-3 text-tertiary">
              <HelpCircle class="h-6 w-6" />
            </div>
          </div>

          <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">CTA Allowlist</p>
            <div class="mt-2 flex flex-wrap gap-1.5 max-h-16 overflow-y-auto">
              <span v-for="routeName in allowedCtaRoutes" :key="routeName" class="rounded bg-surface-container px-2 py-0.5 text-xs font-semibold text-on-surface-variant border border-outline-variant/60 font-mono">
                {{ routeName }}
              </span>
            </div>
          </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
          <!-- Main Content: Category Selector & Questions -->
          <section class="space-y-6">
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
              <!-- Tabs / Category Buttons -->
              <div class="mb-6 flex flex-wrap items-center gap-2 border-b border-outline-variant/60 pb-5">
                <button
                  v-for="category in categories"
                  :key="category.id"
                  type="button"
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-lg border px-4 py-2.5 text-sm font-semibold transition-all',
                    category.id === selectedCategory?.id
                      ? 'border-primary bg-primary/10 text-primary shadow-modern-sm'
                      : 'border-outline-variant bg-surface-container-low text-on-surface-variant hover:border-primary/50 hover:bg-surface-container-lowest'
                  ]"
                  @click="selectedCategoryId = category.id"
                >
                  <List class="h-4 w-4 shrink-0" />
                  <span>{{ category.name }}</span>
                  <span
                    :class="[
                      'ml-1.5 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                      category.isActive ? 'bg-success/15 text-success' : 'bg-on-surface-variant/15 text-on-surface-variant'
                    ]"
                  >
                    {{ category.isActive ? "Aktif" : "Nonaktif" }}
                  </span>
                </button>
              </div>

              <div v-if="!selectedCategory" class="py-12 text-center text-sm text-on-surface-variant font-medium">
                Belum ada kategori chatbot. Silakan buat di menu sebelah kanan.
              </div>

              <!-- Selected Category Actions and Questions -->
              <div v-else>
                <div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-outline-variant/60 pb-6">
                  <div>
                    <h2 class="text-xl font-bold text-on-surface flex items-center gap-2">
                      {{ selectedCategory.name }}
                      <span :class="['rounded px-2.5 py-0.5 text-xs font-semibold', selectedCategory.isActive ? 'bg-success/10 text-success' : 'bg-on-surface-variant/10 text-on-surface-variant']">
                        {{ selectedCategory.isActive ? "Kategori Aktif" : "Nonaktif" }}
                      </span>
                    </h2>
                    <p class="mt-1 text-sm text-on-surface-variant font-normal leading-relaxed">
                      {{ selectedCategory.description || "Tanpa deskripsi." }}
                    </p>
                  </div>
                  <div class="flex items-center gap-2 shrink-0">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-1.5 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                      @click="editCategory(selectedCategory)"
                    >
                      <Pencil class="h-3.5 w-3.5" />
                      Edit
                    </button>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-1.5 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                      :disabled="processingKey === `category-${selectedCategory.id}`"
                      @click="toggleCategory(selectedCategory)"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5 text-success" />
                      {{ selectedCategory.isActive ? "Nonaktifkan" : "Aktifkan" }}
                    </button>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-error/20 bg-error/5 px-3 py-1.5 text-xs font-bold text-error transition-colors hover:bg-error/10"
                      :disabled="processingKey === `category-${selectedCategory.id}`"
                      @click="deactivateCategory(selectedCategory)"
                    >
                      <EyeOff class="h-3.5 w-3.5" />
                      Sembunyikan
                    </button>
                  </div>
                </div>

                <!-- Questions List -->
                <div class="space-y-4">
                  <h3 class="text-sm font-bold uppercase tracking-wider text-on-surface-variant mb-2">Quick Questions</h3>
                  <article
                    v-for="question in selectedCategory.questions"
                    :key="question.id"
                    class="rounded-xl border border-outline-variant bg-surface-container-low/50 p-5 transition-colors hover:bg-surface-container-low"
                  >
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                      <div class="min-w-0 flex-1">
                        <div class="mb-2 flex items-center gap-2">
                          <span
                            :class="[
                              'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                              question.isActive ? 'bg-success/15 text-success' : 'bg-on-surface-variant/15 text-on-surface-variant'
                            ]"
                          >
                            {{ question.isActive ? "Aktif" : "Nonaktif" }}
                          </span>
                          <span class="text-xs text-on-surface-variant font-medium">Urutan Tampil: {{ question.sortOrder }}</span>
                        </div>
                        <h4 class="text-base font-bold text-on-surface">{{ question.question }}</h4>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-on-surface-variant">{{ question.answer }}</p>
                        
                        <ol v-if="question.steps.length > 0" class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-on-surface-variant">
                          <li v-for="step in question.steps" :key="step" class="font-normal">{{ step }}</li>
                        </ol>

                        <p v-if="question.ctaRouteName" class="mt-3 text-xs font-bold text-primary inline-flex items-center gap-1.5">
                          <span>Tombol CTA: {{ question.ctaLabel }}</span>
                          <ArrowUpRight class="h-3.5 w-3.5" />
                          <span class="font-mono text-on-surface-variant font-normal">({{ question.ctaRouteName }})</span>
                        </p>
                      </div>

                      <!-- Question Actions -->
                      <div class="flex items-center gap-2 shrink-0 self-end sm:self-start">
                        <button
                          type="button"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-1.5 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                          @click="editQuestion(question)"
                        >
                          <Pencil class="h-3.5 w-3.5" />
                          Edit
                        </button>
                        <button
                          type="button"
                          class="inline-flex items-center gap-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-1.5 text-xs font-bold text-on-surface transition-colors hover:bg-surface-container-low"
                          :disabled="processingKey === `question-${question.id}`"
                          @click="toggleQuestion(question)"
                        >
                          {{ question.isActive ? "Matikan" : "Aktifkan" }}
                        </button>
                        <button
                          type="button"
                          class="inline-flex items-center gap-1 rounded-lg border border-error/20 bg-error/5 px-3 py-1.5 text-xs font-bold text-error transition-colors hover:bg-error/10"
                          :disabled="processingKey === `question-${question.id}`"
                          @click="deactivateQuestion(question)"
                        >
                          <EyeOff class="h-3.5 w-3.5" />
                          Hide
                        </button>
                      </div>
                    </div>
                  </article>
                  <p v-if="selectedCategory.questions.length === 0" class="text-center py-8 text-sm text-on-surface-variant font-medium">
                    Belum ada quick questions untuk kategori ini.
                  </p>
                </div>
              </div>
            </div>
          </section>

          <!-- Sidebar Forms: Manage Category / Manage Question -->
          <aside class="space-y-6">
            <!-- Category Form Card -->
            <form class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm" @submit.prevent="submitCategory">
              <div class="mb-4 flex items-center justify-between gap-3 border-b border-outline-variant/60 pb-3">
                <h2 class="font-bold text-on-surface text-base">
                  {{ editingCategoryId ? "Edit Kategori" : "Tambah Kategori" }}
                </h2>
                <button
                  v-if="editingCategoryId"
                  type="button"
                  class="text-xs font-bold text-on-surface-variant hover:text-on-surface"
                  @click="resetCategoryForm"
                >
                  Batal
                </button>
              </div>

              <div class="space-y-4">
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Nama Kategori</label>
                  <input
                    v-model="categoryForm.name"
                    required
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Contoh: Pembayaran"
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Slug (Opsional)</label>
                  <input
                    v-model="categoryForm.slug"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="pembayaran-dan-refund"
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Deskripsi</label>
                  <textarea
                    v-model="categoryForm.description"
                    rows="2"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Penjelasan singkat kategori..."
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Urutan</label>
                  <input
                    v-model.number="categoryForm.sort_order"
                    type="number"
                    min="0"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                  />
                </div>
                <label class="flex items-center gap-2 cursor-pointer mt-1">
                  <input
                    v-model="categoryForm.is_active"
                    type="checkbox"
                    class="rounded border-outline-variant text-primary focus:ring-primary bg-surface-container-lowest"
                  />
                  <span class="text-sm font-semibold text-on-surface">Kategori Aktif</span>
                </label>
                <button
                  type="submit"
                  class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm disabled:opacity-60"
                  :disabled="processingKey === 'category-form'"
                >
                  <Plus class="h-4 w-4" />
                  Simpan Kategori
                </button>
              </div>
            </form>

            <!-- Question Form Card -->
            <form class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm" @submit.prevent="submitQuestion">
              <div class="mb-4 flex items-center justify-between gap-3 border-b border-outline-variant/60 pb-3">
                <h2 class="font-bold text-on-surface text-base">
                  {{ editingQuestionId ? "Edit Pertanyaan" : "Tambah Pertanyaan" }}
                </h2>
                <button
                  v-if="editingQuestionId"
                  type="button"
                  class="text-xs font-bold text-on-surface-variant hover:text-on-surface"
                  @click="resetQuestionForm"
                >
                  Batal
                </button>
              </div>

              <div class="space-y-4">
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Kategori</label>
                  <select
                    v-model.number="questionForm.chatbot_help_category_id"
                    required
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                  >
                    <option v-for="category in categories" :key="category.id" :value="category.id">
                      {{ category.name }}
                    </option>
                  </select>
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Pertanyaan</label>
                  <input
                    v-model="questionForm.question"
                    required
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Bagaimana cara refund?"
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Jawaban</label>
                  <textarea
                    v-model="questionForm.answer"
                    required
                    rows="3"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Tulis detail jawaban di sini..."
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Steps (Garis Baru per Step)</label>
                  <textarea
                    v-model="questionForm.stepsText"
                    rows="3"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Langkah 1&#10;Langkah 2"
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">CTA Label (Opsional)</label>
                  <input
                    v-model="questionForm.cta_label"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Hubungi Customer Support"
                  />
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">CTA Route (Opsional)</label>
                  <select
                    v-model="questionForm.cta_route_name"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                  >
                    <option value="">Tanpa CTA</option>
                    <option v-for="routeName in allowedCtaRoutes" :key="routeName" :value="routeName">
                      {{ routeName }}
                    </option>
                  </select>
                </div>
                <div class="flex flex-col gap-1.5">
                  <label class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Urutan</label>
                  <input
                    v-model.number="questionForm.sort_order"
                    type="number"
                    min="0"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-0"
                  />
                </div>
                <label class="flex items-center gap-2 cursor-pointer mt-1">
                  <input
                    v-model="questionForm.is_active"
                    type="checkbox"
                    class="rounded border-outline-variant text-primary focus:ring-primary bg-surface-container-lowest"
                  />
                  <span class="text-sm font-semibold text-on-surface">Pertanyaan Aktif</span>
                </label>
                <button
                  type="submit"
                  class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-primary-hover shadow-modern-sm disabled:opacity-60"
                  :disabled="processingKey === 'question-form'"
                >
                  <Plus class="h-4 w-4" />
                  Simpan Pertanyaan
                </button>
              </div>
            </form>
          </aside>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
