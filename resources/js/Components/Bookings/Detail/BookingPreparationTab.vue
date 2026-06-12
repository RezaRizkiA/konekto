<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import {
  CheckCircle2,
  ClipboardList,
  CreditCard,
  Download,
  FileText,
  LoaderCircle,
  Trash2,
  UploadCloud,
} from "lucide-vue-next";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
  noteText: string;
}>();

type PreparationForm = {
  brief: string;
  goals: string;
  context: string;
  questions_for_expert: string;
  constraints: string;
  checklist: Record<string, boolean>;
};

const form = reactive<PreparationForm>({
  brief: "",
  goals: "",
  context: "",
  questions_for_expert: "",
  constraints: "",
  checklist: {},
});

const fileInput = ref<HTMLInputElement | null>(null);
const isSaving = ref<boolean>(false);
const isUploading = ref<boolean>(false);
const deletingDocumentId = ref<number | null>(null);
const successMessage = ref<string | null>(null);
const errorMessage = ref<string | null>(null);

const canEdit = computed<boolean>(() => props.booking.canEditPreparation);
const preparationLockMessage = computed<string>(() => {
  if (props.booking.transaction?.paymentStatus !== "paid") {
    return "Preparation akan terbuka setelah pembayaran berhasil.";
  }

  return "Preparation tersedia dalam mode read-only untuk booking ini.";
});
const progressPercent = computed<number>(() => {
  if (props.booking.preparationProgress.total === 0) {
    return 0;
  }

  return Math.round(
    (props.booking.preparationProgress.completed / props.booking.preparationProgress.total) * 100,
  );
});

const syncForm = (): void => {
  form.brief = props.booking.preparation.brief ?? props.noteText;
  form.goals = props.booking.preparation.goals ?? "";
  form.context = props.booking.preparation.context ?? "";
  form.questions_for_expert = props.booking.preparation.questionsForExpert ?? "";
  form.constraints = props.booking.preparation.constraints ?? "";
  form.checklist = Object.fromEntries(
    props.booking.preparation.checklist.map((item) => [item.key, item.completed]),
  );
};

watch(
  () => props.booking.preparation,
  syncForm,
  { immediate: true, deep: true },
);

const reloadBooking = (): void => {
  router.reload({ only: ["booking"] });
};

const savePreparation = async (submitted = false): Promise<void> => {
  if (!canEdit.value || isSaving.value) {
    return;
  }

  isSaving.value = true;
  successMessage.value = null;
  errorMessage.value = null;

  try {
    await axios.put(route("bookings.preparation.update", { appointment: props.booking.id }), {
      ...form,
      submitted,
    });
    successMessage.value = submitted
      ? "Preparation sudah ditandai siap untuk expert."
      : "Draft preparation tersimpan.";
    reloadBooking();
  } catch (error) {
    errorMessage.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan preparation."
      : "Gagal menyimpan preparation.";
  } finally {
    isSaving.value = false;
  }
};

const uploadDocument = async (event: Event): Promise<void> => {
  if (!canEdit.value || isUploading.value) {
    return;
  }

  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];

  if (!file) {
    return;
  }

  isUploading.value = true;
  successMessage.value = null;
  errorMessage.value = null;

  const payload = new FormData();
  payload.append("file", file);

  try {
    await axios.post(
      route("bookings.preparation-documents.store", { appointment: props.booking.id }),
      payload,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    successMessage.value = "Dokumen preparation berhasil diupload.";
    reloadBooking();
  } catch (error) {
    errorMessage.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal upload dokumen."
      : "Gagal upload dokumen.";
  } finally {
    isUploading.value = false;
    target.value = "";
  }
};

const deleteDocument = async (documentId: number): Promise<void> => {
  if (!canEdit.value || deletingDocumentId.value !== null) {
    return;
  }

  deletingDocumentId.value = documentId;
  successMessage.value = null;
  errorMessage.value = null;

  try {
    await axios.delete(route("bookings.preparation-documents.destroy", {
      appointment: props.booking.id,
      document: documentId,
    }));
    successMessage.value = "Dokumen preparation dihapus.";
    reloadBooking();
  } catch (error) {
    errorMessage.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menghapus dokumen."
      : "Gagal menghapus dokumen.";
  } finally {
    deletingDocumentId.value = null;
  }
};
</script>

<template>
  <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 border-b border-outline-variant pb-5 lg:flex-row lg:items-start lg:justify-between">
      <div>
        <h2 class="text-2xl font-semibold text-on-surface">Persiapan Sesi</h2>
        <p class="mt-1 text-sm text-on-surface-variant">
          Lengkapi brief, konteks, pertanyaan, checklist, dan dokumen sebelum sesi.
        </p>
      </div>
      <div class="w-full max-w-sm rounded-lg bg-surface-container-low p-4">
        <div class="flex items-center justify-between gap-3">
          <span class="text-sm font-semibold text-on-surface">Progress</span>
          <span class="text-sm font-semibold text-primary">
            {{ props.booking.preparationProgress.completed }}/{{ props.booking.preparationProgress.total }}
          </span>
        </div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-container-high">
          <div
            class="h-full rounded-full bg-primary"
            :style="{ width: `${progressPercent}%` }"></div>
        </div>
        <p
          v-if="props.booking.preparation.submittedAtLabel"
          class="mt-3 text-xs font-medium text-on-surface-variant">
          Submitted {{ props.booking.preparation.submittedAtLabel }}
        </p>
      </div>
    </div>

    <p
      v-if="!canEdit"
      class="mt-5 flex flex-col gap-3 rounded-lg bg-surface-container-low px-4 py-3 text-sm font-medium text-on-surface-variant sm:flex-row sm:items-center sm:justify-between">
      <span>{{ preparationLockMessage }}</span>
      <a
        v-if="props.booking.canContinuePayment"
        :href="route('bookings.checkout', { appointment: props.booking.id })"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary">
        <CreditCard class="h-4 w-4" />
        Lanjutkan pembayaran
      </a>
    </p>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
      <form
        class="space-y-5"
        @submit.prevent="savePreparation(false)">
        <article class="rounded-lg border border-outline-variant p-5">
          <div class="flex items-start gap-4">
            <ClipboardList class="mt-1 h-5 w-5 shrink-0 text-primary" />
            <div class="min-w-0 flex-1">
              <h3 class="text-lg font-semibold text-on-surface">Consultation Brief</h3>
              <div class="mt-4 grid gap-4">
                <label class="block text-sm font-medium text-on-surface">
                  Brief kebutuhan
                  <textarea
                    v-model="form.brief"
                    rows="5"
                    :disabled="!canEdit || isSaving"
                    class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface disabled:opacity-60"></textarea>
                </label>

                <label class="block text-sm font-medium text-on-surface">
                  Goals sesi
                  <textarea
                    v-model="form.goals"
                    rows="4"
                    :disabled="!canEdit || isSaving"
                    placeholder="Contoh: mendapatkan prioritas strategi, validasi keputusan, atau rencana eksekusi."
                    class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
                </label>

                <label class="block text-sm font-medium text-on-surface">
                  Konteks
                  <textarea
                    v-model="form.context"
                    rows="4"
                    :disabled="!canEdit || isSaving"
                    placeholder="Ceritakan background, kondisi saat ini, dan hal yang sudah dicoba."
                    class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
                </label>

                <label class="block text-sm font-medium text-on-surface">
                  Pertanyaan untuk expert
                  <textarea
                    v-model="form.questions_for_expert"
                    rows="4"
                    :disabled="!canEdit || isSaving"
                    placeholder="Tulis pertanyaan spesifik yang ingin dijawab saat konsultasi."
                    class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
                </label>

                <label class="block text-sm font-medium text-on-surface">
                  Constraints
                  <textarea
                    v-model="form.constraints"
                    rows="3"
                    :disabled="!canEdit || isSaving"
                    placeholder="Contoh: budget, timeline, tools, regulasi, atau batasan keputusan."
                    class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"></textarea>
                </label>
              </div>
            </div>
          </div>
        </article>

        <article class="rounded-lg border border-outline-variant p-5">
          <div class="flex items-start gap-4">
            <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
            <div class="min-w-0 flex-1">
              <h3 class="text-lg font-semibold text-on-surface">Meeting Checklist</h3>
              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label
                  v-for="item in props.booking.preparation.checklist"
                  :key="item.key"
                  class="flex items-start gap-3 rounded-lg bg-surface-container-low p-3 text-sm font-medium text-on-surface">
                  <input
                    v-model="form.checklist[item.key]"
                    type="checkbox"
                    :disabled="!canEdit || isSaving"
                    class="mt-1 rounded border-outline-variant text-primary focus:ring-primary disabled:opacity-60" />
                  <span>{{ item.label }}</span>
                </label>
              </div>
            </div>
          </div>
        </article>

        <div
          v-if="successMessage || errorMessage"
          class="rounded-lg px-4 py-3 text-sm font-medium"
          :class="successMessage ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
          {{ successMessage ?? errorMessage }}
        </div>

        <div
          v-if="canEdit"
          class="flex flex-wrap gap-3">
          <button
            type="submit"
            :disabled="isSaving"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant px-5 py-2 text-sm font-semibold text-on-surface-variant disabled:cursor-not-allowed disabled:opacity-60">
            <LoaderCircle
              v-if="isSaving"
              class="h-4 w-4 animate-spin" />
            Simpan draft
          </button>
          <button
            type="button"
            :disabled="isSaving"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45"
            @click="savePreparation(true)">
            <CheckCircle2 class="h-5 w-5" />
            Submit preparation
          </button>
        </div>
      </form>

      <aside class="space-y-5">
        <article class="rounded-lg border border-outline-variant p-5">
          <div class="flex items-start gap-4">
            <UploadCloud class="mt-1 h-5 w-5 shrink-0 text-primary" />
            <div class="min-w-0 flex-1">
              <h3 class="text-lg font-semibold text-on-surface">Dokumen Pendukung</h3>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                PDF, Office, atau gambar. Maksimal 5 dokumen, 10 MB per file.
              </p>

              <input
                ref="fileInput"
                type="file"
                class="hidden"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                @change="uploadDocument" />

              <button
                v-if="canEdit"
                type="button"
                :disabled="isUploading || props.booking.preparation.documents.length >= 5"
                class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-dashed border-outline-variant bg-surface-container-low px-4 py-3 text-sm font-semibold text-on-surface disabled:cursor-not-allowed disabled:opacity-60"
                @click="fileInput?.click()">
                <LoaderCircle
                  v-if="isUploading"
                  class="h-4 w-4 animate-spin" />
                <UploadCloud
                  v-else
                  class="h-5 w-5" />
                Upload dokumen
              </button>
            </div>
          </div>
        </article>

        <article class="rounded-lg bg-surface-container-low p-5">
          <h3 class="font-semibold text-on-surface">Daftar dokumen</h3>
          <div
            v-if="props.booking.preparation.documents.length > 0"
            class="mt-4 space-y-3">
            <div
              v-for="document in props.booking.preparation.documents"
              :key="document.id"
              class="rounded-lg bg-surface-container-lowest p-3">
              <div class="flex items-start gap-3">
                <FileText class="mt-1 h-5 w-5 shrink-0 text-primary" />
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-semibold text-on-surface">
                    {{ document.name }}
                  </p>
                  <p class="mt-1 text-xs font-medium text-on-surface-variant">
                    {{ document.sizeLabel }}<span v-if="document.createdAtLabel"> • {{ document.createdAtLabel }}</span>
                  </p>
                </div>
              </div>
              <div class="mt-3 flex gap-2">
                <a
                  :href="document.downloadUrl"
                  class="inline-flex min-h-9 flex-1 items-center justify-center gap-2 rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface-variant">
                  <Download class="h-4 w-4" />
                  Download
                </a>
                <button
                  v-if="canEdit"
                  type="button"
                  :disabled="deletingDocumentId !== null"
                  class="inline-flex min-h-9 items-center justify-center rounded-lg bg-error-container px-3 py-2 text-error disabled:cursor-not-allowed disabled:opacity-60"
                  @click="deleteDocument(document.id)">
                  <LoaderCircle
                    v-if="deletingDocumentId === document.id"
                    class="h-4 w-4 animate-spin" />
                  <Trash2
                    v-else
                    class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>
          <p
            v-else
            class="mt-4 rounded-lg bg-surface-container-lowest px-4 py-3 text-sm text-on-surface-variant">
            Belum ada dokumen preparation.
          </p>
        </article>
      </aside>
    </div>
  </section>
</template>
