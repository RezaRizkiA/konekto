<script setup lang="ts">
import { ref, computed } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import {
  ArrowLeft,
  Calendar,
  Clock,
  User,
  CreditCard,
  LifeBuoy,
  FileText,
  XCircle,
  CheckCircle2,
  Video,
  Info,
  ExternalLink,
  MessageSquare,
  History,
  Download,
  Star
} from "lucide-vue-next";

interface ClientDetail {
  email: string | null;
  phone: string | null;
}

interface ExpertDetail {
  email: string | null;
  phone: string | null;
}

interface Props {
  booking: {
    id: number;
    code: string;
    title: string;
    description: string | null;
    status: string;
    statusLabel: string;
    type: string;
    startsAt: string;
    endsAt: string;
    timeStr: string;
    durationMinutes: number;
    durationLabel: string;
    price: number;
    formattedPrice: string;
    platformFee: number;
    formattedPlatformFee: string;
    paymentGatewayFee: number;
    formattedPaymentGatewayFee: string;
    serviceFee: number;
    formattedServiceFee: string;
    totalPayment: number;
    formattedTotalPayment: string;
    currency: string;
    notes: string | null;
    meetingLink: string | null;
    meetingPlatform: string | null;
    meetingPlatformLabel: string | null;
    packageName: string;
    user: {
      id: number;
      name: string;
      avatar: string | null;
    };
    expert: {
      id: number;
      slug: string;
      name: string;
      avatar: string | null;
      profession: string | null;
      rating: number;
      totalReviews: number;
      yearsOfExperience: number;
      isTrusted: boolean;
    };
    transaction: {
      id: number;
      amount: number;
      formattedAmount: string;
      platformFeeAmount: number;
      paymentGatewayFee: number;
      formattedPaymentGatewayFee: string;
      expertEarning: number;
      formattedExpertEarning: string;
      paymentMethod: string | null;
      paymentMethodLabel: string | null;
      paymentStatus: string | null;
      paymentStatusLabel: string | null;
      paymentGateway: string | null;
      paymentUrl: string | null;
      instructions: string | null;
      bank: string | null;
    } | null;
    supportCase: {
      id: number;
      type: string;
      category: string;
      categoryLabel: string;
      status: string;
      statusLabel: string;
      subject: string;
      description: string;
      createdAtLabel: string;
    } | null;
    refundRequests: Array<{
      id: number;
      reason: string;
      status: string;
      statusLabel: string;
      waitingOn: string | null;
      waitingOnLabel: string | null;
      amount: number | null;
      gatewayStatus: string | null;
      gatewayError: string | null;
      bankConfirmedAtLabel: string | null;
      createdAtLabel: string;
    }>;
    rescheduleRequests: Array<{
      id: number;
      oldScheduleStr: string;
      newScheduleStr: string;
      status: string;
      statusLabel: string;
      reason: string;
      actorRole: string;
      createdAtLabel: string;
    }>;
    preparation: {
      id: number | null;
      brief: string | null;
      goals: string | null;
      context: string | null;
      questionsForExpert: string | null;
      constraints: string | null;
      checklist: Array<{ label: string; checked: boolean }>;
      documents: Array<{
        id: number;
        name: string;
        mimeType: string;
        sizeLabel: string;
        downloadUrl: string;
        createdAtLabel: string;
      }>;
    };
    outcome: {
      summary: string | null;
      recommendations: string | null;
      actionItems: string[];
      followUpNotes: string | null;
      publishedAtLabel: string | null;
      publishedBy: { name: string } | null;
      review: {
        rating: number;
        comment: string | null;
        expertResponse: string | null;
        createdAtLabel: string;
      } | null;
    } | null;
    sessionArtifacts: {
      id: number;
      expertNotes: string | null;
      hasRecording: boolean;
      recordingUrl: string | null;
      hasTranscript: boolean;
      transcriptUrl: string | null;
      aiNotesStatus: string;
      updatedAtLabel: string;
    } | null;
    deliverables: Array<{
      id: number;
      name: string;
      mimeType: string;
      sizeLabel: string;
      downloadUrl: string;
      createdAtLabel: string;
    }>;
    activityTimeline: Array<{
      id: number;
      eventType: string;
      label: string;
      icon: string;
      actorName: string | null;
      actorRole: string | null;
      occurredAtLabel: string;
    }>;
    formattedDate: string;
  };
  clientDetails: ClientDetail;
  expertDetails: ExpertDetail;
}

const props = defineProps<Props>();

const activeTab = ref<"overview" | "support" | "artifacts" | "timeline">("overview");

// Modals/Dialogs state
const showCancelModal = ref(false);
const showCompleteModal = ref(false);

const cancelForm = useForm({
  reason: "",
});

const meetingLinkForm = useForm({
  meeting_link: props.booking.meetingLink ?? "",
  meeting_platform: props.booking.meetingPlatform ?? "google_meet",
});

const isFinalState = computed(() => {
  return ["completed", "cancelled", "rejected", "expired"].includes(props.booking.status);
});

const statusClasses = (status: string): string => {
  const s = status.toLowerCase();
  if (["completed", "success", "paid"].includes(s)) {
    return "bg-success/10 text-success border border-success/20";
  }
  if (["pending_payment", "pending_expert", "pending", "waiting", "requested"].includes(s)) {
    return "bg-warning/10 text-warning border border-warning/20";
  }
  if (["cancelled", "rejected", "refunded", "failed"].includes(s)) {
    return "bg-error/10 text-error border border-error/20";
  }
  return "bg-primary/10 text-primary border border-primary/20";
};

const handleForceCancel = () => {
  cancelForm.post(route("admin.appointments.force-cancel", props.booking.id), {
    onSuccess: () => {
      showCancelModal.value = false;
      cancelForm.reset();
    },
  });
};

const handleForceComplete = () => {
  router.post(route("admin.appointments.force-complete", props.booking.id), {}, {
    onSuccess: () => {
      showCompleteModal.value = false;
    },
  });
};

const handleUpdateMeetingLink = () => {
  meetingLinkForm.put(route("admin.appointments.force-meeting-link", props.booking.id), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head :title="`Admin Consultation - ${props.booking.code}`" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Navigation Back & Header -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div class="space-y-2">
            <Link
              :href="route('admin.appointments.index')"
              class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-primary-hover transition-colors"
            >
              <ArrowLeft class="h-4 w-4" />
              Kembali ke Daftar Konsultasi
            </Link>
            <div class="flex flex-wrap items-center gap-3">
              <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">
                Konsultasi {{ props.booking.code }}
              </h1>
              <span :class="['rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide border', statusClasses(props.booking.status)]">
                {{ props.booking.statusLabel }}
              </span>
            </div>
            <p class="text-sm text-on-surface-variant">
              {{ props.booking.packageName }}
            </p>
          </div>

          <!-- Administrative Primary Actions Panel -->
          <div v-if="!isFinalState" class="flex flex-wrap gap-2">
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-error px-4 py-2.5 text-sm font-semibold text-on-error transition-colors hover:bg-error-hover focus:outline-none"
              @click="showCancelModal = true"
            >
              <XCircle class="h-4 w-4" />
              Batalkan Sesi & Refund (Force Cancel)
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-lg bg-success px-4 py-2.5 text-sm font-semibold text-on-success transition-colors hover:bg-success-hover focus:outline-none"
              @click="showCompleteModal = true"
            >
              <CheckCircle2 class="h-4 w-4" />
              Selesaikan Sesi (Force Complete)
            </button>
          </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
          <!-- Main Content: Tabs and Details (Left / Span 2) -->
          <div class="lg:col-span-2 space-y-6">
            <!-- Tabs Menu -->
            <div class="border-b border-outline-variant">
              <nav class="flex gap-6 text-sm font-semibold" aria-label="Tabs">
                <button
                  type="button"
                  :class="[
                    'pb-4 border-b-2 transition-colors',
                    activeTab === 'overview'
                      ? 'border-primary text-primary'
                      : 'border-transparent text-on-surface-variant hover:text-on-surface'
                  ]"
                  @click="activeTab = 'overview'"
                >
                  Overview & Keuangan
                </button>
                <button
                  type="button"
                  :class="[
                    'pb-4 border-b-2 transition-colors',
                    activeTab === 'support'
                      ? 'border-primary text-primary'
                      : 'border-transparent text-on-surface-variant hover:text-on-surface'
                  ]"
                  @click="activeTab = 'support'"
                >
                  Tiket & Request ({{ props.booking.supportCase ? 1 : 0 }})
                </button>
                <button
                  type="button"
                  :class="[
                    'pb-4 border-b-2 transition-colors',
                    activeTab === 'artifacts'
                      ? 'border-primary text-primary'
                      : 'border-transparent text-on-surface-variant hover:text-on-surface'
                  ]"
                  @click="activeTab = 'artifacts'"
                >
                  Dokumen & Deliverables
                </button>
                <button
                  type="button"
                  :class="[
                    'pb-4 border-b-2 transition-colors',
                    activeTab === 'timeline'
                      ? 'border-primary text-primary'
                      : 'border-transparent text-on-surface-variant hover:text-on-surface'
                  ]"
                  @click="activeTab = 'timeline'"
                >
                  Audit Trail
                </button>
              </nav>
            </div>

            <!-- Tab Content -->
            <div v-show="activeTab === 'overview'" class="space-y-6">
              <!-- Parties Information Card -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Informasi Klien & Konsultan</h2>
                <div class="grid gap-6 sm:grid-cols-2">
                  <!-- Client -->
                  <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                      <User class="h-5 w-5" />
                    </span>
                    <div class="space-y-1">
                      <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Klien (User)</p>
                      <p class="font-bold text-on-surface">{{ props.booking.user.name }}</p>
                      <p class="text-sm text-on-surface-variant">{{ props.clientDetails.email ?? "-" }}</p>
                      <p class="text-sm text-on-surface-variant">{{ props.clientDetails.phone ?? "-" }}</p>
                    </div>
                  </div>
                  <!-- Expert -->
                  <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                      <User class="h-5 w-5" />
                    </span>
                    <div class="space-y-1">
                      <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Konsultan (Expert)</p>
                      <p class="font-bold text-on-surface">
                        <Link :href="route('experts.show', props.booking.expert.slug)" class="text-primary hover:underline inline-flex items-center gap-1">
                          {{ props.booking.expert.name }}
                          <ExternalLink class="h-3 w-3" />
                        </Link>
                      </p>
                      <p class="text-sm text-on-surface-variant">{{ props.expertDetails.email ?? "-" }}</p>
                      <p class="text-sm text-on-surface-variant">{{ props.expertDetails.phone ?? "-" }}</p>
                      <div class="flex items-center gap-3 text-xs text-on-surface-variant mt-1">
                        <span class="inline-flex items-center gap-0.5 text-yellow-500 font-medium">
                          <Star class="h-3.5 w-3.5 fill-current" />
                          {{ props.booking.expert.rating.toFixed(1) }}
                        </span>
                        <span>{{ props.booking.expert.yearsOfExperience }} Thn Pengalaman</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Price & Transaction Card -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Rincian Pembayaran & Keuangan</h2>
                <div v-if="props.booking.transaction" class="space-y-4">
                  <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
                      <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wide">Total Pembayaran</p>
                      <p class="text-xl font-extrabold text-on-surface mt-1">
                        {{ props.booking.transaction.formattedAmount }}
                      </p>
                    </div>
                    <div class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
                      <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wide">Komisi Platform</p>
                      <p class="text-xl font-extrabold text-primary mt-1">
                        Rp {{ numberFormat(props.booking.transaction.platformFeeAmount) }}
                      </p>
                    </div>
                    <div class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
                      <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wide">Pendapatan Expert</p>
                      <p class="text-xl font-extrabold text-success mt-1">
                        {{ props.booking.transaction.formattedExpertEarning }}
                      </p>
                    </div>
                  </div>

                  <dl class="divide-y divide-outline-variant/60 text-sm mt-4">
                    <div class="flex justify-between py-2.5">
                      <dt class="text-on-surface-variant font-medium">Status Transaksi</dt>
                      <dd>
                        <span :class="['rounded-full px-2 py-0.5 text-xs font-semibold uppercase tracking-wide border', statusClasses(props.booking.transaction.paymentStatus ?? '')]">
                          {{ props.booking.transaction.paymentStatusLabel ?? props.booking.transaction.paymentStatus }}
                        </span>
                      </dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                      <dt class="text-on-surface-variant font-medium">Metode Pembayaran</dt>
                      <dd class="font-bold text-on-surface">{{ props.booking.transaction.paymentMethodLabel ?? "-" }}</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                      <dt class="text-on-surface-variant font-medium">Payment Gateway</dt>
                      <dd class="text-on-surface uppercase">{{ props.booking.transaction.paymentGateway ?? "-" }}</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                      <dt class="text-on-surface-variant font-medium">Biaya Gateway</dt>
                      <dd class="text-on-surface font-semibold">{{ props.booking.transaction.formattedPaymentGatewayFee }}</dd>
                    </div>
                  </dl>
                </div>
                <div v-else class="text-center py-6 text-on-surface-variant text-sm">
                  Tidak ada data transaksi finansial untuk booking ini.
                </div>
              </div>
            </div>

            <!-- Support Case & Workflows tab -->
            <div v-show="activeTab === 'support'" class="space-y-6">
              <!-- Active Support Ticket -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Kasus Dukungan (Support Case)</h2>
                <div v-if="props.booking.supportCase" class="space-y-4">
                  <div class="rounded-lg border border-outline-variant bg-surface-container-low p-4 space-y-3">
                    <div class="flex justify-between items-start gap-4">
                      <div>
                        <span class="inline-flex items-center gap-1 rounded bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary uppercase">
                          {{ props.booking.supportCase.categoryLabel }}
                        </span>
                        <h3 class="font-bold text-on-surface mt-1 text-base">{{ props.booking.supportCase.subject }}</h3>
                      </div>
                      <span :class="['rounded-full px-2.5 py-0.5 text-xs font-semibold border', statusClasses(props.booking.supportCase.status)]">
                        {{ props.booking.supportCase.statusLabel }}
                      </span>
                    </div>
                    <p class="text-sm text-on-surface-variant whitespace-pre-wrap font-medium leading-relaxed bg-surface-container-lowest p-3 rounded-lg border border-outline-variant/60">
                      {{ props.booking.supportCase.description }}
                    </p>
                    <p class="text-xs text-on-surface-variant text-right">
                      Diajukan {{ props.booking.supportCase.createdAtLabel }}
                    </p>
                  </div>
                </div>
                <div v-else class="text-center py-8 text-on-surface-variant text-sm">
                  Tidak ada tiket support aktif untuk konsultasi ini.
                </div>
              </div>

              <!-- Refund History -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Riwayat Refund</h2>
                <div v-if="props.booking.refundRequests.length > 0" class="space-y-4">
                  <div
                    v-for="refund in props.booking.refundRequests"
                    :key="refund.id"
                    class="rounded-lg border border-outline-variant bg-surface-container-low p-4 space-y-2"
                  >
                    <div class="flex justify-between items-center">
                      <span class="font-bold text-on-surface">Refund #{{ refund.id }}</span>
                      <span :class="['rounded-full px-2 py-0.5 text-xs font-semibold border', statusClasses(refund.status)]">
                        {{ refund.statusLabel }}
                      </span>
                    </div>
                    <p class="text-sm text-on-surface-variant"><span class="font-semibold">Alasan:</span> {{ refund.reason }}</p>
                    <div class="flex justify-between items-center text-xs text-on-surface-variant mt-2 border-t border-outline-variant/40 pt-2">
                      <span>Diajukan: {{ refund.createdAtLabel }}</span>
                      <span class="font-bold text-on-surface" v-if="refund.amount">Jumlah: Rp {{ numberFormat(refund.amount) }}</span>
                    </div>
                  </div>
                </div>
                <div v-else class="text-center py-6 text-on-surface-variant text-sm">
                  Tidak ada permintaan refund untuk konsultasi ini.
                </div>
              </div>

              <!-- Reschedule Requests -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Permintaan Reschedule</h2>
                <div v-if="props.booking.rescheduleRequests.length > 0" class="space-y-4">
                  <div
                    v-for="req in props.booking.rescheduleRequests"
                    :key="req.id"
                    class="rounded-lg border border-outline-variant bg-surface-container-low p-4 space-y-2"
                  >
                    <div class="flex justify-between items-center">
                      <span class="font-bold text-on-surface">Reschedule #{{ req.id }}</span>
                      <span :class="['rounded-full px-2 py-0.5 text-xs font-semibold border', statusClasses(req.status)]">
                        {{ req.statusLabel }}
                      </span>
                    </div>
                    <p class="text-xs text-on-surface-variant"><span class="font-semibold text-on-surface">Jadwal Lama:</span> {{ req.oldScheduleStr }}</p>
                    <p class="text-xs text-on-surface-variant"><span class="font-semibold text-on-surface">Jadwal Baru:</span> {{ req.newScheduleStr }}</p>
                    <p class="text-sm text-on-surface-variant"><span class="font-semibold text-on-surface">Alasan:</span> {{ req.reason }}</p>
                    <div class="flex justify-between items-center text-xs text-on-surface-variant mt-2 border-t border-outline-variant/40 pt-2">
                      <span>Pengaju: <span class="capitalize font-medium">{{ req.actorRole }}</span></span>
                      <span>Diajukan: {{ req.createdAtLabel }}</span>
                    </div>
                  </div>
                </div>
                <div v-else class="text-center py-6 text-on-surface-variant text-sm">
                  Tidak ada permintaan reschedule untuk konsultasi ini.
                </div>
              </div>
            </div>

            <!-- Documents and Deliverables Tab -->
            <div v-show="activeTab === 'artifacts'" class="space-y-6">
              <!-- Client Preparation -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Brief Persiapan Klien</h2>
                <div class="space-y-4">
                  <div class="grid gap-4 sm:grid-cols-2">
                    <div v-if="props.booking.preparation.brief" class="bg-surface-container-low p-4 rounded-lg border border-outline-variant/60">
                      <h3 class="font-bold text-xs text-on-surface-variant uppercase tracking-wider mb-1">Brief Ringkas</h3>
                      <p class="text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ props.booking.preparation.brief }}</p>
                    </div>
                    <div v-if="props.booking.preparation.goals" class="bg-surface-container-low p-4 rounded-lg border border-outline-variant/60">
                      <h3 class="font-bold text-xs text-on-surface-variant uppercase tracking-wider mb-1">Tujuan Sesi</h3>
                      <p class="text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ props.booking.preparation.goals }}</p>
                    </div>
                  </div>

                  <!-- Preparation Documents Uploaded by User -->
                  <div class="mt-4">
                    <h3 class="font-bold text-sm text-on-surface mb-2">Dokumen Pendukung dari Klien</h3>
                    <div v-if="props.booking.preparation.documents.length > 0" class="divide-y divide-outline-variant/60 border border-outline-variant rounded-lg bg-surface-container-low">
                      <div
                        v-for="doc in props.booking.preparation.documents"
                        :key="doc.id"
                        class="flex items-center justify-between p-3"
                      >
                        <div class="flex items-center gap-2">
                          <FileText class="h-5 w-5 text-primary shrink-0" />
                          <div>
                            <p class="text-sm font-semibold text-on-surface truncate max-w-[200px] sm:max-w-md">{{ doc.name }}</p>
                            <p class="text-xs text-on-surface-variant">{{ doc.sizeLabel }} · {{ doc.createdAtLabel }}</p>
                          </div>
                        </div>
                        <a
                          :href="doc.downloadUrl"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
                          title="Download"
                        >
                          <Download class="h-4 w-4" />
                        </a>
                      </div>
                    </div>
                    <div v-else class="text-center py-4 text-xs text-on-surface-variant italic">
                      Tidak ada dokumen yang diunggah oleh klien.
                    </div>
                  </div>
                </div>
              </div>

              <!-- Expert Outcome and Deliverables -->
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-4">Hasil Konsultasi (Outcome & Deliverables)</h2>
                <div class="space-y-4">
                  <div v-if="props.booking.outcome" class="space-y-4 bg-surface-container-low p-4 rounded-lg border border-outline-variant">
                    <div v-if="props.booking.outcome.summary">
                      <h3 class="font-bold text-xs text-on-surface-variant uppercase tracking-wider mb-1">Rangkuman Sesi</h3>
                      <p class="text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ props.booking.outcome.summary }}</p>
                    </div>
                    <div v-if="props.booking.outcome.recommendations" class="mt-3">
                      <h3 class="font-bold text-xs text-on-surface-variant uppercase tracking-wider mb-1">Rekomendasi Ahli</h3>
                      <p class="text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ props.booking.outcome.recommendations }}</p>
                    </div>
                    <div v-if="props.booking.outcome.publishedBy" class="text-xs text-on-surface-variant text-right border-t border-outline-variant/40 pt-2 mt-4">
                      Dipublikasikan oleh: {{ props.booking.outcome.publishedBy.name }} ({{ props.booking.outcome.publishedAtLabel }})
                    </div>
                  </div>
                  <div v-else class="text-center py-6 text-on-surface-variant text-sm italic">
                    Hasil sesi belum dipublikasikan oleh expert.
                  </div>

                  <!-- Deliverables -->
                  <div class="mt-4">
                    <h3 class="font-bold text-sm text-on-surface mb-2">File Hasil Sesi dari Expert</h3>
                    <div v-if="props.booking.deliverables.length > 0" class="divide-y divide-outline-variant/60 border border-outline-variant rounded-lg bg-surface-container-low">
                      <div
                        v-for="del in props.booking.deliverables"
                        :key="del.id"
                        class="flex items-center justify-between p-3"
                      >
                        <div class="flex items-center gap-2">
                          <FileText class="h-5 w-5 text-success shrink-0" />
                          <div>
                            <p class="text-sm font-semibold text-on-surface truncate max-w-[200px] sm:max-w-md">{{ del.name }}</p>
                            <p class="text-xs text-on-surface-variant">{{ del.sizeLabel }} · {{ del.createdAtLabel }}</p>
                          </div>
                        </div>
                        <a
                          :href="del.downloadUrl"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
                          title="Download"
                        >
                          <Download class="h-4 w-4" />
                        </a>
                      </div>
                    </div>
                    <div v-else class="text-center py-4 text-xs text-on-surface-variant italic">
                      Tidak ada file deliverable yang diunggah oleh expert.
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Timeline/Audit logs tab -->
            <div v-show="activeTab === 'timeline'" class="space-y-6">
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface mb-6">Audit Trail Konsultasi</h2>
                <div v-if="props.booking.activityTimeline.length > 0" class="relative pl-6 border-l border-outline-variant/60 ml-3 space-y-6">
                  <div
                    v-for="event in props.booking.activityTimeline"
                    :key="event.id"
                    class="relative"
                  >
                    <!-- Dot Icon Indicator -->
                    <span class="absolute -left-[35px] top-0 flex h-[18px] w-[18px] items-center justify-center rounded-full bg-surface-container-lowest border border-outline-variant text-primary shadow-modern-sm">
                      <History class="h-3 w-3" />
                    </span>
                    <div class="space-y-1">
                      <p class="text-sm font-bold text-on-surface">{{ event.label }}</p>
                      <p class="text-xs text-on-surface-variant">
                        Oleh: <span class="capitalize font-semibold text-on-surface">{{ event.actorName ?? 'System' }}</span> 
                        <span v-if="event.actorRole" class="text-on-surface-variant"> ({{ event.actorRole }})</span> 
                        · {{ event.occurredAtLabel }}
                      </p>
                    </div>
                  </div>
                </div>
                <div v-else class="text-center py-8 text-on-surface-variant text-sm">
                  Belum ada catatan log aktivitas untuk konsultasi ini.
                </div>
              </div>
            </div>
          </div>

          <!-- Sidebar Panels (Right / Span 1) -->
          <div class="space-y-6">
            <!-- Schedule Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm space-y-4">
              <h2 class="text-base font-bold text-on-surface border-b border-outline-variant/60 pb-2">Detail Jadwal Sesi</h2>
              <div class="space-y-3">
                <div class="flex items-center gap-2.5 text-sm text-on-surface">
                  <Calendar class="h-4 w-4 text-on-surface-variant shrink-0" />
                  <span class="font-medium">{{ props.booking.formattedDate }}</span>
                </div>
                <div class="flex items-center gap-2.5 text-sm text-on-surface">
                  <Clock class="h-4 w-4 text-on-surface-variant shrink-0" />
                  <span class="font-medium">{{ props.booking.timeStr }} ({{ props.booking.durationLabel }})</span>
                </div>
              </div>
            </div>

            <!-- Meeting Link & Platform Panel -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm space-y-4">
              <h2 class="text-base font-bold text-on-surface border-b border-outline-variant/60 pb-2">Tautan Video Call</h2>
              <div v-if="props.booking.meetingLink" class="rounded-lg bg-surface-container-low p-3.5 space-y-2 border border-outline-variant/60">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">
                    Platform: {{ props.booking.meetingPlatformLabel }}
                  </span>
                  <Video class="h-4 w-4 text-primary" />
                </div>
                <a
                  :href="props.booking.meetingLink"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary/10 border border-primary/20 px-3 py-2 text-xs font-bold text-primary hover:bg-primary/20 transition-colors"
                >
                  Buka Link Meeting
                  <ExternalLink class="h-3 w-3" />
                </a>
              </div>
              <div v-else class="text-xs text-on-surface-variant italic mb-3">
                Link meeting belum diatur untuk sesi ini.
              </div>

              <!-- Admin Link Editor Form (Only available for confirmed or in-progress) -->
              <form
                v-if="['confirmed', 'in_progress'].includes(props.booking.status)"
                class="space-y-3 pt-3 border-t border-outline-variant/60"
                @submit.prevent="handleUpdateMeetingLink"
              >
                <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider">Update Link (Administratif)</h3>
                <div>
                  <label class="block text-xs font-medium text-on-surface-variant mb-1">Platform</label>
                  <select
                    v-model="meetingLinkForm.meeting_platform"
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none"
                  >
                    <option value="zoom">Zoom Meeting</option>
                    <option value="google_meet">Google Meet</option>
                    <option value="microsoft_teams">Microsoft Teams</option>
                    <option value="other">Lainnya / Other</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-medium text-on-surface-variant mb-1">URL Meeting Link</label>
                  <input
                    type="url"
                    v-model="meetingLinkForm.meeting_link"
                    placeholder="https://..."
                    class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none"
                    required
                  />
                </div>
                <button
                  type="submit"
                  class="w-full inline-flex items-center justify-center gap-1 rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-on-primary transition-colors hover:bg-primary-hover focus:outline-none disabled:opacity-50"
                  :disabled="meetingLinkForm.processing"
                >
                  Simpan Link
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Dialog / Modal Box for Force Cancel -->
    <div
      v-if="showCancelModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/40 backdrop-blur-sm"
    >
      <div class="w-full max-w-md rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-lg space-y-4">
        <div class="flex items-start gap-3">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-error/10 text-error">
            <XCircle class="h-5 w-5" />
          </span>
          <div>
            <h3 class="text-lg font-bold text-on-surface">Batalkan Sesi Secara Paksa?</h3>
            <p class="text-sm text-on-surface-variant mt-1 leading-relaxed">
              Tindakan ini akan menghentikan siklus hidup sesi dan membatalkan jadwal secara permanen. Jika konsultasi sudah dibayar, otomatisasi refund akan dipicu.
            </p>
          </div>
        </div>

        <form @submit.prevent="handleForceCancel" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-on-surface-variant mb-1">Alasan Pembatalan (Min. 5 Karakter)</label>
            <textarea
              v-model="cancelForm.reason"
              placeholder="Berikan alasan administratif pembatalan paksa ini..."
              rows="3"
              class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none"
              required
            ></textarea>
          </div>

          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface hover:bg-surface-container-low transition-colors"
              @click="showCancelModal = false"
            >
              Kembali
            </button>
            <button
              type="submit"
              class="rounded-lg bg-error px-4 py-2 text-sm font-semibold text-on-error hover:bg-error-hover transition-colors disabled:opacity-50"
              :disabled="cancelForm.reason.length < 5 || cancelForm.processing"
            >
              Ya, Batalkan Paksa
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Dialog / Modal Box for Force Complete -->
    <div
      v-if="showCompleteModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/40 backdrop-blur-sm"
    >
      <div class="w-full max-w-md rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-lg space-y-4">
        <div class="flex items-start gap-3">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-success/10 text-success">
            <CheckCircle2 class="h-5 w-5" />
          </span>
          <div>
            <h3 class="text-lg font-bold text-on-surface">Selesaikan Sesi Secara Paksa?</h3>
            <p class="text-sm text-on-surface-variant mt-1 leading-relaxed">
              Tindakan ini akan memaksakan status janji temu menjadi **Completed**. Gunakan ini hanya jika expert dan user telah menyelesaikan sesi tetapi ada kendala sinkronisasi status otomatis.
            </p>
          </div>
        </div>

        <div class="flex justify-end gap-2">
          <button
            type="button"
            class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold text-on-surface hover:bg-surface-container-low transition-colors"
            @click="showCompleteModal = false"
          >
            Kembali
          </button>
          <button
            type="button"
            class="rounded-lg bg-success px-4 py-2 text-sm font-semibold text-on-success hover:bg-success-hover transition-colors"
            @click="handleForceComplete"
          >
            Ya, Selesaikan
          </button>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script lang="ts">
// Helper function for local number format
const numberFormat = (value: number | string): string => {
  const num = typeof value === "string" ? parseFloat(value) : value;
  return new Intl.NumberFormat("id-ID").format(num);
};
</script>
