<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import {
  Award,
  CheckCircle2,
  CheckSquare,
  ExternalLink,
  FileAudio,
  FileText,
  Headphones,
  MessageSquare,
  Mic,
  Paperclip,
  RefreshCw,
  Star,
  Video,
} from "lucide-vue-next";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
}>();

const isCompleted = computed<boolean>(() => props.booking.status === "completed");
const hasOutcome = computed<boolean>(() => props.booking.outcome !== null);
const outcome = computed(() => props.booking.outcome);
const review = computed(() => props.booking.outcome?.review ?? null);
const artifacts = computed(() => props.booking.sessionArtifacts);
const actionItems = computed<string[]>(() => outcome.value?.actionItems ?? []);
const outcomeMessage = ref<string | null>(null);
const outcomeError = ref<string | null>(null);
const isSavingOutcome = ref<boolean>(false);
const isSavingArtifacts = ref<boolean>(false);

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

const syncForms = (): void => {
  outcomeForm.summary = props.booking.outcome?.summary ?? "";
  outcomeForm.recommendations = props.booking.outcome?.recommendations ?? "";
  outcomeForm.action_items = props.booking.outcome?.actionItems?.join("\n") ?? "";
  outcomeForm.follow_up_notes = props.booking.outcome?.followUpNotes ?? "";
  artifactForm.expert_notes = props.booking.sessionArtifacts?.expertNotes ?? "";
  artifactForm.recording_url = props.booking.sessionArtifacts?.recordingUrl ?? "";
  artifactForm.transcript_url = props.booking.sessionArtifacts?.transcriptUrl ?? "";
  artifactForm.ai_notes_status = props.booking.sessionArtifacts?.aiNotesStatus ?? "";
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

const saveOutcome = async (): Promise<void> => {
  if (!props.booking.canManageOutcome || isSavingOutcome.value) {
    return;
  }

  isSavingOutcome.value = true;
  outcomeMessage.value = null;
  outcomeError.value = null;

  try {
    await axios.post(route("expert.appointments.outcome.publish", { appointment: props.booking.id }), {
      summary: outcomeForm.summary,
      recommendations: outcomeForm.recommendations || null,
      action_items: outcomeForm.action_items
        .split("\n")
        .map((item) => item.trim())
        .filter(Boolean),
      follow_up_notes: outcomeForm.follow_up_notes || null,
    });
    outcomeMessage.value = "Outcome berhasil dipublikasikan.";
    router.reload({ only: ["booking"] });
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan outcome."
      : "Gagal menyimpan outcome.";
  } finally {
    isSavingOutcome.value = false;
  }
};

const saveArtifacts = async (): Promise<void> => {
  if (!props.booking.canManageOutcome || isSavingArtifacts.value) {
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
  } catch (error) {
    outcomeError.value = axios.isAxiosError(error)
      ? error.response?.data?.message ?? "Gagal menyimpan session artifacts."
      : "Gagal menyimpan session artifacts.";
  } finally {
    isSavingArtifacts.value = false;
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

    <section
      v-if="props.booking.canManageOutcome"
      class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
      <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
          Expert Tools
        </p>
        <h3 class="mt-2 text-lg font-semibold text-on-surface">
          Publish outcome & artifacts
        </h3>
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
            minlength="10"
            required
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface"></textarea>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Recommendations
          <textarea
            v-model="outcomeForm.recommendations"
            rows="4"
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface"></textarea>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Action items
          <textarea
            v-model="outcomeForm.action_items"
            rows="4"
            placeholder="Satu action item per baris"
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant"></textarea>
        </label>
        <label class="block text-sm font-medium text-on-surface">
          Follow-up notes
          <textarea
            v-model="outcomeForm.follow_up_notes"
            rows="3"
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface"></textarea>
        </label>
        <button
          type="submit"
          :disabled="isSavingOutcome"
          class="inline-flex min-h-11 w-fit items-center justify-center rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:cursor-not-allowed disabled:bg-primary/45">
          {{ isSavingOutcome ? "Menyimpan" : "Publish outcome" }}
        </button>
      </form>

      <form
        class="mt-6 grid gap-4 border-t border-outline-variant pt-5"
        @submit.prevent="saveArtifacts">
        <label class="block text-sm font-medium text-on-surface">
          Expert notes
          <textarea
            v-model="artifactForm.expert_notes"
            rows="4"
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface"></textarea>
        </label>
        <div class="grid gap-4 md:grid-cols-2">
          <label class="block text-sm font-medium text-on-surface">
            Recording URL
            <input
              v-model="artifactForm.recording_url"
              type="url"
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface" />
          </label>
          <label class="block text-sm font-medium text-on-surface">
            Transcript URL
            <input
              v-model="artifactForm.transcript_url"
              type="url"
              class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface" />
          </label>
        </div>
        <label class="block text-sm font-medium text-on-surface">
          AI notes status
          <select
            v-model="artifactForm.ai_notes_status"
            class="mt-1 w-full rounded-lg border-outline-variant bg-surface-container-lowest text-sm text-on-surface">
            <option value="">Tidak ada</option>
            <option value="processing">Diproses</option>
            <option value="ready">Siap</option>
            <option value="failed">Gagal</option>
          </select>
        </label>
        <button
          type="submit"
          :disabled="isSavingArtifacts"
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
    <template v-if="isCompleted">
      <!-- Summary -->
      <section
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <FileText class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Summary</h3>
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
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <CheckSquare class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Recommendations</h3>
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
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <CheckCircle2 class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Action Items</h3>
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
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <RefreshCw class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Follow-up Notes</h3>
        </div>
        <div class="mt-4 whitespace-pre-line text-sm leading-7 text-on-surface">
          {{ outcome.followUpNotes }}
        </div>
      </section>

      <!-- Session Artifacts -->
      <section
        class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <Paperclip class="h-5 w-5" />
          </span>
          <h3 class="text-lg font-semibold text-on-surface">Session Artifacts</h3>
        </div>

        <div
          v-if="artifacts"
          class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <!-- Expert Notes -->
          <article class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
            <div class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
                <MessageSquare class="h-4 w-4" />
              </span>
              <h4 class="text-sm font-semibold text-on-surface">Expert Notes</h4>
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
  </div>
</template>
