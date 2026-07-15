<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import {
  ArrowLeft,
  ArrowRight,
  CalendarDays,
  Check,
  ClipboardList,
  Loader2,
  Package,
  Sparkles,
  X,
} from "lucide-vue-next";
import InputError from "@/Components/InputError.vue";
import type { ConsultationPackage } from "@/types/expert";

interface PackageFormState {
  name: string;
  subcategory_id: number | string;
  tier: string;
  subtitle: string;
  description: string;
  duration_minutes: number | string;
  price: number | string;
  features: string[];
  revisions_count: number | string;
  deliverables: string[];
  follow_up_days: number | string;
  pre_consultation_questions: string[];
  is_popular: boolean;
  sort_order: number;
}

const props = defineProps<{
  isOpen: boolean;
  isEditing: boolean;
  packageItem: ConsultationPackage | null;
  packagesCount: number;
  subcategories: Array<{ id: number; name: string }>;
}>();

const emit = defineEmits<{
  (e: "close"): void;
}>();

const newFeatureInput = ref<string>("");
const newDeliverableInput = ref<string>("");
const newQuestionInput = ref<string>("");
const activeStep = ref<'select-tier' | 'fill-form'>('select-tier');

const form = useForm<PackageFormState>({
  name: "",
  subcategory_id: "",
  tier: "basic",
  subtitle: "",
  description: "",
  duration_minutes: 60,
  price: "",
  features: [],
  revisions_count: 0,
  deliverables: [],
  follow_up_days: 0,
  pre_consultation_questions: [],
  is_popular: false,
  sort_order: 0,
});

const packageTiers = [
  { value: "basic", label: "Basic", color: "gray", desc: "Sesi tanya-jawab singkat, verifikasi instan, atau pertanyaan spesifik" },
  { value: "standard", label: "Standard", color: "blue", desc: "Memerlukan analisis, telaah dokumen, atau pemecahan masalah moderat" },
  { value: "advanced", label: "Advanced", color: "purple", desc: "Solusi komprehensif, arahan mendalam, atau strategi tingkat tinggi" },
  { value: "custom", label: "Custom", color: "orange", desc: "Paket khusus yang disesuaikan sepenuhnya dengan kebutuhan unik Anda" },
];

const selectTier = (tierValue: string): void => {
  form.tier = tierValue;
  
  if (tierValue === 'basic') {
    form.name = "Sesi Basic: Konsultasi Ringan";
    form.duration_minutes = 30;
    form.revisions_count = 0;
    form.follow_up_days = 0;
    form.subtitle = "Untuk masalah ringan / tanya jawab spesifik";
    form.description = "Sesi konsultasi intensif singkat untuk menjawab pertanyaan spesifik, melakukan review cepat, atau memberikan panduan singkat mengenai masalah Anda.";
    form.features = ["Tanya jawab langsung", "Sesi via video call", "Review singkat"];
    form.deliverables = [];
  } else if (tierValue === 'standard') {
    form.name = "Sesi Standard: Analisis Mendalam";
    form.duration_minutes = 60;
    form.revisions_count = 1;
    form.follow_up_days = 3;
    form.subtitle = "Untuk analisis masalah sedang / butuh telaah dokumen";
    form.description = "Sesi konsultasi standard untuk membedah masalah yang dihadapi, melakukan analisis mendalam terhadap dokumen/kasus Anda, serta menyusun rencana aksi penyelesaian.";
    form.features = ["Analisis studi kasus / dokumen", "Diskusi solusi taktis", "Rangkuman sesi", "Tanya jawab detail"];
    form.deliverables = ["Dokumen rangkuman / Action plan ringkas"];
  } else if (tierValue === 'advanced') {
    form.name = "Sesi Advanced: Arahan Strategis";
    form.duration_minutes = 90;
    form.revisions_count = 2;
    form.follow_up_days = 7;
    form.subtitle = "Untuk masalah kompleks & butuh pendampingan strategis";
    form.description = "Layanan konsultasi tingkat lanjut untuk merumuskan strategi komprehensif, memecahkan masalah sistemik yang kompleks, dan memberikan rekomendasi serta dokumen panduan lengkap.";
    form.features = ["Bedah strategi & arsitektur sistem", "Rekomendasi taktis & strategis", "Support purna jual (follow-up)", "Prioritas penjadwalan"];
    form.deliverables = ["Dokumen panduan strategis (PDF)", "Template / checklist pendukung"];
  } else if (tierValue === 'custom') {
    form.name = "Paket Kustom: Layanan Khusus";
    form.duration_minutes = 60;
    form.revisions_count = 3;
    form.follow_up_days = 14;
    form.subtitle = "Layanan khusus sesuai kesepakatan dan kebutuhan unik Anda";
    form.description = "Paket konsultasi kustom yang dirancang khusus untuk memfasilitasi kebutuhan korporasi, integrasi proyek tertentu, atau pendampingan khusus jangka panjang.";
    form.features = ["Komunikasi prioritas", "Cakupan kerja fleksibel", "Pendampingan intensif"];
    form.deliverables = ["Hasil akhir sesuai kesepakatan"];
  }

  activeStep.value = 'fill-form';
};

const addFeature = (): void => {
  const trimmed = newFeatureInput.value.trim();
  if (trimmed) {
    form.features.push(trimmed);
    newFeatureInput.value = "";
  }
};

const removeFeature = (index: number): void => {
  form.features.splice(index, 1);
};

const addDeliverable = (): void => {
  const trimmed = newDeliverableInput.value.trim();
  if (trimmed) {
    form.deliverables.push(trimmed);
    newDeliverableInput.value = "";
  }
};

const removeDeliverable = (index: number): void => {
  form.deliverables.splice(index, 1);
};

const submitForm = (): void => {
  if (props.isEditing && props.packageItem) {
    form.put(route("expert.packages.update", props.packageItem.id), {
      preserveScroll: true,
      onSuccess: () => emit("close"),
    });
  } else {
    form.post(route("expert.packages.store"), {
      preserveScroll: true,
      onSuccess: () => emit("close"),
    });
  }
};

const getBadgeColorClass = (color?: string | null): string => {
  switch (color) {
    case "blue":
      return "bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20";
    case "purple":
      return "bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20";
    case "orange":
      return "bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20";
    default:
      return "bg-surface-container-high text-on-surface-variant border-outline-variant";
  }
};

const getSubcategoryLabel = (id: number | string): string => {
  const sc = props.subcategories.find(x => x.id === Number(id));
  return sc ? sc.name : String(id);
};

const getTierLabel = (tierValue: string): string => {
  const t = packageTiers.find(x => x.value === tierValue);
  return t ? `${t.label}` : tierValue;
};

const getTierColor = (tierValue: string): string => {
  const t = packageTiers.find(x => x.value === tierValue);
  return t ? t.color : 'gray';
};

const getTipBannerClass = (tier: string): string => {
  switch (tier) {
    case 'basic': return 'bg-surface-container-low/40 border-outline-variant';
    case 'standard': return 'bg-blue-500/5 border-blue-500/10';
    case 'advanced': return 'bg-purple-500/5 border-purple-500/10';
    case 'custom': return 'bg-amber-500/5 border-amber-500/10';
    default: return 'bg-surface-container-low/40 border-outline-variant';
  }
};

const getTipIconClass = (tier: string): string => {
  switch (tier) {
    case 'basic': return 'text-on-surface-variant';
    case 'standard': return 'text-blue-500';
    case 'advanced': return 'text-purple-500';
    case 'custom': return 'text-amber-500';
    default: return 'text-on-surface-variant';
  }
};

const getTipTitleClass = (tier: string): string => {
  switch (tier) {
    case 'basic': return 'text-on-surface';
    case 'standard': return 'text-blue-700 dark:text-blue-300';
    case 'advanced': return 'text-purple-700 dark:text-purple-300';
    case 'custom': return 'text-amber-700 dark:text-amber-300';
    default: return 'text-on-surface';
  }
};

const getTipText = (tier: string): string => {
  switch (tier) {
    case 'basic': return 'Sesi tanya-jawab singkat (30 menit). Disarankan tanpa revisi, deliverables, atau follow-up untuk menghemat waktu.';
    case 'standard': return 'Sesi analisis menengah (60 menit). Ideal dengan 1x revisi, 3 hari follow-up, dan minimal 1 deliverable berupa rangkuman diskusi.';
    case 'advanced': return 'Sesi komprehensif (90 menit). Sangat disarankan memiliki deliverables terstruktur (misal: dokumen strategi PDF) dan masa follow-up 7 hari.';
    case 'custom': return 'Paket fleksibel untuk negosiasi korporat atau pendampingan jangka panjang. Tentukan harga dan benefit sesuai kesepakatan.';
    default: return '';
  }
};

const addQuestion = (): void => {
  const trimmed = newQuestionInput.value.trim();
  if (trimmed) {
    form.pre_consultation_questions.push(trimmed);
    newQuestionInput.value = "";
  }
};

const removeQuestion = (index: number): void => {
  form.pre_consultation_questions.splice(index, 1);
};

watch(() => props.isOpen, (newVal) => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = newVal ? "hidden" : "";
  }
  if (newVal) {
    if (props.isEditing && props.packageItem) {
      form.clearErrors();
      form.name = props.packageItem.name;
      form.subcategory_id = props.packageItem.subcategoryId ?? "";
      form.tier = props.packageItem.tier ?? props.packageItem.key ?? props.packageItem.difficultyLevel ?? "basic";
      form.subtitle = props.packageItem.subtitle ?? "";
      form.description = props.packageItem.description ?? "";
      form.duration_minutes = props.packageItem.durationMinutes ?? 60;
      form.price = props.packageItem.price;
      form.features = [...(props.packageItem.features ?? [])];
      form.revisions_count = props.packageItem.revisionsCount ?? 0;
      form.deliverables = [...(props.packageItem.deliverables ?? [])];
      form.follow_up_days = props.packageItem.followUpDays ?? 0;
      form.pre_consultation_questions = [...(props.packageItem.preConsultationQuestions ?? [])];
      form.is_popular = props.packageItem.isPopular ?? props.packageItem.popular ?? false;
      form.sort_order = props.packageItem.sortOrder ?? 0;
      newFeatureInput.value = "";
      newDeliverableInput.value = "";
      newQuestionInput.value = "";
      activeStep.value = 'fill-form';
    } else {
      form.reset();
      form.clearErrors();
      form.subcategory_id = props.subcategories[0]?.id || "";
      form.tier = "basic";
      form.duration_minutes = 60;
      form.sort_order = props.packagesCount + 1;
      form.revisions_count = 0;
      form.deliverables = [];
      form.follow_up_days = 0;
      form.pre_consultation_questions = [];
      newFeatureInput.value = "";
      newDeliverableInput.value = "";
      newQuestionInput.value = "";
      activeStep.value = 'select-tier';
    }
  }
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-100 flex items-center justify-center p-4 sm:p-6">
        <!-- Backdrop -->
        <div
          class="absolute inset-0 bg-on-surface/40 dark:bg-black/60 backdrop-blur-sm transition-opacity"
          @click="emit('close')"></div>

        <!-- Modal Container -->
        <div
          class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-lg transition-all">
          <!-- Header Bar -->
          <div class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-6 py-5">
            <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <Package class="h-5 w-5" />
              </div>
              <div>
                <h2 class="text-lg font-bold tracking-tight text-on-surface">
                  {{ isEditing ? 'Edit Paket Konsultasi' : activeStep === 'select-tier' ? 'Pilih Tingkatan Layanan' : 'Isi Rincian Paket Baru' }}
                </h2>
                <p class="mt-0.5 text-xs text-on-surface-variant">
                  {{ activeStep === 'select-tier' ? 'Pilih tingkatan paket sesuai segmentasi tingkat kesulitan masalah.' : 'Isi rincian paket layanan konsultasi yang ingin Anda tawarkan kepada klien.' }}
                </p>
              </div>
            </div>
            <button
              type="button"
              aria-label="Tutup modal"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface"
              @click="emit('close')">
              <X class="h-5 w-5" />
            </button>
          </div>

          <!-- STEP 1: SELECT TIER (Create mode only) -->
          <div v-if="!isEditing && activeStep === 'select-tier'" class="flex-1 overflow-y-auto p-6 space-y-6">
            <div class="text-center max-w-md mx-auto space-y-1.5 pb-2">
              <h3 class="text-base font-bold text-on-surface">Tier paket konsultasi apa yang ingin Anda buat?</h3>
              <p class="text-xs text-on-surface-variant leading-relaxed">
                Setiap tier memiliki karakter konsultasi dan perkiraan durasi default yang dapat mempermudah Anda dalam menyusun penawaran.
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <button
                v-for="tier in packageTiers"
                :key="tier.value"
                type="button"
                class="group relative flex flex-col items-start rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 text-left transition-all hover:border-primary hover:shadow-modern-md active:scale-[0.99]"
                @click="selectTier(tier.value)"
              >
                <span
                  class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-0.5 text-[10px] font-bold border mb-3 uppercase tracking-wider"
                  :class="getBadgeColorClass(tier.color)"
                >
                  {{ tier.label }}
                </span>
                <h4 class="font-bold text-on-surface group-hover:text-primary transition-colors text-sm">
                  {{ tier.value === 'basic' ? 'Basic (Konsultasi Ringan)' : tier.value === 'standard' ? 'Standard (Analisis Sedang)' : tier.value === 'advanced' ? 'Advanced (Arahan Kompleks)' : 'Custom (Layanan Khusus)' }}
                </h4>
                <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                  {{ tier.desc }}
                </p>
                
                <span class="absolute bottom-5 right-5 text-on-surface-variant/40 group-hover:text-primary transition-colors">
                  <ArrowRight class="h-4 w-4" />
                </span>
              </button>
            </div>
          </div>

          <!-- STEP 2: FORM CONTENT -->
          <form v-else id="package-form" class="flex-1 overflow-y-auto p-6 space-y-6" @submit.prevent="submitForm">
            <!-- Header Navigation & Tier Banner -->
            <div class="space-y-4">
              <div v-if="!isEditing" class="flex items-center justify-between">
                <button
                  type="button"
                  class="group inline-flex items-center gap-1.5 text-xs font-semibold text-on-surface-variant hover:text-primary transition-colors"
                  @click="activeStep = 'select-tier'"
                >
                  <ArrowLeft class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" />
                  Kembali ke Pilihan Tier
                </button>

                <div class="flex items-center gap-1.5">
                  <span class="text-xs text-on-surface-variant">Tier Terpilih:</span>
                  <span 
                    class="rounded-lg px-2 py-0.5 text-[10px] font-bold border uppercase tracking-wider"
                    :class="getBadgeColorClass(getTierColor(form.tier))"
                  >
                    {{ form.tier }}
                  </span>
                </div>
              </div>

              <!-- Contextual Tier Tip Banner -->
              <div 
                v-if="form.tier" 
                class="rounded-xl border p-4 text-xs leading-relaxed transition-all duration-300"
                :class="getTipBannerClass(form.tier)"
              >
                <div class="flex gap-2.5 items-start">
                  <Sparkles class="h-4 w-4 shrink-0" :class="getTipIconClass(form.tier)" />
                  <div>
                    <p class="font-bold mb-0.5" :class="getTipTitleClass(form.tier)">
                      Rekomendasi Konfigurasi Tier {{ form.tier.toUpperCase() }}
                    </p>
                    <p class="text-on-surface-variant">
                      {{ getTipText(form.tier) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- CARD PANEL 1: INFORMASI UTAMA -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-low/20 p-5 space-y-5">
              <h3 class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5 border-b border-outline-variant/60 pb-2">
                <Package class="h-4 w-4" />
                Detail Utama Paket
              </h3>

              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <!-- Subkategori -->
                <div class="sm:col-span-1">
                  <label for="pkg_subcategory" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Subkategori Layanan <span class="text-error">*</span>
                  </label>
                  <div v-if="props.isEditing" class="flex items-center justify-between rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm text-on-surface">
                    <span class="font-semibold text-on-surface">
                      {{ getSubcategoryLabel(form.subcategory_id) }}
                    </span>
                    <span class="rounded-lg px-2 py-0.5 text-[9px] font-bold border uppercase tracking-wider shrink-0 bg-surface-container-high text-on-surface-variant">
                      Terkunci
                    </span>
                  </div>
                  <select
                    v-else
                    id="pkg_subcategory"
                    v-model="form.subcategory_id"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    required>
                    <option v-for="sc in props.subcategories" :key="sc.id" :value="sc.id">
                      {{ sc.name }}
                    </option>
                  </select>
                  <InputError :message="form.errors.subcategory_id" class="mt-1" />
                </div>

                <!-- Package Name -->
                <div class="sm:col-span-1">
                  <label for="pkg_name" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Nama Paket <span class="text-error">*</span>
                  </label>
                  <input
                    id="pkg_name"
                    v-model="form.name"
                    type="text"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Contoh: Basic Strategy Review"
                    required />
                    <InputError :message="form.errors.name" class="mt-1" />
                </div>

                <!-- Package Tier (Locked Visual Display) -->
                <div>
                  <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Tier Layanan <span class="text-secondary">(Terkunci)</span>
                  </label>
                  <div class="flex items-center justify-between rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm text-on-surface">
                    <span class="font-semibold text-on-surface flex items-center gap-1.5">
                      <Package class="h-4 w-4 text-primary/70 shrink-0" />
                      {{ getTierLabel(form.tier) }}
                    </span>
                    <span 
                      class="rounded-lg px-2 py-0.5 text-[9px] font-bold border uppercase tracking-wider shrink-0"
                      :class="getBadgeColorClass(getTierColor(form.tier))"
                    >
                      {{ form.tier }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Subtitle -->
              <div>
                <label for="pkg_subtitle" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                  Subtitle / Ringkasan Singkat
                </label>
                <input
                  id="pkg_subtitle"
                  v-model="form.subtitle"
                  type="text"
                  class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                  placeholder="Contoh: Untuk analisis masalah ringan / tanya jawab spesifik" />
                <InputError :message="form.errors.subtitle" class="mt-1" />
              </div>

              <!-- Description -->
              <div>
                <label for="pkg_desc" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                  Deskripsi Lengkap
                </label>
                <textarea
                  id="pkg_desc"
                  v-model="form.description"
                  rows="3"
                  class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                  placeholder="Jelaskan secara rinci apa saja yang didapatkan klien pada sesi paket ini..."></textarea>
                <InputError :message="form.errors.description" class="mt-1" />
              </div>
            </div>

            <!-- CARD PANEL 2: DURASI & BIAYA -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-low/20 p-5 space-y-5">
              <h3 class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5 border-b border-outline-variant/60 pb-2">
                <CalendarDays class="h-4 w-4" />
                Ketentuan Sesi & Harga
              </h3>

              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <!-- Duration Minutes -->
                <div>
                  <label for="pkg_duration" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Durasi Sesi (Menit) <span class="text-error">*</span>
                  </label>
                  <div class="relative">
                    <input
                      id="pkg_duration"
                      v-model="form.duration_minutes"
                      type="number"
                      min="15"
                      step="15"
                      class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-4 pr-12 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                      placeholder="60"
                      required />
                    <span class="absolute inset-y-0 right-4 flex items-center text-xs font-medium text-on-surface-variant/60 pointer-events-none">
                      Menit
                    </span>
                  </div>
                  <InputError :message="form.errors.duration_minutes" class="mt-1" />
                </div>

                <!-- Price -->
                <div>
                  <label for="pkg_price" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Harga Paket (Rp) <span class="text-error">*</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-4 flex items-center text-sm font-semibold text-on-surface-variant/70 pointer-events-none">
                      Rp
                    </span>
                    <input
                      id="pkg_price"
                      v-model="form.price"
                      type="number"
                      min="0"
                      step="1000"
                      class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-10 pr-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                      placeholder="0"
                      required />
                  </div>
                  <InputError :message="form.errors.price" class="mt-1" />
                </div>
              </div>
            </div>

            <!-- CARD PANEL 3: FITUR & CAKUPAN KERJA -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-low/20 p-5 space-y-6">
              <h3 class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5 border-b border-outline-variant/60 pb-2">
                <ClipboardList class="h-4 w-4" />
                Benefit & Cakupan Kerja (Scope of Work)
              </h3>

              <!-- Features list input -->
              <div class="space-y-3">
                <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Fitur & Cakupan Layanan
                </label>
                <div class="flex gap-2">
                  <input
                    v-model="newFeatureInput"
                    type="text"
                    class="block flex-1 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Tambah poin fitur (contoh: Review CV 30 menit)"
                    @keydown.enter.prevent="addFeature" />
                  <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:border-primary hover:text-primary shrink-0"
                    @click="addFeature">
                    Tambah
                  </button>
                </div>
                <div v-if="form.features.length > 0" class="space-y-2">
                  <div
                    v-for="(feat, idx) in form.features"
                    :key="idx"
                    class="flex items-center justify-between rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-4 py-2 text-xs text-on-surface">
                    <span class="flex items-center gap-2 font-medium">
                      <Check class="h-3.5 w-3.5 text-primary shrink-0" />
                      {{ feat }}
                    </span>
                    <button
                      type="button"
                      class="rounded-lg p-1 text-on-surface-variant hover:bg-surface-container-low hover:text-error transition-colors"
                      @click="removeFeature(idx)">
                      <X class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <InputError :message="form.errors.features" class="mt-1" />
              </div>

              <!-- Scope details (Revisions & Follow-up) -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 pt-2 border-t border-outline-variant/40">
                <!-- Revisions Count -->
                <div>
                  <label for="pkg_revisions" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Jumlah Revisi
                  </label>
                  <div class="relative">
                    <input
                      id="pkg_revisions"
                      v-model.number="form.revisions_count"
                      type="number"
                      min="0"
                      class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-4 pr-12 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                      placeholder="0" />
                    <span class="absolute inset-y-0 right-4 flex items-center text-xs font-medium text-on-surface-variant/60 pointer-events-none">
                      Kali
                    </span>
                  </div>
                  <p class="mt-1 text-[10px] text-on-surface-variant/70 leading-relaxed">Berapa kali klien dapat meminta perbaikan hasil konsultasi.</p>
                  <InputError :message="form.errors.revisions_count" class="mt-1" />
                </div>

                <!-- Follow-up Days -->
                <div>
                  <label for="pkg_followup" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">
                    Dukungan Follow-up
                  </label>
                  <div class="relative">
                    <input
                      id="pkg_followup"
                      v-model.number="form.follow_up_days"
                      type="number"
                      min="0"
                      class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-4 pr-12 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                      placeholder="0" />
                    <span class="absolute inset-y-0 right-4 flex items-center text-xs font-medium text-on-surface-variant/60 pointer-events-none">
                      Hari
                    </span>
                  </div>
                  <p class="mt-1 text-[10px] text-on-surface-variant/70 leading-relaxed">Masa pendampingan tanya-jawab setelah sesi berakhir.</p>
                  <InputError :message="form.errors.follow_up_days" class="mt-1" />
                </div>
              </div>

              <!-- Deliverables input & list -->
              <div class="space-y-3 pt-3 border-t border-outline-variant/40">
                <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Deliverables (Hasil Akhir/Output)
                </label>
                <div class="flex gap-2">
                  <input
                    v-model="newDeliverableInput"
                    type="text"
                    class="block flex-1 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Contoh: Dokumen cetak biru strategi (PDF)"
                    @keydown.enter.prevent="addDeliverable" />
                  <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:border-primary hover:text-primary shrink-0"
                    @click="addDeliverable">
                    Tambah
                  </button>
                </div>
                <div v-if="form.deliverables.length > 0" class="space-y-2">
                  <div
                    v-for="(item, idx) in form.deliverables"
                    :key="idx"
                    class="flex items-center justify-between rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-4 py-2 text-xs text-on-surface">
                    <span class="flex items-center gap-2 font-medium">
                      <ClipboardList class="h-3.5 w-3.5 text-amber-600 dark:text-amber-400 shrink-0" />
                      {{ item }}
                    </span>
                    <button
                      type="button"
                      class="rounded-lg p-1 text-on-surface-variant hover:bg-surface-container-low hover:text-error transition-colors"
                      @click="removeDeliverable(idx)">
                      <X class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <InputError :message="form.errors.deliverables" class="mt-1" />
              </div>
            </div>


            <!-- CARD PANEL 3.5: FORM PRE-KONSULTASI -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-low/20 p-5 space-y-5">
              <h3 class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5 border-b border-outline-variant/60 pb-2">
                <ClipboardList class="h-4 w-4" />
                Pertanyaan Pra-Konsultasi (Opsional)
              </h3>
              <p class="text-xs text-on-surface-variant leading-relaxed">
                Tulis pertanyaan yang wajib dijawab klien sebelum sesi dimulai agar Anda dapat mempelajari kebutuhan mereka lebih awal (maksimal 255 karakter per pertanyaan).
              </p>

              <div class="space-y-3">
                <div class="flex gap-2">
                  <input
                    v-model="newQuestionInput"
                    type="text"
                    class="block flex-1 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    placeholder="Contoh: Lampirkan link repositori GitHub Anda jika ada"
                    @keydown.enter.prevent="addQuestion" />
                  <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2.5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container hover:border-primary hover:text-primary shrink-0"
                    @click="addQuestion">
                    Tambah
                  </button>
                </div>

                <div v-if="form.pre_consultation_questions.length > 0" class="space-y-2">
                  <div
                    v-for="(q, idx) in form.pre_consultation_questions"
                    :key="idx"
                    class="flex items-center justify-between rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-4 py-2 text-xs text-on-surface">
                    <span class="flex items-center gap-2 font-medium">
                      <span class="text-primary font-bold">{{ idx + 1 }}.</span>
                      {{ q }}
                    </span>
                    <button
                      type="button"
                      class="rounded-lg p-1 text-on-surface-variant hover:bg-surface-container-low hover:text-error transition-colors"
                      @click="removeQuestion(idx)">
                      <X class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <InputError :message="form.errors.pre_consultation_questions" class="mt-1" />
              </div>
            </div>

            <!-- CARD PANEL 4: PENGATURAN TAMPILAN -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-low/20 p-5 space-y-4">
              <h3 class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5 border-b border-outline-variant/60 pb-2">
                <Sparkles class="h-4 w-4 text-amber-500" />
                Opsi & Pengaturan Tampilan
              </h3>

              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 items-center">
                <label class="flex items-center gap-3 cursor-pointer select-none">
                  <input
                    v-model="form.is_popular"
                    type="checkbox"
                    class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary" />
                  <span class="text-sm font-semibold text-on-surface flex items-center gap-1.5">
                    Tandai sebagai Paket Populer
                  </span>
                </label>

                <div>
                  <label for="pkg_sort" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1">
                    Urutan Tampil (Sort Order)
                  </label>
                  <input
                    id="pkg_sort"
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                </div>
              </div>
            </div>
          </form>

          <!-- Footer Bar -->
          <div class="flex shrink-0 items-center justify-end gap-3 border-t border-outline-variant bg-surface-container-low px-6 py-4">
            <button
              type="button"
              class="inline-flex h-11 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-5 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high"
              @click="emit('close')">
              Batal
            </button>
            <button
              v-if="isEditing || activeStep === 'fill-form'"
              type="submit"
              form="package-form"
              :disabled="form.processing"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary disabled:opacity-50">
              <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
              <span>{{ isEditing ? 'Simpan Perubahan' : 'Buat Paket' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
