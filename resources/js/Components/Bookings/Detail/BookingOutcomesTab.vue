<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import {
  Check,
  CheckCircle2,
  CheckSquare,
  Copy,
  Download,
  ExternalLink,
  FileText,
  MessageSquare,
  Mic,
  Paperclip,
  Pencil,
  RefreshCw,
  Star,
  UploadCloud,
  Video,
  X,
} from "lucide-vue-next";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
}>();

const emit = defineEmits<{
  updated: [];
}>();

const isCompleted = computed<boolean>(() => props.booking.status === "completed");
const hasOutcome = computed<boolean>(() => props.booking.outcome !== null);
const outcome = computed(() => props.booking.outcome);
const review = computed(() => props.booking.outcome?.review ?? null);
const artifacts = computed(() => props.booking.sessionArtifacts);
const actionItems = computed<string[]>(() => outcome.value?.actionItems ?? []);
const isExpertViewer = computed<boolean>(
  () => props.booking.viewerRole === "expert",
);
const isUserViewer = computed<boolean>(
  () => props.booking.viewerRole === "user",
);
const hasExpertContent = computed<boolean>(
  () => hasOutcome.value || artifacts.value !== null,
);
const outcomeMessage = ref<string | null>(null);
const outcomeError = ref<string | null>(null);
const isSavingOutcome = ref<boolean>(false);
const isSavingArtifacts = ref<boolean>(false);
const isUploadingDeliverable = ref<boolean>(false);
const isSavingReview = ref<boolean>(false);
const isReviewModalOpen = ref<boolean>(false);
const isOutcomeEditorOpen = ref<boolean>(false);
const copiedSection = ref<string | null>(null);
const deliverableInput = ref<HTMLInputElement | null>(null);
const pendingDeleteDeliverableId = ref<number | null>(null);

interface ReviewOption {
  rating: number;
  label: string;
  helper: string;
  templates: string[];
}

const reviewOptions: ReviewOption[] = [
  {
    rating: 1,
    label: "Tidak puas",
    helper: "Pengalaman konsultasi jauh dari harapan.",
    templates: [
      "Sesi konsultasi belum menjawab kebutuhan saya.",
      "Penyampaian expert sulit dipahami dan kurang membantu.",
      "Pengalaman konsultasi tidak sesuai dengan yang saya harapkan.",
    ],
  },
  {
    rating: 2,
    label: "Kurang puas",
    helper: "Ada beberapa hal penting yang perlu diperbaiki.",
    templates: [
      "Sesi cukup membantu, tetapi pembahasannya masih kurang mendalam.",
      "Saya mendapatkan beberapa insight, tetapi hasilnya belum sesuai kebutuhan.",
      "Komunikasi berjalan cukup baik, namun solusi yang diberikan masih kurang jelas.",
    ],
  },
  {
    rating: 3,
    label: "Cukup",
    helper: "Sesi berjalan baik dan memenuhi kebutuhan dasar.",
    templates: [
      "Sesi berjalan cukup baik dan saya mendapatkan beberapa insight baru.",
      "Penjelasan expert cukup jelas, meskipun masih ada bagian yang bisa diperdalam.",
      "Konsultasi cukup membantu untuk menentukan langkah berikutnya.",
    ],
  },
  {
    rating: 4,
    label: "Puas",
    helper: "Sesi bermanfaat dan hampir sepenuhnya sesuai harapan.",
    templates: [
      "Expert menjelaskan dengan jelas dan memberikan saran yang relevan.",
      "Sesi sangat membantu saya memahami masalah dan langkah berikutnya.",
      "Diskusi berjalan nyaman, terarah, dan memberikan insight yang berguna.",
    ],
  },
  {
    rating: 5,
    label: "Sangat puas",
    helper: "Pengalaman konsultasi sangat baik dan melebihi harapan.",
    templates: [
      "Sesi sangat bermanfaat, terarah, dan memberikan solusi yang bisa langsung diterapkan.",
      "Expert sangat komunikatif, memahami kebutuhan saya, dan memberikan insight yang mendalam.",
      "Pengalaman konsultasi sangat memuaskan. Saya akan merekomendasikan expert ini.",
    ],
  },
];

const outcomeForm = reactive({
  summary: "",
  recommendations: "",
  action_items: "",
  follow_up_notes: "",
});

const artifactForm = reactive({
  expert_notes: "",
  recording_url: "",
  transcript_url: "",
  ai_notes_status: "" as "" | "processing" | "ready" | "failed",
});

const reviewForm = reactive({
  rating: 0,
  comment: "",
  is_anonymous: false,
});

const SUMMARY_MIN_LENGTH = 10;
const SUMMARY_MAX_LENGTH = 5000;
const RECOMMENDATIONS_MAX_LENGTH = 5000;
const ACTION_ITEM_MAX_COUNT = 20;
const ACTION_ITEM_MAX_LENGTH = 500;
const FOLLOW_UP_MAX_LENGTH = 3000;
const EXPERT_NOTES_MAX_LENGTH = 5000;
const ARTIFACT_URL_MAX_LENGTH = 500;

const actionItemLines = computed<string[]>(() =>
  outcomeForm.action_items
    .split("\n")
    .map(item => item.trim())
    .filter(Boolean),
);
const overlongActionItemIndexes = computed<number[]>(() =>
  actionItemLines.value.reduce<number[]>((indexes, item, index) => {
    if (item.length > ACTION_ITEM_MAX_LENGTH) {
      indexes.push(index + 1);
    }

    return indexes;
  }, []),
);
const summaryError = computed<string | null>(() => {
  const length = outcomeForm.summary.trim().length;

  if (length === 0) {
    return "Summary wajib diisi.";
  }

  if (length < SUMMARY_MIN_LENGTH) {
    return `Summary minimal ${SUMMARY_MIN_LENGTH} karakter.`;
  }

  return null;
});
const actionItemsError = computed<string | null>(() => {
  if (actionItemLines.value.length > ACTION_ITEM_MAX_COUNT) {
    return `Maksimal ${ACTION_ITEM_MAX_COUNT} action item.`;
  }

  if (overlongActionItemIndexes.value.length > 0) {
    return `Item baris ${overlongActionItemIndexes.value.join(", ")} melebihi ${ACTION_ITEM_MAX_LENGTH} karakter.`;
  }

  return null;
});
const validOptionalUrl = (value: string): boolean => {
  if (value.trim() === "") {
    return true;
  }

  try {
    const url = new URL(value);
    return url.protocol === "http:" || url.protocol === "https:";
  } catch {
    return false;
  }
};
const recordingUrlError = computed<string | null>(() =>
  validOptionalUrl(artifactForm.recording_url)
    ? null
    : "Gunakan URL lengkap yang diawali http:// atau https://.",
);
const transcriptUrlError = computed<string | null>(() =>
  validOptionalUrl(artifactForm.transcript_url)
    ? null
    : "Gunakan URL lengkap yang diawali http:// atau https://.",
);
const canSubmitOutcomeForm = computed<boolean>(
  () =>
    summaryError.value === null &&
    actionItemsError.value === null &&
    outcomeForm.recommendations.length <= RECOMMENDATIONS_MAX_LENGTH &&
    outcomeForm.follow_up_notes.length <= FOLLOW_UP_MAX_LENGTH,
);
const canSubmitArtifactForm = computed<boolean>(
  () =>
    artifactForm.expert_notes.length <= EXPERT_NOTES_MAX_LENGTH &&
    artifactForm.recording_url.length <= ARTIFACT_URL_MAX_LENGTH &&
    artifactForm.transcript_url.length <= ARTIFACT_URL_MAX_LENGTH &&
    recordingUrlError.value === null &&
    transcriptUrlError.value === null,
);

const syncForms = (): void => {
  outcomeForm.summary = props.booking.outcome?.summary ?? "";
  outcomeForm.recommendations = props.booking.outcome?.recommendations ?? "";
  outcomeForm.action_items = props.booking.outcome?.actionItems?.join("\n") ?? "";
  outcomeForm.follow_up_notes = props.booking.outcome?.followUpNotes ?? "";
  artifactForm.expert_notes = props.booking.sessionArtifacts?.expertNotes ?? "";
  artifactForm.recording_url = props.booking.sessionArtifacts?.recordingUrl ?? "";
  artifactForm.transcript_url = props.booking.sessionArtifacts?.transcriptUrl ?? "";
  artifactForm.ai_notes_status = props.booking.sessionArtifacts?.aiNotesStatus ?? "";
  reviewForm.rating = props.booking.outcome?.review?.rating ?? 0;
  reviewForm.comment = props.booking.outcome?.review?.comment ?? "";
  reviewForm.is_anonymous = props.booking.outcome?.review?.isAnonymous ?? false;
};

watch(
  () => [props.booking.outcome, props.booking.sessionArtifacts],
  syncForms,
  { immediate: true, deep: true },
);

const ratingStars = computed<number[]>(() => {
  const rating = review.value?.rating ?? 0;
  return Array.from({ length: 5 }, (_, i) => (i < rating ? 1 : 0));
});

const selectedReviewOption = computed<ReviewOption | null>(
  () =>
    reviewOptions.find(option => option.rating === reviewForm.rating) ?? null,
);

const canSubmitReviewForm = computed<boolean>(
  () => reviewForm.rating >= 1 && reviewForm.rating <= 5,
);

const openReviewModal = (): void => {
  isReviewModalOpen.value = true;
};

const closeReviewModal = (): void => {
  if (isSavingReview.value) {
    return;
  }

  isReviewModalOpen.value = false;
  outcomeError.value = null;
};

const selectRating = (rating: number): void => {
  reviewForm.rating = rating;
};

const selectReviewTemplate = (template: string): void => {
  reviewForm.comment = template;
};

const copyText = async (section: string, value: string): Promise<void> => {
  if (!value.trim()) {
    return;
  }

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(value);
    } else {
      const textarea = document.createElement("textarea");
      textarea.value = value;
      textarea.style.position = "fixed";
      textarea.style.opacity = "0";
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand("copy");
      textarea.remove();
    }

    copiedSection.value = section;
    window.setTimeout(() => {
      if (copiedSection.value === section) {
        copiedSection.value = null;
      }
    }, 2000);
  } catch {
    outcomeError.value = "Teks gagal disalin. Silakan coba lagi.";
  }
};

const handleReviewModalKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && isReviewModalOpen.value) {
    closeReviewModal();
  }
};

watch(
  () => props.booking.canSubmitReview && review.value === null,
  shouldPromptReview => {
    if (shouldPromptReview) {
      isReviewModalOpen.value = true;
    }
  },
  { immediate: true },
);

watch(
  () => [props.booking.canManageOutcome, hasExpertContent.value] as const,
  ([canManage, hasContent]) => {
    if (!canManage) {
      isOutcomeEditorOpen.value = false;
      return;
    }

    if (!hasContent) {
      isOutcomeEditorOpen.value = true;
    }
  },
  { immediate: true },
);

watch(isReviewModalOpen, isOpen => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = isOpen ? "hidden" : "";
  }
}, { immediate: true });

if (typeof window !== "undefined") {
  window.addEventListener("keydown", handleReviewModalKeydown);
}

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("keydown", handleReviewModalKeydown);
  }

  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});

const saveOutcome = async (): Promise<void> => {
  if (
    !props.booking.canManageOutcome ||
    !canSubmitOutcomeForm.value ||
    isSavingOutcome.value
  ) {
    return;
  }

  isSavingOutcome.value = true;
  outcomeMessage.value = null;
  outcomeError.value = null;

  try {
    await axios.post(route("expert.appointments.outcome.publish", { appointment: props.booking.id }), {
      summary: outcomeForm.summary,
      recommendations: outcomeForm.recommendations || null,
      action_items: actionItemLines.value,
      follow_up_notes: outcomeForm.follow_up_notes || null,
    });
    outcomeMessage.value = "Outcome berhasil dipublikasikan.";
    router.reload({ only: ["booking"] });
    emit("updated");
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan outcome."
      : "Gagal menyimpan outcome.";
  } finally {
    isSavingOutcome.value = false;
  }
};

const saveArtifacts = async (): Promise<void> => {
  if (
    !props.booking.canManageOutcome ||
    !canSubmitArtifactForm.value ||
    isSavingArtifacts.value
  ) {
    return;
  }

  isSavingArtifacts.value = true;
  outcomeMessage.value = null;
  outcomeError.value = null;

  try {
    await axios.put(route("expert.appointments.session-artifacts.update", { appointment: props.booking.id }), {
      expert_notes: artifactForm.expert_notes || null,
      recording_url: artifactForm.recording_url || null,
      transcript_url: artifactForm.transcript_url || null,
      ai_notes_status: artifactForm.ai_notes_status || null,
    });
    outcomeMessage.value = "Session artifacts berhasil diperbarui.";
    router.reload({ only: ["booking"] });
    emit("updated");
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan session artifacts."
      : "Gagal menyimpan session artifacts.";
  } finally {
    isSavingArtifacts.value = false;
  }
};

const uploadDeliverable = async (): Promise<void> => {
  const file = deliverableInput.value?.files?.[0] ?? null;

  if (
    !props.booking.canManageDeliverables ||
    file === null ||
    isUploadingDeliverable.value
  ) {
    return;
  }

  const payload = new FormData();
  payload.append("file", file);
  isUploadingDeliverable.value = true;
  outcomeMessage.value = null;
  outcomeError.value = null;

  try {
    await axios.post(route("bookings.deliverables.store", { appointment: props.booking.id }), payload);
    if (deliverableInput.value) {
      deliverableInput.value.value = "";
    }
    router.reload({ only: ["booking", "flash"] });
    emit("updated");
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal mengupload deliverable."
      : "Gagal mengupload deliverable.";
  } finally {
    isUploadingDeliverable.value = false;
  }
};

const deleteDeliverable = async (deliverableId: number): Promise<void> => {
  if (!props.booking.canManageDeliverables) {
    return;
  }

  try {
    await axios.delete(route("bookings.deliverables.destroy", {
      appointment: props.booking.id,
      deliverable: deliverableId,
    }));
    outcomeError.value = null;
    router.reload({ only: ["booking", "flash"] });
    emit("updated");
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menghapus deliverable."
      : "Gagal menghapus deliverable.";
  }
};

const requestDeleteDeliverable = (deliverableId: number): void => {
  pendingDeleteDeliverableId.value = deliverableId;
};

const confirmDeleteDeliverable = async (): Promise<void> => {
  const deliverableId = pendingDeleteDeliverableId.value;

  if (deliverableId === null) {
    return;
  }

  pendingDeleteDeliverableId.value = null;
  await deleteDeliverable(deliverableId);
};

const saveReview = async (): Promise<void> => {
  if (
    !props.booking.canSubmitReview ||
    !canSubmitReviewForm.value ||
    isSavingReview.value
  ) {
    return;
  }

  isSavingReview.value = true;
  outcomeMessage.value = null;
  outcomeError.value = null;

  try {
    await axios.post(route("bookings.review.store", { appointment: props.booking.id }), {
      rating: reviewForm.rating,
      comment: reviewForm.comment || null,
      is_anonymous: reviewForm.is_anonymous,
    });
    outcomeMessage.value = "Review berhasil dikirim.";
    isReviewModalOpen.value = false;
    router.reload({ only: ["booking"] });
    emit("updated");
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal mengirim review."
      : "Gagal mengirim review.";
  } finally {
    isSavingReview.value = false;
  }
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <section
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Consultation Outcomes
          </p>
          <h2 class="mt-2 text-2xl font-semibold text-on-surface">
            Hasil konsultasi
          </h2>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Summary, rekomendasi, action items, deliverables, follow-up, dan review
            dari sesi konsultasi.
          </p>
        </div>

        <span
          class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
          :class="isCompleted && hasOutcome
            ? 'bg-success-container text-on-success-container'
            : isCompleted
              ? 'bg-surface-container text-on-surface-variant'
              : 'bg-surface-container text-on-surface-variant'">
          {{ isCompleted && hasOutcome ? "Tersedia" : isCompleted ? "Menunggu outcome" : "Tersedia setelah sesi" }}
        </span>
      </div>
    </section>

    <div
      v-if="
        (outcomeMessage || outcomeError) &&
          !isReviewModalOpen &&
          !(props.booking.canManageOutcome && isOutcomeEditorOpen)
      "
      class="rounded-lg px-4 py-3 text-sm font-medium"
      :class="
        outcomeMessage
          ? 'bg-success-container text-on-success-container'
          : 'bg-error-container text-on-error-container'
      ">
      {{ outcomeMessage ?? outcomeError }}
    </div>

    <section
      v-if="props.booking.canManageOutcome && !isOutcomeEditorOpen"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm sm:p-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-success/10 text-success">
            <CheckCircle2 class="h-5 w-5" />
          </span>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Expert Workspace
            </p>
            <h3 class="mt-1 text-lg font-semibold text-on-surface">
              Hasil sesi sudah tersimpan
            </h3>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-on-surface-variant">
              Hasil konsultasi tampil dalam mode baca. Gunakan Edit jika perlu
              memperbarui summary, rekomendasi, action items, atau catatan sesi.
            </p>
          </div>
        </div>
        <button
          type="button"
          class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary"
          @click="isOutcomeEditorOpen = true">
          <Pencil class="h-4 w-4" />
          Edit outcome
        </button>
      </div>
    </section>

    <section
      v-if="props.booking.canManageOutcome && isOutcomeEditorOpen"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
            Expert Tools
          </p>
          <h3 class="mt-2 text-lg font-semibold text-on-surface">
            {{ hasExpertContent ? "Edit outcome & artifacts" : "Publish outcome & artifacts" }}
          </h3>
          <p class="mt-1 text-sm leading-6 text-on-surface-variant">
            Lengkapi hasil yang akan dibaca user setelah sesi selesai.
          </p>
        </div>
        <button
          v-if="hasExpertContent"
          type="button"
          :disabled="isSavingOutcome || isSavingArtifacts"
          class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low disabled:cursor-not-allowed disabled:opacity-60"
          @click="isOutcomeEditorOpen = false">
          Selesai mengedit
        </button>
      </div>

      <div
        v-if="!hasExpertContent"
        class="mt-5 flex items-start gap-3 rounded-lg border border-dashed border-primary/30 bg-primary/5 p-4">
        <span
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
          <FileText class="h-5 w-5" />
        </span>
        <div>
          <p class="text-sm font-semibold text-on-surface">
            Belum ada hasil konsultasi
          </p>
          <p class="mt-1 text-sm leading-6 text-on-surface-variant">
            Mulai dari summary utama. Rekomendasi, action items, follow-up,
            catatan expert, dan link materi dapat dilengkapi sesuai kebutuhan.
          </p>
        </div>
      </div>

      <div
        v-if="outcomeMessage || outcomeError"
        class="mt-4 rounded-lg px-4 py-3 text-sm font-medium"
        :class="outcomeMessage ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'">
        {{ outcomeMessage ?? outcomeError }}
      </div>

      <form
        class="mt-5 grid gap-4"
        @submit.prevent="saveOutcome">
        <label class="block text-sm font-medium text-on-surface">
          Summary
          <textarea
            v-model="outcomeForm.summary"
            rows="5"
            :minlength="SUMMARY_MIN_LENGTH"
            :maxlength="SUMMARY_MAX_LENGTH"
            required
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface transition-colors focus:border-primary focus:ring-4 focus:ring-primary/10"></textarea>
          <span
            class="mt-1 flex items-center justify-between gap-3 text-xs font-normal">
            <span :class="summaryError ? 'text-error' : 'text-on-surface-variant'">
              {{ summaryError ?? `Minimal ${SUMMARY_MIN_LENGTH} karakter.` }}
            </span>
            <span
              class="tabular-nums"
              :class="
                outcomeForm.summary.length >= SUMMARY_MAX_LENGTH
                  ? 'text-error'
                  : 'text-on-surface-variant'
              ">
              {{ outcomeForm.summary.length }}/{{ SUMMARY_MAX_LENGTH }}
            </span>
          </span>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Recommendations
          <textarea
            v-model="outcomeForm.recommendations"
            rows="4"
            :maxlength="RECOMMENDATIONS_MAX_LENGTH"
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface transition-colors focus:border-primary focus:ring-4 focus:ring-primary/10"></textarea>
          <span class="mt-1 block text-right text-xs font-normal tabular-nums text-on-surface-variant">
            {{ outcomeForm.recommendations.length }}/{{ RECOMMENDATIONS_MAX_LENGTH }}
          </span>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Action items
          <textarea
            v-model="outcomeForm.action_items"
            rows="4"
            placeholder="Satu action item per baris"
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface transition-colors placeholder:text-on-surface-variant focus:border-primary focus:ring-4 focus:ring-primary/10"></textarea>
          <span
            class="mt-1 flex items-start justify-between gap-3 text-xs font-normal">
            <span :class="actionItemsError ? 'text-error' : 'text-on-surface-variant'">
              {{ actionItemsError ?? `Satu item per baris, maksimal ${ACTION_ITEM_MAX_LENGTH} karakter per item.` }}
            </span>
            <span
              class="shrink-0 tabular-nums"
              :class="
                actionItemLines.length > ACTION_ITEM_MAX_COUNT
                  ? 'text-error'
                  : 'text-on-surface-variant'
              ">
              {{ actionItemLines.length }}/{{ ACTION_ITEM_MAX_COUNT }} item
            </span>
          </span>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Follow-up notes
          <textarea
            v-model="outcomeForm.follow_up_notes"
            rows="3"
            :maxlength="FOLLOW_UP_MAX_LENGTH"
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface transition-colors focus:border-primary focus:ring-4 focus:ring-primary/10"></textarea>
          <span class="mt-1 block text-right text-xs font-normal tabular-nums text-on-surface-variant">
            {{ outcomeForm.follow_up_notes.length }}/{{ FOLLOW_UP_MAX_LENGTH }}
          </span>
        </label>
        <button
          type="submit"
          :disabled="!canSubmitOutcomeForm || isSavingOutcome"
          class="inline-flex min-h-11 w-fit items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45">
          {{ isSavingOutcome ? "Menyimpan" : "Publish outcome" }}
        </button>
      </form>

      <form
        class="mt-6 grid gap-4 border-t border-outline-variant pt-5"
        @submit.prevent="saveArtifacts">
        <label class="block text-sm font-medium text-on-surface">
          Catatan expert untuk user
          <textarea
            v-model="artifactForm.expert_notes"
            rows="4"
            :maxlength="EXPERT_NOTES_MAX_LENGTH"
            placeholder="Tuliskan catatan penting, insight, atau konteks tambahan untuk user."
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface transition-colors placeholder:text-on-surface-variant focus:border-primary focus:ring-4 focus:ring-primary/10"></textarea>
          <span class="mt-1 flex items-center justify-between gap-3 text-xs font-normal leading-5 text-on-surface-variant">
            <span>Catatan ini dapat dibaca dan disalin oleh user.</span>
            <span class="shrink-0 tabular-nums">
              {{ artifactForm.expert_notes.length }}/{{ EXPERT_NOTES_MAX_LENGTH }}
            </span>
          </span>
        </label>
        <div class="grid gap-4 md:grid-cols-2">
          <label class="block text-sm font-medium text-on-surface">
            Recording URL
            <input
              v-model="artifactForm.recording_url"
              type="url"
              :maxlength="ARTIFACT_URL_MAX_LENGTH"
              placeholder="https://..."
              class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface transition-colors placeholder:text-on-surface-variant focus:border-primary focus:ring-4 focus:ring-primary/10" />
            <span
              class="mt-1 flex items-start justify-between gap-2 text-xs font-normal">
              <span :class="recordingUrlError ? 'text-error' : 'text-on-surface-variant'">
                {{ recordingUrlError ?? "Opsional." }}
              </span>
              <span class="shrink-0 tabular-nums text-on-surface-variant">
                {{ artifactForm.recording_url.length }}/{{ ARTIFACT_URL_MAX_LENGTH }}
              </span>
            </span>
          </label>
          <label class="block text-sm font-medium text-on-surface">
            Transcript URL
            <input
              v-model="artifactForm.transcript_url"
              type="url"
              :maxlength="ARTIFACT_URL_MAX_LENGTH"
              placeholder="https://..."
              class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface transition-colors placeholder:text-on-surface-variant focus:border-primary focus:ring-4 focus:ring-primary/10" />
            <span
              class="mt-1 flex items-start justify-between gap-2 text-xs font-normal">
              <span :class="transcriptUrlError ? 'text-error' : 'text-on-surface-variant'">
                {{ transcriptUrlError ?? "Opsional." }}
              </span>
              <span class="shrink-0 tabular-nums text-on-surface-variant">
                {{ artifactForm.transcript_url.length }}/{{ ARTIFACT_URL_MAX_LENGTH }}
              </span>
            </span>
          </label>
        </div>
        <label class="block text-sm font-medium text-on-surface">
          AI notes status
          <select
            v-model="artifactForm.ai_notes_status"
            class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface transition-colors focus:border-primary focus:ring-4 focus:ring-primary/10">
            <option value="">Tidak ada</option>
            <option value="processing">Diproses</option>
            <option value="ready">Siap</option>
            <option value="failed">Gagal</option>
          </select>
        </label>
        <button
          type="submit"
          :disabled="!canSubmitArtifactForm || isSavingArtifacts"
          class="inline-flex min-h-11 w-fit items-center justify-center rounded-lg border border-outline-variant px-5 py-2 text-sm font-semibold text-on-surface-variant disabled:cursor-not-allowed disabled:opacity-60">
          {{ isSavingArtifacts ? "Menyimpan" : "Simpan artifacts" }}
        </button>
      </form>
    </section>

    <!-- Pre-completion empty state -->
    <section
      v-if="!isCompleted"
      class="rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div class="flex items-start gap-4">
        <span
          class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
          <FileText class="h-6 w-6" />
        </span>
        <div>
          <h3 class="font-semibold text-on-surface">Belum ada outcome</h3>
          <p class="mt-2 text-sm leading-6 text-on-surface-variant">
            Outcome akan tersedia setelah sesi konsultasi selesai. Summary, rekomendasi,
            dan action items akan muncul di sini. Untuk meeting atau status sesi,
            gunakan tab Session.
          </p>
        </div>
      </div>
    </section>

    <!-- Real Outcomes -->
    <template v-if="isCompleted && !(isExpertViewer && isOutcomeEditorOpen)">
      <section
        class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm sm:p-6">
        <div class="flex items-start gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <FileText class="h-5 w-5" />
          </span>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
              Hasil sesi
            </p>
            <h3 class="mt-1 text-lg font-semibold text-on-surface">
              Ringkasan konsultasi
            </h3>
            <p class="mt-1 text-sm leading-6 text-on-surface-variant">
              Summary, rekomendasi, dan langkah lanjutan yang disiapkan expert.
            </p>
          </div>
        </div>

        <div class="mt-5 grid min-w-0 gap-4 xl:grid-cols-2">
      <!-- Summary -->
      <section
        :class="[
          'min-w-0 rounded-lg border p-4 sm:p-5 xl:col-span-2',
          isUserViewer
            ? 'border-primary/20 bg-primary/5'
            : 'border-outline-variant bg-surface-container-low',
        ]">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <FileText class="h-5 w-5" />
            </span>
            <div>
              <p
                v-if="isUserViewer"
                class="text-xs font-semibold uppercase tracking-wider text-primary">
                Hasil untuk Anda
              </p>
              <h3 class="text-lg font-semibold text-on-surface">Summary</h3>
            </div>
          </div>
          <button
            v-if="isUserViewer && outcome?.summary"
            type="button"
            class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
            @click="copyText('summary', outcome.summary)">
            <Check v-if="copiedSection === 'summary'" class="h-4 w-4 text-success" />
            <Copy v-else class="h-4 w-4" />
            {{ copiedSection === "summary" ? "Tersalin" : "Salin" }}
          </button>
        </div>
        <div
          v-if="outcome?.summary"
          class="mt-4 whitespace-pre-line text-sm leading-7 text-on-surface">
          {{ outcome.summary }}
        </div>
        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Ringkasan konsultasi belum ditambahkan oleh expert.
        </p>
        <p
          v-if="outcome?.publishedAtLabel"
          class="mt-3 text-xs text-on-surface-variant">
          Dipublikasikan {{ outcome.publishedAtLabel }}
          <template v-if="outcome.publishedBy">
            oleh {{ outcome.publishedBy.name }}
          </template>
        </p>
      </section>

      <!-- Recommendations -->
      <section
        :class="[
          'min-w-0 rounded-lg border p-4 sm:p-5',
          isUserViewer
            ? 'border-primary/15 bg-surface-container-low'
            : 'border-outline-variant bg-surface-container-low',
        ]">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <CheckSquare class="h-5 w-5" />
            </span>
            <h3 class="text-lg font-semibold text-on-surface">Recommendations</h3>
          </div>
          <button
            v-if="isUserViewer && outcome?.recommendations"
            type="button"
            class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
            @click="copyText('recommendations', outcome.recommendations)">
            <Check v-if="copiedSection === 'recommendations'" class="h-4 w-4 text-success" />
            <Copy v-else class="h-4 w-4" />
            {{ copiedSection === "recommendations" ? "Tersalin" : "Salin" }}
          </button>
        </div>
        <div
          v-if="outcome?.recommendations"
          class="mt-4 whitespace-pre-line text-sm leading-7 text-on-surface">
          {{ outcome.recommendations }}
        </div>
        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Belum ada rekomendasi dari expert.
        </p>
      </section>

      <!-- Action Items -->
      <section
        class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <CheckCircle2 class="h-5 w-5" />
            </span>
            <h3 class="text-lg font-semibold text-on-surface">Action Items</h3>
          </div>
          <button
            v-if="isUserViewer && actionItems.length > 0"
            type="button"
            class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
            @click="copyText('actions', actionItems.map((item, index) => `${index + 1}. ${item}`).join('\n'))">
            <Check v-if="copiedSection === 'actions'" class="h-4 w-4 text-success" />
            <Copy v-else class="h-4 w-4" />
            {{ copiedSection === "actions" ? "Tersalin" : "Salin semua" }}
          </button>
        </div>
        <ul
          v-if="actionItems.length > 0"
          class="mt-4 space-y-2">
          <li
            v-for="(item, index) in actionItems"
            :key="index"
            class="flex items-start gap-3 rounded-lg bg-surface-container-low p-3">
            <span
              class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">
              {{ index + 1 }}
            </span>
            <span class="text-sm leading-6 text-on-surface">{{ item }}</span>
          </li>
        </ul>
        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Belum ada action items dari konsultasi.
        </p>
      </section>

      <!-- Follow-up Notes -->
      <section
        v-if="outcome?.followUpNotes"
        class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:p-5 xl:col-span-2">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <RefreshCw class="h-5 w-5" />
            </span>
            <h3 class="text-lg font-semibold text-on-surface">Follow-up Notes</h3>
          </div>
          <button
            v-if="isUserViewer"
            type="button"
            class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:border-primary hover:text-primary"
            @click="copyText('follow-up', outcome.followUpNotes ?? '')">
            <Check v-if="copiedSection === 'follow-up'" class="h-4 w-4 text-success" />
            <Copy v-else class="h-4 w-4" />
            {{ copiedSection === "follow-up" ? "Tersalin" : "Salin" }}
          </button>
        </div>
        <div class="mt-4 whitespace-pre-line text-sm leading-7 text-on-surface">
          {{ outcome.followUpNotes }}
        </div>
      </section>

      <!-- Session Artifacts -->
      <section
        class="min-w-0 rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:p-5 xl:col-span-2">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <Paperclip class="h-5 w-5" />
          </span>
          <div>
            <p
              v-if="isUserViewer"
              class="text-xs font-semibold uppercase tracking-wider text-primary">
              Materi dari expert
            </p>
            <h3 class="text-lg font-semibold text-on-surface">
              {{ isUserViewer ? "Catatan dan materi sesi" : "Session Artifacts" }}
            </h3>
          </div>
        </div>

        <div
          v-if="artifacts"
          class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <!-- Expert Notes -->
          <article
            :class="[
              'rounded-lg border p-4',
              isUserViewer
                ? 'border-primary/20 bg-primary/5'
                : 'border-outline-variant bg-surface-container-low',
            ]">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                  <MessageSquare class="h-4 w-4" />
                </span>
                <h4 class="text-sm font-semibold text-on-surface">
                  {{ isUserViewer ? "Catatan Expert untuk Anda" : "Expert Notes" }}
                </h4>
              </div>
              <button
                v-if="isUserViewer && artifacts.expertNotes"
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-lowest hover:text-primary"
                aria-label="Salin catatan expert"
                @click="copyText('expert-notes', artifacts.expertNotes ?? '')">
                <Check v-if="copiedSection === 'expert-notes'" class="h-4 w-4 text-success" />
                <Copy v-else class="h-4 w-4" />
              </button>
            </div>
            <p
              v-if="artifacts.expertNotes"
              class="mt-3 whitespace-pre-line text-sm leading-6 text-on-surface-variant">
              {{ artifacts.expertNotes }}
            </p>
            <p
              v-else
              class="mt-3 text-sm text-on-surface-variant italic">
              Belum ada catatan dari expert.
            </p>
          </article>

          <!-- Recording -->
          <article class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
            <div class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                <Video class="h-4 w-4" />
              </span>
              <h4 class="text-sm font-semibold text-on-surface">Recording</h4>
            </div>
            <a
              v-if="artifacts.hasRecording && artifacts.recordingUrl"
              :href="artifacts.recordingUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary/10 px-3 py-2 text-sm font-medium text-primary transition hover:bg-primary/20">
              <ExternalLink class="h-4 w-4" />
              Buka recording
            </a>
            <p
              v-else
              class="mt-3 text-sm text-on-surface-variant italic">
              Recording belum tersedia.
            </p>
          </article>

          <!-- Transcript -->
          <article class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
            <div class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                <Mic class="h-4 w-4" />
              </span>
              <h4 class="text-sm font-semibold text-on-surface">Transcript</h4>
            </div>
            <a
              v-if="artifacts.hasTranscript && artifacts.transcriptUrl"
              :href="artifacts.transcriptUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary/10 px-3 py-2 text-sm font-medium text-primary transition hover:bg-primary/20">
              <ExternalLink class="h-4 w-4" />
              Buka transcript
            </a>
            <p
              v-else
              class="mt-3 text-sm text-on-surface-variant italic">
              Transcript belum tersedia.
            </p>
            <span
              v-if="artifacts.aiNotesStatus"
              class="mt-2 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
              :class="{
                'bg-warning-container text-on-warning-container': artifacts.aiNotesStatus === 'processing',
                'bg-success-container text-on-success-container': artifacts.aiNotesStatus === 'ready',
                'bg-error-container text-on-error-container': artifacts.aiNotesStatus === 'failed',
              }">
              AI Notes: {{ artifacts.aiNotesStatus === 'processing' ? 'Diproses' : artifacts.aiNotesStatus === 'ready' ? 'Siap' : 'Gagal' }}
            </span>
          </article>
        </div>

        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Belum ada session artifacts. Recording, transcript, atau catatan expert
          akan muncul di sini setelah diupload.
        </p>

        <p
          v-if="artifacts?.updatedAtLabel"
          class="mt-3 text-xs text-on-surface-variant">
          Terakhir diperbarui {{ artifacts.updatedAtLabel }}
        </p>
      </section>
        </div>
      </section>
    </template>

    <section
      v-if="isCompleted"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
          <div class="flex items-center gap-3">
            <span
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <Paperclip class="h-5 w-5" />
            </span>
            <h3 class="text-lg font-semibold text-on-surface">Deliverables</h3>
          </div>

          <div v-if="props.booking.canManageDeliverables">
            <input
              ref="deliverableInput"
              type="file"
              accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip"
              class="hidden"
              @change="uploadDeliverable" />
            <button
              type="button"
              :disabled="isUploadingDeliverable"
              class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container-low hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
              @click="deliverableInput?.click()">
              <UploadCloud class="h-4 w-4" />
              {{ isUploadingDeliverable ? "Mengupload..." : "Upload file" }}
            </button>
          </div>
        </div>

        <div
          v-if="props.booking.deliverables.length > 0"
          class="mt-4 space-y-2">
          <article
            v-for="deliverable in props.booking.deliverables"
            :key="deliverable.id"
            class="flex min-w-0 flex-col gap-4 rounded-lg border border-outline-variant bg-surface-container-low p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 flex-1">
              <p
                class="break-all text-sm font-semibold leading-6 text-on-surface sm:truncate sm:break-normal"
                :title="deliverable.name">
                {{ deliverable.name }}
              </p>
              <p class="mt-1 text-xs text-on-surface-variant">
                {{ deliverable.sizeLabel }}<span v-if="deliverable.createdAtLabel"> · {{ deliverable.createdAtLabel }}</span>
              </p>
            </div>
            <div class="grid shrink-0 grid-cols-1 gap-2 sm:flex sm:items-center">
              <a
                :href="deliverable.downloadUrl"
                class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-primary/10 px-3 py-2 text-xs font-semibold text-primary transition-colors hover:bg-primary/15 sm:w-auto">
                <Download class="h-4 w-4" />
                Download
              </a>
              <button
                v-if="props.booking.canManageDeliverables"
                type="button"
                class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-outline-variant px-3 py-2 text-xs font-semibold text-on-surface-variant transition-colors hover:border-error/40 hover:bg-error-container hover:text-on-error-container sm:w-auto"
                @click="requestDeleteDeliverable(deliverable.id)">
                Hapus
              </button>
            </div>
          </article>
        </div>

        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Belum ada deliverables dari sesi ini.
        </p>
    </section>

    <template v-if="isCompleted && !(isExpertViewer && isOutcomeEditorOpen)">
      <!-- Rating & Review -->
      <section
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <Star class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Rating & Review</h3>
        </div>

        <button
          v-if="props.booking.canSubmitReview"
          type="button"
          class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
          @click="openReviewModal">
          <Star class="h-4 w-4" />
          {{ review ? "Ubah review" : "Berikan review" }}
        </button>

        <div
          v-if="review"
          class="mt-4">
          <div class="flex items-center gap-1">
            <Star
              v-for="(star, i) in ratingStars"
              :key="i"
              class="h-5 w-5"
              :class="star === 1 ? 'fill-warning text-warning' : 'text-outline-variant'" />
            <span class="ml-2 text-sm font-semibold text-on-surface">
              {{ review.rating }}/5
            </span>
          </div>

          <p
            v-if="review.comment"
            class="mt-3 whitespace-pre-line text-sm leading-6 text-on-surface">
            {{ review.comment }}
          </p>

          <p class="mt-2 text-xs text-on-surface-variant">
            {{ review.isAnonymous ? "Anonim" : "" }}
            {{ review.createdAtLabel }}
          </p>

          <!-- Expert response -->
          <div
            v-if="review.expertResponse"
            class="mt-4 rounded-lg bg-surface-container-low p-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
              Respons expert
            </p>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">
              {{ review.expertResponse }}
            </p>
            <p
              v-if="review.expertRespondedAtLabel"
              class="mt-2 text-xs text-on-surface-variant">
              {{ review.expertRespondedAtLabel }}
            </p>
          </div>
        </div>

        <p
          v-else
          class="mt-4 text-sm text-on-surface-variant italic">
          Belum ada review. Berikan ulasan setelah sesi benar-benar selesai.
        </p>
      </section>
    </template>

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="isReviewModalOpen"
          class="fixed inset-0 z-50 flex items-center justify-center bg-scrim/50 px-4 py-6 backdrop-blur-sm"
          role="presentation"
          @click.self="closeReviewModal">
          <section
            class="flex max-h-[92dvh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-review-modal-title">
            <header
              class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
              <div class="min-w-0">
                <p
                  class="text-xs font-semibold uppercase tracking-widest text-primary">
                  Bagikan pengalaman Anda
                </p>
                <h2
                  id="booking-review-modal-title"
                  class="mt-1 text-xl font-semibold text-on-surface">
                  Bagaimana sesi bersama {{ props.booking.expert.name ?? "expert" }}?
                </h2>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                  Review Anda membantu user lain memilih expert yang tepat.
                </p>
              </div>
              <button
                type="button"
                :disabled="isSavingReview"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                aria-label="Tutup modal review"
                @click="closeReviewModal">
                <X class="h-5 w-5" />
              </button>
            </header>

            <form
              class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6"
              @submit.prevent="saveReview">
              <fieldset>
                <legend class="sr-only">Pilih rating konsultasi</legend>
                <div class="flex justify-center gap-2 sm:gap-3">
                  <button
                    v-for="rating in 5"
                    :key="rating"
                    type="button"
                    class="group flex h-12 w-12 items-center justify-center rounded-full transition-all hover:-translate-y-0.5 hover:bg-warning/10 focus:outline-none focus:ring-2 focus:ring-warning focus:ring-offset-2 sm:h-14 sm:w-14"
                    :aria-label="`${rating} bintang`"
                    :aria-pressed="reviewForm.rating === rating"
                    @click="selectRating(rating)">
                    <Star
                      class="h-8 w-8 transition-colors sm:h-9 sm:w-9"
                      :class="
                        rating <= reviewForm.rating
                          ? 'fill-warning text-warning'
                          : 'text-outline-variant group-hover:text-warning'
                      " />
                  </button>
                </div>

                <div class="mt-3 min-h-14 text-center">
                  <template v-if="selectedReviewOption">
                    <p class="font-semibold text-on-surface">
                      {{ selectedReviewOption.rating }} — {{ selectedReviewOption.label }}
                    </p>
                    <p class="mt-1 text-sm text-on-surface-variant">
                      {{ selectedReviewOption.helper }}
                    </p>
                  </template>
                  <p v-else class="text-sm text-on-surface-variant">
                    Pilih bintang untuk memberikan penilaian.
                  </p>
                </div>
              </fieldset>

              <div v-if="selectedReviewOption" class="mt-5">
                <p class="text-sm font-semibold text-on-surface">
                  Pilih kalimat yang paling sesuai
                </p>
                <div class="mt-2 grid gap-2">
                  <button
                    v-for="template in selectedReviewOption.templates"
                    :key="template"
                    type="button"
                    class="rounded-lg border px-3 py-2.5 text-left text-sm leading-5 transition-colors"
                    :class="
                      reviewForm.comment === template
                        ? 'border-primary bg-primary-container text-on-primary-container'
                        : 'border-outline-variant bg-surface-container-low text-on-surface-variant hover:border-primary/40 hover:text-on-surface'
                    "
                    @click="selectReviewTemplate(template)">
                    {{ template }}
                  </button>
                </div>
              </div>

              <label class="mt-5 block">
                <span class="flex items-center gap-2 text-sm font-semibold text-on-surface">
                  <span
                    class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <MessageSquare class="h-3.5 w-3.5" />
                  </span>
                  Tulis review Anda
                </span>
                <div
                  class="mt-2 overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm transition-all focus-within:border-primary focus-within:ring-4 focus-within:ring-primary/10">
                  <textarea
                    v-model="reviewForm.comment"
                    rows="4"
                    maxlength="2000"
                    placeholder="Ceritakan hal yang paling membantu dari sesi ini."
                    class="block min-h-32 w-full resize-y border-0 bg-transparent px-4 py-3 text-sm leading-6 text-on-surface outline-none ring-0 placeholder:text-on-surface-variant/70 focus:border-0 focus:outline-none focus:ring-0"></textarea>
                  <div
                    class="flex items-center justify-between gap-3 border-t border-outline-variant bg-surface-container-low px-4 py-2">
                    <span class="text-xs text-on-surface-variant">
                      Maksimal 2.000 karakter
                    </span>
                    <span class="text-xs font-medium tabular-nums text-on-surface-variant">
                      {{ reviewForm.comment.length }}/2000
                    </span>
                  </div>
                </div>
                <span class="mt-2 block text-xs font-normal leading-5 text-on-surface-variant">
                  Opsional. Anda dapat memilih template lalu mengubahnya sesuai pengalaman.
                </span>
              </label>

              <label
                class="group mt-5 flex cursor-pointer items-start gap-3 rounded-xl border border-outline-variant bg-surface-container-low p-4 transition-colors hover:border-primary/40 hover:bg-surface-container">
                <input
                  v-model="reviewForm.is_anonymous"
                  type="checkbox"
                  class="peer sr-only" />
                <span
                  class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-outline-variant bg-surface-container-lowest text-transparent transition-all group-hover:border-primary/50 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-on-primary peer-focus-visible:ring-4 peer-focus-visible:ring-primary/15">
                  <Check class="h-3.5 w-3.5" stroke-width="3" />
                </span>
                <span>
                  <span class="block text-sm font-semibold text-on-surface">
                    Kirim sebagai anonim
                  </span>
                  <span class="mt-0.5 block text-xs leading-5 text-on-surface-variant">
                    Nama Anda tidak akan ditampilkan bersama review.
                  </span>
                </span>
              </label>

              <div
                v-if="outcomeError"
                class="mt-4 rounded-lg bg-error-container px-4 py-3 text-sm font-medium text-on-error-container">
                {{ outcomeError }}
              </div>

              <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button
                  type="button"
                  :disabled="isSavingReview"
                  class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container disabled:cursor-not-allowed disabled:opacity-60"
                  @click="closeReviewModal">
                  Nanti saja
                </button>
                <button
                  type="submit"
                  :disabled="!canSubmitReviewForm || isSavingReview"
                  class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:opacity-50">
                  <Star class="h-4 w-4" />
                  {{ isSavingReview ? "Mengirim..." : review ? "Perbarui review" : "Kirim review" }}
                </button>
              </div>
            </form>
          </section>
        </div>
      </Transition>
    </Teleport>

    <ConfirmDialog
      :open="pendingDeleteDeliverableId !== null"
      title="Hapus deliverable?"
      message="Deliverable akan dihapus dari booking ini. File tidak akan tampil lagi untuk user."
      confirm-label="Hapus"
      variant="danger"
      @close="pendingDeleteDeliverableId = null"
      @confirm="confirmDeleteDeliverable" />
  </div>
</template>
