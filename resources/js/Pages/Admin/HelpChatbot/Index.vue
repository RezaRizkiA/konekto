<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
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
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Help Chatbot</h1>
          <p class="text-sm text-gray-500">
            Kelola kategori dan quick questions untuk widget bantuan klien baru.
          </p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Kategori aktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ activeCategories }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">Pertanyaan aktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ activeQuestions }}</p>
          </div>
          <div class="rounded-lg bg-white p-4 shadow-sm">
            <p class="text-sm text-gray-500">CTA allowlist</p>
            <p class="mt-2 text-sm font-semibold text-gray-900">{{ allowedCtaRoutes.join(", ") }}</p>
          </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
          <section class="space-y-4">
            <div class="rounded-lg bg-white p-4 shadow-sm">
              <div class="mb-4 flex flex-wrap items-center gap-2">
                <button
                  v-for="category in categories"
                  :key="category.id"
                  type="button"
                  class="rounded-md border px-3 py-2 text-sm font-medium"
                  :class="category.id === selectedCategory?.id
                    ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                    : 'border-gray-200 bg-white text-gray-700 hover:border-indigo-300'"
                  @click="selectedCategoryId = category.id">
                  {{ category.name }}
                  <span
                    class="ml-2 rounded px-1.5 py-0.5 text-xs"
                    :class="category.isActive ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                    {{ category.isActive ? "Aktif" : "Inactive" }}
                  </span>
                </button>
              </div>

              <div v-if="!selectedCategory" class="py-10 text-center text-sm text-gray-500">
                Belum ada kategori chatbot.
              </div>

              <div v-else>
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                  <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ selectedCategory.name }}</h2>
                    <p class="text-sm text-gray-500">{{ selectedCategory.description || "Tanpa deskripsi." }}</p>
                  </div>
                  <div class="flex gap-2">
                    <button
                      type="button"
                      class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                      @click="editCategory(selectedCategory)">
                      Edit
                    </button>
                    <button
                      type="button"
                      class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                      :disabled="processingKey === `category-${selectedCategory.id}`"
                      @click="toggleCategory(selectedCategory)">
                      {{ selectedCategory.isActive ? "Nonaktifkan" : "Aktifkan" }}
                    </button>
                    <button
                      type="button"
                      class="rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50"
                      :disabled="processingKey === `category-${selectedCategory.id}`"
                      @click="deactivateCategory(selectedCategory)">
                      Hide
                    </button>
                  </div>
                </div>

                <div class="space-y-3">
                  <article
                    v-for="question in selectedCategory.questions"
                    :key="question.id"
                    class="rounded-lg border border-gray-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                      <div class="min-w-0 flex-1">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                          <span
                            class="rounded px-2 py-1 text-xs font-medium"
                            :class="question.isActive ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                            {{ question.isActive ? "Aktif" : "Inactive" }}
                          </span>
                          <span class="text-xs text-gray-400">Order {{ question.sortOrder }}</span>
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ question.question }}</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-600">{{ question.answer }}</p>
                        <ol v-if="question.steps.length > 0" class="mt-2 list-decimal space-y-1 pl-5 text-sm text-gray-600">
                          <li v-for="step in question.steps" :key="step">{{ step }}</li>
                        </ol>
                        <p v-if="question.ctaRouteName" class="mt-2 text-xs text-indigo-700">
                          CTA: {{ question.ctaLabel }} -> {{ question.ctaRouteName }}
                        </p>
                      </div>
                      <div class="flex gap-2">
                        <button
                          type="button"
                          class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                          @click="editQuestion(question)">
                          Edit
                        </button>
                        <button
                          type="button"
                          class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                          :disabled="processingKey === `question-${question.id}`"
                          @click="toggleQuestion(question)">
                          {{ question.isActive ? "Off" : "On" }}
                        </button>
                        <button
                          type="button"
                          class="rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50"
                          :disabled="processingKey === `question-${question.id}`"
                          @click="deactivateQuestion(question)">
                          Hide
                        </button>
                      </div>
                    </div>
                  </article>
                </div>
              </div>
            </div>
          </section>

          <aside class="space-y-6">
            <form class="rounded-lg bg-white p-4 shadow-sm" @submit.prevent="submitCategory">
              <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-gray-900">
                  {{ editingCategoryId ? "Edit kategori" : "Tambah kategori" }}
                </h2>
                <button
                  v-if="editingCategoryId"
                  type="button"
                  class="text-sm font-medium text-gray-500 hover:text-gray-800"
                  @click="resetCategoryForm">
                  Batal
                </button>
              </div>

              <div class="space-y-3">
                <label class="block text-sm font-medium text-gray-700">
                  Nama
                  <input v-model="categoryForm.name" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Slug
                  <input v-model="categoryForm.slug" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Deskripsi
                  <textarea v-model="categoryForm.description" rows="3" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Sort order
                  <input v-model.number="categoryForm.sort_order" type="number" min="0" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                  <input v-model="categoryForm.is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600" />
                  Aktif
                </label>
                <button
                  type="submit"
                  class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                  :disabled="processingKey === 'category-form'">
                  Simpan kategori
                </button>
              </div>
            </form>

            <form class="rounded-lg bg-white p-4 shadow-sm" @submit.prevent="submitQuestion">
              <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-gray-900">
                  {{ editingQuestionId ? "Edit pertanyaan" : "Tambah pertanyaan" }}
                </h2>
                <button
                  v-if="editingQuestionId"
                  type="button"
                  class="text-sm font-medium text-gray-500 hover:text-gray-800"
                  @click="resetQuestionForm">
                  Batal
                </button>
              </div>

              <div class="space-y-3">
                <label class="block text-sm font-medium text-gray-700">
                  Kategori
                  <select v-model.number="questionForm.chatbot_help_category_id" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    <option v-for="category in categories" :key="category.id" :value="category.id">
                      {{ category.name }}
                    </option>
                  </select>
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Pertanyaan
                  <input v-model="questionForm.question" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Jawaban
                  <textarea v-model="questionForm.answer" required rows="5" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Steps
                  <textarea v-model="questionForm.stepsText" rows="4" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  CTA label
                  <input v-model="questionForm.cta_label" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  CTA route
                  <select v-model="questionForm.cta_route_name" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    <option value="">Tanpa CTA</option>
                    <option v-for="routeName in allowedCtaRoutes" :key="routeName" :value="routeName">
                      {{ routeName }}
                    </option>
                  </select>
                </label>
                <label class="block text-sm font-medium text-gray-700">
                  Sort order
                  <input v-model.number="questionForm.sort_order" type="number" min="0" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                  <input v-model="questionForm.is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600" />
                  Aktif
                </label>
                <button
                  type="submit"
                  class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                  :disabled="processingKey === 'question-form'">
                  Simpan pertanyaan
                </button>
              </div>
            </form>
          </aside>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
