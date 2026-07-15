<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, reactive, ref, watch } from "vue";
import type { Component } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import {
  CheckCircle2,
  ClipboardList,
  CreditCard,
  Download,
  FileArchive,
  FileImage,
  FileSpreadsheet,
  FileText,
  FileType,
  LoaderCircle,
  Trash2,
  UploadCloud,
  XCircle,
} from "lucide-vue-next";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import type { BookingShow } from "@/types";

const RichTextEditor = defineAsyncComponent(
  () => import("@/Components/Shared/RichTextEditor.vue"),
);

const props = defineProps<{
  booking: BookingShow;
  noteText: string;
  isSubmittingWorkflow?: boolean;
  expertActionSuccess?: string | null;
  expertActionError?: string | null;
}>();

const emit = defineEmits<{
  submitted: [message: string];
  "approve-booking": [];
  "reject-booking": [reason: string];
}>();

type PreparationForm = {
  brief: string;
  goals: string;
  context: string;
  questions_for_expert: string;
  constraints: string;
  checklist: Record<string, boolean>;
};

type PreparationDocument = BookingShow["preparation"]["documents"][number];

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
const isBriefEditorOpen = ref<boolean>(false);
const isDraggingDocument = ref<boolean>(false);
const uploadProgress = ref<number | null>(null);
const pendingDeleteDocument = ref<PreparationDocument | null>(null);
const isRejectingBooking = ref<boolean>(false);
const rejectReason = ref<string>("");

const canEdit = computed<boolean>(() => props.booking.canEditPreparation);
const isPreparationSubmitted = computed<boolean>(() => props.booking.preparation.submittedAt !== null);
const canModifyPreparation = computed<boolean>(() => canEdit.value && !isPreparationSubmitted.value);
const shouldShowReadablePreparation = computed<boolean>(() => isPreparationSubmitted.value || !canEdit.value);
const isViewerUser = computed<boolean>(() => props.booking.viewerRole === "user");
const usesClientNeedsCopy = computed<boolean>(() => !isViewerUser.value);
const canDecideBooking = computed<boolean>(() => (
  props.booking.viewerRole === "expert" &&
  (props.booking.canApproveBooking || props.booking.canRejectBooking)
));
const preparationEyebrow = computed<string>(() => (
  usesClientNeedsCopy.value ? "Kebutuhan Klien" : "Preparation"
));
const preparationTitle = computed<string>(() => (
  usesClientNeedsCopy.value ? "Kebutuhan Klien" : "Persiapan Sesi"
));
const preparationDescription = computed<string>(() => (
  usesClientNeedsCopy.value
    ? "Tinjau brief, konteks, pertanyaan, checklist, dan dokumen yang dikirim klien sebelum sesi."
    : "Lengkapi brief, konteks, pertanyaan, checklist, dan dokumen sebelum sesi."
));
const preparationProgressLabel = computed<string>(() => (
  usesClientNeedsCopy.value ? "Progress kebutuhan klien" : "Progress preparation"
));
const preparationProgressHelper = computed<string>(() => {
  if (props.booking.preparation.submittedAtLabel) {
    return `Submitted ${props.booking.preparation.submittedAtLabel}`;
  }

  return usesClientNeedsCopy.value
    ? "Klien belum mengirim kebutuhan final untuk expert."
    : "Simpan draft kapan saja, lalu submit saat siap dibaca expert.";
});
const preparationLockMessage = computed<string>(() => {
  if (!isViewerUser.value) {
    return "Kebutuhan klien ditampilkan dalam mode read-only.";
  }

  if (isPreparationSubmitted.value) {
    return "Preparation sudah dikirim ke expert dan ditampilkan dalam mode read-only.";
  }

  if (props.booking.transaction?.paymentStatus !== "paid") {
    return "Preparation akan terbuka setelah pembayaran berhasil.";
  }

  return "Preparation tersedia dalam mode read-only untuk booking ini.";
});
const readablePreparationTitle = computed<string>(() => (
  usesClientNeedsCopy.value ? "Kebutuhan klien yang dikirim" : "Preparation yang dikirim"
));
const readablePreparationDescription = computed<string>(() => (
  usesClientNeedsCopy.value
    ? "Gunakan brief, tujuan, konteks, pertanyaan, dan batasan ini untuk memahami kebutuhan klien sebelum sesi."
    : "Format ini dibuat untuk dibaca ulang sebelum sesi, baik oleh Anda maupun expert."
));
const readableChecklistTitle = computed<string>(() => (
  usesClientNeedsCopy.value ? "Kesiapan Klien" : "Kesiapan Sebelum Sesi"
));
const readableChecklistDescription = computed<string>(() => (
  usesClientNeedsCopy.value
    ? "Ringkasan item yang ditandai klien agar expert memahami konteks dan kesiapan sesi."
    : "Ringkasan kesiapan praktis yang akan membantu sesi berjalan fokus."
));
const supportDocumentTitle = computed<string>(() => (
  usesClientNeedsCopy.value ? "Dokumen dari Klien" : "Dokumen Pendukung"
));
const supportDocumentDescription = computed<string>(() => (
  usesClientNeedsCopy.value
    ? "Dokumen, gambar, atau data pendukung yang dikirim klien untuk konteks sesi."
    : "PDF, Office, atau gambar. Maksimal 5 dokumen, 10 MB per file."
));
const lockedDocumentMessage = computed<string>(() => (
  usesClientNeedsCopy.value
    ? "Dokumen pendukung dikunci bersama kebutuhan klien yang dikirim."
    : "Dokumen sudah dikunci bersama preparation yang dikirim."
));
const rejectReasonIsValid = computed<boolean>(() => rejectReason.value.trim().length >= 10);
const progressPercent = computed<number>(() => {
  if (props.booking.preparationProgress.total === 0) {
    return 0;
  }

  return Math.round(
    (props.booking.preparationProgress.completed / props.booking.preparationProgress.total) * 100,
  );
});
const richTextToPlainText = (value: string): string => {
  if (typeof document === "undefined") {
    return value.replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
  }

  const element = document.createElement("div");
  element.innerHTML = value;

  return (element.textContent ?? "").replace(/\s+/g, " ").trim();
};

const briefPreview = computed<string>(() => (
  richTextToPlainText(form.brief) || "Belum ada brief kebutuhan."
));
const preparationSections = computed<Array<{ label: string; value: string }>>(() => [
  { label: "Goals sesi", value: form.goals },
  { label: "Konteks", value: form.context },
  { label: "Pertanyaan untuk expert", value: form.questions_for_expert },
  { label: "Constraints", value: form.constraints },
]);
const filledPreparationSectionCount = computed<number>(() => (
  preparationSections.value.filter(section => richTextToPlainText(section.value) !== "").length
));
const checklistCompletedCount = computed<number>(() => (
  props.booking.preparation.checklist.filter(item => form.checklist[item.key]).length
));
const checklistProgressPercent = computed<number>(() => {
  if (props.booking.preparation.checklist.length === 0) {
    return 0;
  }

  return Math.round((checklistCompletedCount.value / props.booking.preparation.checklist.length) * 100);
});
const documentLimitReached = computed<boolean>(() => props.booking.preparation.documents.length >= 5);
const canUploadDocuments = computed<boolean>(() => canModifyPreparation.value && !documentLimitReached.value);
const readablePreparationSections = computed<Array<{ label: string; value: string; fallback: string }>>(() => [
  {
    label: "Brief kebutuhan",
    value: form.brief,
    fallback: "Belum ada brief kebutuhan yang dikirim.",
  },
  {
    label: "Goals sesi",
    value: form.goals,
    fallback: "Goals sesi belum diisi.",
  },
  {
    label: "Konteks",
    value: form.context,
    fallback: "Konteks belum diisi.",
  },
  {
    label: "Pertanyaan untuk expert",
    value: form.questions_for_expert,
    fallback: "Pertanyaan untuk expert belum diisi.",
  },
  {
    label: "Constraints",
    value: form.constraints,
    fallback: "Constraints belum diisi.",
  },
]);

const checklistHelperText: Record<string, string> = {
  brief_reviewed: "Pastikan brief, tujuan, dan batasan sesi sudah cukup jelas untuk dibaca expert.",
  questions_ready: "Tuliskan pertanyaan prioritas agar sesi tidak habis untuk menggali hal dasar.",
  documents_attached: "Upload dokumen, screenshot, atau data pendukung jika ada konteks yang perlu dilihat.",
  schedule_confirmed: "Cek kembali tanggal, jam, dan zona waktu agar tidak ada miskomunikasi jadwal.",
  meeting_ready: "Pastikan koneksi, audio, kamera, dan tempat meeting sudah siap sebelum sesi mulai.",
};

const checklistHelper = (key: string): string => (
  checklistHelperText[key] ?? "Pastikan item ini sudah siap sebelum sesi dimulai."
);

const documentIcon = (document: PreparationDocument): Component => {
  const mimeType = document.mimeType ?? "";
  const extension = document.name.split(".").pop()?.toLowerCase() ?? "";

  if (mimeType.startsWith("image/") || ["jpg", "jpeg", "png", "webp"].includes(extension)) {
    return FileImage;
  }

  if (
    mimeType.includes("spreadsheet") ||
    mimeType.includes("excel") ||
    ["xls", "xlsx", "csv"].includes(extension)
  ) {
    return FileSpreadsheet;
  }

  if (["zip", "rar", "7z"].includes(extension)) {
    return FileArchive;
  }

  if (mimeType.includes("pdf") || ["pdf", "doc", "docx", "ppt", "pptx"].includes(extension)) {
    return FileText;
  }

  return FileType;
};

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

const openBriefEditor = (): void => {
  isBriefEditorOpen.value = true;
};

const closeBriefEditor = (): void => {
  if (isSaving.value) {
    return;
  }

  isBriefEditorOpen.value = false;
};

const savePreparation = async (submitted = false): Promise<void> => {
  if (!canModifyPreparation.value || isSaving.value) {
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
    if (submitted) {
      emit("submitted", successMessage.value);
      isBriefEditorOpen.value = false;
    }
    reloadBooking();
  } catch (error) {
    errorMessage.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan preparation."
      : "Gagal menyimpan preparation.";
  } finally {
    isSaving.value = false;
  }
};

const uploadSelectedDocument = async (file: File | null): Promise<void> => {
  if (!canUploadDocuments.value || isUploading.value || !file) {
    return;
  }

  isUploading.value = true;
  uploadProgress.value = 0;
  successMessage.value = null;
  errorMessage.value = null;

  const payload = new FormData();
  payload.append("file", file);

  try {
    await axios.post(
      route("bookings.preparation-documents.store", { appointment: props.booking.id }),
      payload,
      {
        headers: { "Content-Type": "multipart/form-data" },
        onUploadProgress: (progressEvent) => {
          if (!progressEvent.total) {
            uploadProgress.value = null;
            return;
          }

          uploadProgress.value = Math.round((progressEvent.loaded / progressEvent.total) * 100);
        },
      },
    );
    successMessage.value = "Dokumen preparation berhasil diupload.";
    reloadBooking();
  } catch (error) {
    errorMessage.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal upload dokumen."
      : "Gagal upload dokumen.";
  } finally {
    isUploading.value = false;
    uploadProgress.value = null;
  }
};

const uploadDocument = async (event: Event): Promise<void> => {
  const target = event.target as HTMLInputElement;
  await uploadSelectedDocument(target.files?.[0] ?? null);
  target.value = "";
};

const handleDocumentDrop = async (event: DragEvent): Promise<void> => {
  isDraggingDocument.value = false;
  await uploadSelectedDocument(event.dataTransfer?.files?.[0] ?? null);
};

const requestDeleteDocument = (document: PreparationDocument): void => {
  if (!canModifyPreparation.value || deletingDocumentId.value !== null) {
    return;
  }

  pendingDeleteDocument.value = document;
};

const closeDeleteDocumentConfirm = (): void => {
  if (deletingDocumentId.value !== null) {
    return;
  }

  pendingDeleteDocument.value = null;
};

const deleteDocument = async (documentId: number): Promise<void> => {
  if (!canModifyPreparation.value || deletingDocumentId.value !== null) {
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

const confirmDeleteDocument = async (): Promise<void> => {
  if (!pendingDeleteDocument.value) {
    return;
  }

  await deleteDocument(pendingDeleteDocument.value.id);
  pendingDeleteDocument.value = null;
};

const confirmBooking = (): void => {
  if (!props.booking.canApproveBooking || props.isSubmittingWorkflow) {
    return;
  }

  emit("approve-booking");
};

const toggleRejectBooking = (): void => {
  if (!props.booking.canRejectBooking || props.isSubmittingWorkflow) {
    return;
  }

  isRejectingBooking.value = !isRejectingBooking.value;
};

const submitRejectBooking = (): void => {
  if (!props.booking.canRejectBooking || props.isSubmittingWorkflow || !rejectReasonIsValid.value) {
    return;
  }

  emit("reject-booking", rejectReason.value.trim());
};

watch(
  () => isBriefEditorOpen.value,
  (isOpen) => {
    if (typeof document === "undefined") {
      return;
    }

    document.body.style.overflow = isOpen ? "hidden" : "";
  },
);

onBeforeUnmount(() => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <div class="border-b border-outline-variant bg-surface-container-low px-5 py-5 sm:px-6">
      <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
        <div class="max-w-2xl">
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            {{ preparationEyebrow }}
          </p>
          <h2 class="mt-1 text-xl font-bold tracking-normal text-on-surface sm:text-2xl">
            {{ preparationTitle }}
          </h2>
          <p class="mt-2 text-sm leading-6 text-on-surface-variant">
            {{ preparationDescription }}
          </p>
        </div>

        <div
          v-if="canDecideBooking"
          class="w-full lg:max-w-md">
          <div
            v-if="props.expertActionSuccess || props.expertActionError"
            class="mb-3 rounded-lg px-3 py-2 text-xs font-medium"
            :class="props.expertActionSuccess ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
            {{ props.expertActionSuccess ?? props.expertActionError }}
          </div>

          <div class="grid gap-2 sm:grid-cols-2">
            <button
              v-if="props.booking.canRejectBooking"
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="order-2 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-error/35 bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-error transition-colors hover:bg-error-container/30 disabled:cursor-not-allowed disabled:opacity-60 sm:order-1"
              @click="toggleRejectBooking">
              <XCircle class="h-4 w-4" />
              {{ isRejectingBooking ? "Batal tolak" : "Tolak booking" }}
            </button>

            <button
              v-if="props.booking.canApproveBooking"
              type="button"
              :disabled="props.isSubmittingWorkflow"
              class="order-1 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45 sm:order-2"
              @click="confirmBooking">
              <LoaderCircle
                v-if="props.isSubmittingWorkflow"
                class="h-4 w-4 animate-spin" />
              <CheckCircle2
                v-else
                class="h-4 w-4" />
              Konfirmasi Booking
            </button>
          </div>

          <form
            v-if="isRejectingBooking"
            class="mt-4 rounded-lg border border-error/25 bg-error-container/15 p-3"
            @submit.prevent="submitRejectBooking">
            <label class="block text-sm font-medium text-on-error-container">
              Alasan penolakan
              <textarea
                v-model="rejectReason"
                required
                minlength="10"
                rows="3"
                :disabled="props.isSubmittingWorkflow"
                class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant disabled:opacity-60"
                placeholder="Jelaskan alasan penolakan booking."></textarea>
            </label>
            <button
              type="submit"
              :disabled="props.isSubmittingWorkflow || !rejectReasonIsValid"
              class="mt-3 inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-error px-4 py-2 text-sm font-semibold text-on-error disabled:cursor-not-allowed disabled:opacity-60">
              Kirim penolakan
            </button>
          </form>
        </div>

        <div
          v-else
          class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest p-4 lg:max-w-sm">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-on-surface">{{ preparationProgressLabel }}</p>
              <p class="mt-0.5 text-xs text-on-surface-variant">
                {{ progressPercent }}% selesai
              </p>
            </div>
            <span class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
              {{ props.booking.preparationProgress.completed }}/{{ props.booking.preparationProgress.total }}
            </span>
          </div>
          <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-container-high">
            <div
              class="h-full rounded-full bg-primary transition-[width]"
              :style="{ width: `${progressPercent}%` }"></div>
          </div>
          <p
            v-if="props.booking.preparation.submittedAtLabel"
            class="mt-3 text-xs font-medium text-success">
            {{ preparationProgressHelper }}
          </p>
          <p
            v-else
            class="mt-3 text-xs text-on-surface-variant">
            {{ preparationProgressHelper }}
          </p>
        </div>
      </div>
    </div>

    <p
      v-if="shouldShowReadablePreparation"
      class="mx-5 mt-5 flex flex-col gap-3 rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface-variant sm:mx-6 sm:flex-row sm:items-center sm:justify-between">
      <span class="font-medium">{{ preparationLockMessage }}</span>
      <a
        v-if="props.booking.canContinuePayment"
        :href="route('bookings.checkout', { appointment: props.booking.id })"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary">
        <CreditCard class="h-4 w-4" />
        Lanjutkan pembayaran
      </a>
    </p>

    <div class="grid gap-6 px-5 py-5 sm:px-6 sm:py-6 xl:grid-cols-[minmax(0,1fr)_360px]">
      <form
        class="space-y-4"
        @submit.prevent="savePreparation(false)">
        <!-- Pre-Consultation Questionnaire Answers -->
        <article
          v-if="props.booking.preConsultationAnswers && Object.keys(props.booking.preConsultationAnswers).length > 0"
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <ClipboardList class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div>
                <h3 class="text-base font-bold text-on-surface">Jawaban Kuesioner Pra-Konsultasi</h3>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                  Informasi pra-konsultasi awal yang diisi klien saat booking sesi ini.
                </p>
              </div>

              <div class="mt-5 space-y-4">
                <section
                  v-for="(answer, question) in props.booking.preConsultationAnswers"
                  :key="question"
                  class="rounded-lg border border-outline-variant bg-surface-container-low px-4 py-4">
                  <h4 class="text-sm font-semibold text-on-surface">
                    {{ question }}
                  </h4>
                  <p class="mt-2 text-sm leading-6 text-on-surface whitespace-pre-line">
                    {{ answer || "-" }}
                  </p>
                </section>
              </div>
            </div>
          </div>
        </article>
        <article
          v-if="shouldShowReadablePreparation"
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <ClipboardList class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="text-base font-bold text-on-surface">
                    {{ readablePreparationTitle }}
                  </h3>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    {{ readablePreparationDescription }}
                  </p>
                </div>
                <span
                  v-if="props.booking.preparation.submittedAtLabel"
                  class="inline-flex shrink-0 rounded-full bg-success-container px-3 py-1 text-xs font-semibold text-on-success-container">
                  Submitted {{ props.booking.preparation.submittedAtLabel }}
                </span>
              </div>

              <div class="mt-5 space-y-4">
                <section
                  v-for="section in readablePreparationSections"
                  :key="section.label"
                  class="rounded-lg border border-outline-variant bg-surface-container-low px-4 py-4">
                  <h4 class="text-sm font-semibold text-on-surface">
                    {{ section.label }}
                  </h4>
                  <div
                    v-if="richTextToPlainText(section.value)"
                    class="preparation-rich-document mt-2 text-sm leading-7 text-on-surface"
                    v-html="section.value"></div>
                  <p
                    v-else
                    class="mt-2 text-sm leading-6 text-on-surface-variant">
                    {{ section.fallback }}
                  </p>
                </section>
              </div>
            </div>
          </div>
        </article>

        <article
          v-else
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <ClipboardList class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="text-base font-bold text-on-surface">Consultation Brief</h3>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    Ringkasan kebutuhan, tujuan, konteks, pertanyaan, dan batasan sesi.
                  </p>
                </div>

                <button
                  type="button"
                  :disabled="!canModifyPreparation || isSaving"
                  class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="openBriefEditor">
                  {{ form.brief.trim() ? "Edit Brief" : "Tambah Brief" }}
                </button>
              </div>

              <div class="mt-5 rounded-lg border border-outline-variant bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Brief kebutuhan
                </p>
                <div
                  v-if="richTextToPlainText(form.brief)"
                  class="preparation-rich-preview mt-2 line-clamp-4 text-sm leading-6 text-on-surface"
                  v-html="form.brief"></div>
                <p
                  v-else
                  class="mt-2 text-sm leading-6 text-on-surface-variant">
                  {{ briefPreview }}
                </p>
              </div>

              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div
                  v-for="section in preparationSections"
                  :key="section.label"
                  class="rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5">
                  <p class="text-xs font-medium text-on-surface-variant">
                    {{ section.label }}
                  </p>
                  <p
                    class="mt-1 truncate text-sm font-semibold"
                    :class="richTextToPlainText(section.value) ? 'text-on-surface' : 'text-on-surface-variant'">
                    {{ richTextToPlainText(section.value) || "Belum diisi" }}
                  </p>
                </div>
              </div>

              <div class="mt-4 flex flex-wrap gap-2">
                <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                  {{ filledPreparationSectionCount }}/4 section terisi
                </span>
                <span
                  v-if="props.booking.preparation.updatedAtLabel"
                  class="rounded-full bg-surface-container px-3 py-1 text-xs font-medium text-on-surface-variant">
                  Updated {{ props.booking.preparation.updatedAtLabel }}
                </span>
              </div>
            </div>
          </div>
        </article>

        <article
          v-if="shouldShowReadablePreparation"
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex items-start gap-3 sm:gap-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-success/10 text-success">
              <CheckCircle2 class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="text-base font-bold text-on-surface">{{ readableChecklistTitle }}</h3>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    {{ readableChecklistDescription }}
                  </p>
                </div>
                <span class="inline-flex shrink-0 rounded-full bg-success/10 px-3 py-1 text-xs font-semibold text-success">
                  {{ checklistCompletedCount }}/{{ props.booking.preparation.checklist.length }} siap
                </span>
              </div>

              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div
                  v-for="item in props.booking.preparation.checklist"
                  :key="item.key"
                  class="rounded-lg border px-3 py-3"
                  :class="
                    form.checklist[item.key]
                      ? 'border-primary/25 bg-primary/5'
                      : 'border-outline-variant bg-surface-container-low'
                  ">
                  <div class="flex items-start gap-3">
                    <CheckCircle2
                      class="mt-0.5 h-4 w-4 shrink-0"
                      :class="form.checklist[item.key] ? 'text-success' : 'text-on-surface-variant'" />
                    <div>
                      <p
                        class="text-sm font-semibold"
                        :class="form.checklist[item.key] ? 'text-on-surface' : 'text-on-surface-variant'">
                        {{ item.label }}
                      </p>
                      <p class="mt-1 text-xs leading-5 text-on-surface-variant">
                        {{ checklistHelper(item.key) }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </article>

        <article
          v-else
          class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex items-start gap-3 sm:gap-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-success/10 text-success">
              <CheckCircle2 class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="text-base font-bold text-on-surface">Kesiapan Sebelum Sesi</h3>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    Checklist ini memastikan hal praktis sudah siap sebelum meeting dimulai.
                  </p>
                </div>
                <div class="shrink-0 rounded-full bg-success/10 px-3 py-1 text-xs font-semibold text-success">
                  {{ checklistCompletedCount }}/{{ props.booking.preparation.checklist.length }} siap
                </div>
              </div>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                {{ checklistProgressPercent }}% readiness. Lengkapi yang relevan agar sesi bisa langsung masuk ke inti masalah.
              </p>
              <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-container-high">
                <div
                  class="h-full rounded-full bg-success transition-[width]"
                  :style="{ width: `${checklistProgressPercent}%` }"></div>
              </div>
              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label
                  v-for="item in props.booking.preparation.checklist"
                  :key="item.key"
                  class="flex items-start gap-3 rounded-lg border p-3 text-sm font-medium transition-colors"
                  :class="
                    form.checklist[item.key]
                      ? 'border-primary/25 bg-primary/5 text-on-surface'
                      : 'border-outline-variant bg-surface-container-low text-on-surface hover:border-primary/40'
                  ">
                  <input
                    v-model="form.checklist[item.key]"
                    type="checkbox"
                    :disabled="!canModifyPreparation || isSaving"
                    class="mt-1 rounded border-outline-variant text-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60" />
                  <span>
                    <span class="block leading-5">{{ item.label }}</span>
                    <span class="mt-1 block text-xs font-normal leading-5 text-on-surface-variant">
                      {{ checklistHelper(item.key) }}
                    </span>
                  </span>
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
          v-if="canModifyPreparation"
          class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
          <button
            type="submit"
            :disabled="isSaving"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary disabled:cursor-not-allowed disabled:opacity-60">
            <LoaderCircle
              v-if="isSaving"
              class="h-4 w-4 animate-spin" />
            Simpan draft
          </button>
          <button
            type="button"
            :disabled="isSaving"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
            @click="savePreparation(true)">
            <CheckCircle2 class="h-5 w-5" />
            Submit preparation
          </button>
        </div>
      </form>

      <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
        <article class="rounded-lg border border-outline-variant bg-surface-container-lowest p-4 sm:p-5">
          <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <UploadCloud class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <h3 class="text-base font-bold text-on-surface">{{ supportDocumentTitle }}</h3>
                  <p class="mt-1 text-xs font-medium text-on-surface-variant">
                    {{ props.booking.preparation.documents.length }}/5 dokumen
                  </p>
                </div>
              </div>
              <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                {{ supportDocumentDescription }}
              </p>

              <input
                ref="fileInput"
                type="file"
                class="hidden"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                @change="uploadDocument" />

              <div
                v-if="canModifyPreparation"
                class="mt-4 rounded-lg border border-dashed p-4 text-center transition-colors"
                :class="
                  isDraggingDocument
                    ? 'border-primary bg-primary/5'
                    : 'border-outline-variant bg-surface-container-low'
                "
                @dragenter.prevent="isDraggingDocument = canUploadDocuments"
                @dragover.prevent="isDraggingDocument = canUploadDocuments"
                @dragleave.prevent="isDraggingDocument = false"
                @drop.prevent="handleDocumentDrop">
                <button
                  type="button"
                  :disabled="isUploading || !canUploadDocuments"
                  class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="fileInput?.click()">
                  <LoaderCircle
                    v-if="isUploading"
                    class="h-4 w-4 animate-spin" />
                  <UploadCloud
                    v-else
                    class="h-5 w-5" />
                  {{ documentLimitReached ? "Batas dokumen tercapai" : "Pilih dokumen" }}
                </button>

                <p class="mt-2 text-xs leading-5 text-on-surface-variant">
                  Drag-and-drop file ke area ini, atau pilih dari perangkat Anda.
                </p>

                <div
                  v-if="isUploading"
                  class="mt-3 text-left">
                  <div class="flex items-center justify-between text-xs font-medium text-on-surface-variant">
                    <span>Mengupload dokumen...</span>
                    <span v-if="uploadProgress !== null">{{ uploadProgress }}%</span>
                  </div>
                  <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-container-high">
                    <div
                      class="h-full rounded-full bg-primary transition-[width]"
                      :style="{ width: `${uploadProgress ?? 35}%` }"></div>
                  </div>
                </div>
              </div>

              <p
                v-else-if="isPreparationSubmitted"
                class="mt-4 rounded-lg bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface-variant">
                {{ lockedDocumentMessage }}
              </p>

              <button
                v-else-if="canEdit"
                type="button"
                :disabled="true"
                class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-dashed border-outline-variant bg-surface-container-low px-4 py-3 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                aria-disabled="true">
                Upload dokumen tidak tersedia
              </button>
            </div>
          </div>
        </article>

        <article class="rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:p-5">
          <h3 class="text-sm font-semibold uppercase tracking-wider text-on-surface-variant">
            Daftar dokumen
          </h3>
          <div
            v-if="props.booking.preparation.documents.length > 0"
            class="mt-4 space-y-3">
            <div
              v-for="document in props.booking.preparation.documents"
              :key="document.id"
              class="rounded-lg border border-outline-variant bg-surface-container-lowest p-3">
              <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <component
                    :is="documentIcon(document)"
                    class="h-4 w-4" />
                </span>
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
                  class="inline-flex min-h-9 flex-1 items-center justify-center gap-2 rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary">
                  <Download class="h-4 w-4" />
                  Download
                </a>
                <button
                  v-if="canModifyPreparation"
                  type="button"
                  :disabled="deletingDocumentId !== null"
                  class="inline-flex min-h-9 items-center justify-center rounded-lg bg-error-container px-3 py-2 text-error transition-colors hover:bg-error-container/80 disabled:cursor-not-allowed disabled:opacity-60"
                  @click="requestDeleteDocument(document)">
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
            class="mt-4 rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest px-4 py-6 text-center">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
              <FileText class="h-5 w-5" />
            </span>
            <span class="mt-3 block text-sm font-semibold text-on-surface">
              Belum ada dokumen pendukung
            </span>
            <span class="mt-1 block text-xs leading-5 text-on-surface-variant">
              Tambahkan proposal, screenshot, data, atau file lain jika perlu konteks tambahan.
            </span>
          </p>
        </article>
      </aside>
    </div>

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="isBriefEditorOpen"
          class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 px-4 py-4 backdrop-blur-sm lg:items-center lg:py-6"
          role="presentation"
          @click.self="closeBriefEditor">
          <Transition
            appear
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-4 opacity-0 lg:scale-95"
            enter-to-class="translate-y-0 opacity-100 lg:scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-y-0 opacity-100 lg:scale-100"
            leave-to-class="translate-y-4 opacity-0 lg:scale-95">
            <section
              class="flex max-h-[92dvh] w-full max-w-4xl flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
              role="dialog"
              aria-modal="true"
              aria-labelledby="preparation-brief-editor-title">
              <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
                <div class="min-w-0">
                  <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                    Preparation Brief
                  </p>
                  <h2
                    id="preparation-brief-editor-title"
                    class="mt-1 text-lg font-bold text-on-surface">
                    Edit brief konsultasi
                  </h2>
                  <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                    Susun informasi utama agar expert bisa membaca konteks sebelum sesi.
                  </p>
                </div>

                <button
                  type="button"
                  :disabled="isSaving"
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                  aria-label="Tutup editor brief"
                  @click="closeBriefEditor">
                  ×
                </button>
              </header>

              <form
                class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6"
                @submit.prevent="savePreparation(false)">
                <div class="grid gap-5">
                  <label class="block">
                    <span class="text-sm font-semibold text-on-surface">Brief kebutuhan</span>
                    <RichTextEditor
                      v-model="form.brief"
                      class="mt-2"
                      :disabled="!canModifyPreparation || isSaving"
                      placeholder="Jelaskan kebutuhan utama yang ingin dibahas bersama expert."
                      :character-limit="2000" />
                  </label>

                  <div class="grid gap-5 lg:grid-cols-2">
                    <label class="block">
                      <span class="text-sm font-semibold text-on-surface">Goals sesi</span>
                      <RichTextEditor
                        v-model="form.goals"
                        class="mt-2"
                        :disabled="!canModifyPreparation || isSaving"
                        placeholder="Contoh: mendapatkan prioritas strategi, validasi keputusan, atau rencana eksekusi."
                        :character-limit="2000" />
                    </label>

                    <label class="block">
                      <span class="text-sm font-semibold text-on-surface">Konteks</span>
                      <RichTextEditor
                        v-model="form.context"
                        class="mt-2"
                        :disabled="!canModifyPreparation || isSaving"
                        placeholder="Ceritakan background, kondisi saat ini, dan hal yang sudah dicoba."
                        :character-limit="2000" />
                    </label>

                    <label class="block">
                      <span class="text-sm font-semibold text-on-surface">Pertanyaan untuk expert</span>
                      <RichTextEditor
                        v-model="form.questions_for_expert"
                        class="mt-2"
                        :disabled="!canModifyPreparation || isSaving"
                        placeholder="Tulis pertanyaan spesifik yang ingin dijawab saat konsultasi."
                        :character-limit="2000" />
                    </label>

                    <label class="block">
                      <span class="text-sm font-semibold text-on-surface">Constraints</span>
                      <RichTextEditor
                        v-model="form.constraints"
                        class="mt-2"
                        :disabled="!canModifyPreparation || isSaving"
                        placeholder="Contoh: budget, timeline, tools, regulasi, atau batasan keputusan."
                        :character-limit="2000" />
                    </label>
                  </div>
                </div>
              </form>

              <footer class="flex shrink-0 flex-col-reverse gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button
                  type="button"
                  :disabled="isSaving"
                  class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="closeBriefEditor">
                  Tutup
                </button>

                <button
                  type="button"
                  :disabled="isSaving || !canModifyPreparation"
                  class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                  @click="savePreparation(false)">
                  <LoaderCircle
                    v-if="isSaving"
                    class="h-4 w-4 animate-spin" />
                  Simpan draft
                </button>

                <button
                  type="button"
                  :disabled="isSaving || !canModifyPreparation"
                  class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
                  @click="savePreparation(true)">
                  <CheckCircle2 class="h-5 w-5" />
                  Submit preparation
                </button>
              </footer>
            </section>
          </Transition>
        </div>
      </Transition>
    </Teleport>

    <ConfirmDialog
      :open="pendingDeleteDocument !== null"
      title="Hapus dokumen?"
      :message="`Dokumen ${pendingDeleteDocument?.name ?? 'ini'} akan dihapus dari preparation. Tindakan ini tidak bisa dibatalkan.`"
      confirm-label="Hapus Dokumen"
      cancel-label="Tetap Simpan"
      variant="danger"
      :loading="deletingDocumentId !== null"
      @close="closeDeleteDocumentConfirm"
      @confirm="confirmDeleteDocument" />
  </section>
</template>

<style scoped>
:deep(.preparation-rich-preview p) {
  margin: 0.25rem 0;
}

:deep(.preparation-rich-preview ul),
:deep(.preparation-rich-preview ol) {
  margin: 0.25rem 0;
  padding-left: 1.25rem;
}

:deep(.preparation-rich-preview ul) {
  list-style: disc;
}

:deep(.preparation-rich-preview ol) {
  list-style: decimal;
}

:deep(.preparation-rich-preview h3),
:deep(.preparation-rich-preview h4) {
  margin: 0.35rem 0;
  font-weight: 700;
}

:deep(.preparation-rich-document p) {
  margin: 0.4rem 0;
}

:deep(.preparation-rich-document ul),
:deep(.preparation-rich-document ol) {
  margin: 0.4rem 0;
  padding-left: 1.25rem;
}

:deep(.preparation-rich-document ul) {
  list-style: disc;
}

:deep(.preparation-rich-document ol) {
  list-style: decimal;
}

:deep(.preparation-rich-document h3),
:deep(.preparation-rich-document h4) {
  margin: 0.6rem 0 0.35rem;
  font-weight: 700;
}
</style>
