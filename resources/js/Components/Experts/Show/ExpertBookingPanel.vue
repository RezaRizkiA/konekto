<script setup lang="ts">
import { ref } from "vue";
import { Icon } from "@iconify/vue";
import type { AvailableSlot, ConsultationPackage, ExpertShow } from "@/types";

const expandedPackages = ref<Record<number, boolean>>({});
const toggleExpandPackage = (id: number): void => {
  expandedPackages.value[id] = !expandedPackages.value[id];
};

interface PageErrors {
  consultation_package_id?: string;
  date?: string;
  start_time?: string;
  description?: string;
}

interface ScheduleSummary {
  date: string;
  time: string;
  price: string;
}

import { computed } from "vue";

const props = defineProps<{
  expert: ExpertShow;
  packages: ConsultationPackage[];
  selectedSkillId: number | null;
  selectedSubcategoryId: number | null;
  selectedPackage: ConsultationPackage | null;
  selectedSlotIndex: number | null;
  selectedSlot: AvailableSlot | null;
  bookingNote: string;
  preConsultationAnswers: Record<string, string>;
  isBooking: boolean;
  availableSlots: AvailableSlot[];
  isLoadingSlots: boolean;
  slotLoadError: string | null;
  slotSelectionNotice: string | null;
  visibleSlots: AvailableSlot[];
  hiddenSlotCount: number;
  selectedScheduleSummary: ScheduleSummary | null;
  errors: PageErrors;
  isAuthenticated: boolean;
  requiresEmailVerification: boolean;
  verificationLinkSent: boolean;
  verificationProcessing: boolean;
  mode: "desktop" | "modal";
}>();

const emit = defineEmits<{
  "select-package": [pkg: ConsultationPackage];
  "quick-select-slot": [payload: { pkg: ConsultationPackage; slot: AvailableSlot }];
  "clear-package": [];
  "select-slot-index": [index: number];
  "select-skill-id": [id: number];
  "select-subcategory-id": [id: number];
  "open-calendar": [];
  "retry-load-slots": [];
  "update:booking-note": [note: string];
  "resend-verification": [];
  "open-verification-page": [];
  "confirm-booking": [];
}>();

const selectedSkill = computed(() => {
  return props.expert.skills?.find(s => s.id === props.selectedSkillId) || null;
});

const uniqueSubcategories = computed(() => {
  const map = new Map<number, { id: number; name: string }>();
  props.expert.skills.forEach(s => {
    if (s.subcategoryId) {
      map.set(s.subcategoryId, { id: s.subcategoryId, name: s.subcategoryName || '' });
    }
  });
  return Array.from(map.values());
});

const skillsInSelectedSubcategory = computed(() => {
  if (!props.selectedSubcategoryId) return [];
  return props.expert.skills.filter(s => s.subcategoryId === props.selectedSubcategoryId);
});

const selectedSubcategoryName = computed(() => {
  const sub = uniqueSubcategories.value.find(s => s.id === props.selectedSubcategoryId);
  return sub ? sub.name : '';
});

const filteredPackages = computed<ConsultationPackage[]>(() => {
  if (props.selectedSubcategoryId === null) {
    return [];
  }
  return props.packages.filter(pkg => pkg.subcategoryId === props.selectedSubcategoryId);
});

const localDateIso = (date: Date): string => {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
};

const formatNearestSlotLabel = (slot: AvailableSlot): string => {
  const now = new Date();
  const tomorrow = new Date(now);
  tomorrow.setDate(now.getDate() + 1);

  if (slot.dateIso === localDateIso(now)) {
    return `Hari ini ${slot.startTime} WIB`;
  }

  if (slot.dateIso === localDateIso(tomorrow)) {
    return `Besok ${slot.startTime} WIB`;
  }

  const date = new Date(`${slot.dateIso}T00:00:00`);
  const dateLabel = new Intl.DateTimeFormat("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "short",
  }).format(date);

  return `${dateLabel} ${slot.startTime} WIB`;
};

const isMatchedFromUrl = computed<boolean>(() => {
  if (typeof window === "undefined" || !props.selectedSkillId) {
    return false;
  }
  const url = new URL(window.location.href);
  const skillParam = url.searchParams.get("skills");
  const subcategoryParam = url.searchParams.get("subcategory");
  const categoryParam = url.searchParams.get("category");

  const skillObj = props.expert.skills.find(s => s.id === props.selectedSkillId);
  if (!skillObj) return false;

  if (skillParam && skillParam.split(",").includes(skillObj.slug)) return true;
  if (subcategoryParam && skillObj.subcategorySlug === subcategoryParam) return true;
  if (categoryParam && skillObj.categorySlug === categoryParam) return true;

  return false;
});

const updateBookingNote = (event: Event): void => {
  emit("update:booking-note", (event.target as HTMLTextAreaElement).value);
};
</script>

<template>
  <div
    class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm"
    :class="
      props.mode === 'desktop'
        ? 'max-h-[calc(100dvh-8rem)] overflow-y-auto overscroll-contain scrollbar-thin'
        : ''
    ">
    <template v-if="props.selectedPackage === null">
      <div class="space-y-4 p-6">
        <div>
          <h3 class="text-lg font-bold text-primary">Pilih Paket Konsultasi</h3>
          <p class="mt-1 text-xs text-secondary">
            Pilih layanan berdasarkan tingkat kebutuhan dan kompleksitas
            masalah.
          </p>
        </div>

        <div class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-secondary">
            Alur booking
          </p>
          <ol class="mt-3 grid gap-2 text-xs font-semibold text-on-surface-variant">
            <li class="flex items-center gap-2">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-primary text-[10px] font-bold text-on-primary">1</span>
              Pilih bidang dan paket konsultasi
            </li>
            <li class="flex items-center gap-2">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-primary text-[10px] font-bold text-on-primary">2</span>
              Ambil jadwal yang tersedia
            </li>
            <li class="flex items-center gap-2">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-primary text-[10px] font-bold text-on-primary">3</span>
              Bayar lalu masuk ke ruang booking
            </li>
          </ol>

        </div>

        <!-- Bidang Layanan Selection (Subcategory) -->
        <div class="space-y-2 rounded-xl border border-outline-variant bg-surface-container-low/30 p-4">
          <label for="booking_subcategory" class="block text-xs font-bold uppercase tracking-wider text-primary">
            Pilih Bidang Layanan <span class="text-error">*</span>
          </label>
          <select
            id="booking_subcategory"
            :value="props.selectedSubcategoryId ?? ''"
            class="block w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
            @change="emit('select-subcategory-id', Number(($event.target as HTMLSelectElement).value))"
          >
            <option value="" disabled>-- Pilih Bidang Layanan --</option>
            <option v-for="sub in uniqueSubcategories" :key="sub.id" :value="sub.id">
              {{ sub.name }}
            </option>
          </select>

          <!-- Secondary Selector: Topik Spesifik (Skill) - Only shown if there are multiple skills in this subcategory -->
          <template v-if="props.selectedSubcategoryId !== null && skillsInSelectedSubcategory.length > 1">
            <div class="pt-3 border-t border-outline-variant/30 mt-3 space-y-2">
              <label for="booking_skill" class="block text-[11px] font-bold uppercase tracking-wider text-secondary">
                Topik Spesifik Konsultasi <span class="text-error">*</span>
              </label>
              <select
                id="booking_skill"
                :value="props.selectedSkillId ?? ''"
                class="block w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                @change="emit('select-skill-id', Number(($event.target as HTMLSelectElement).value))"
              >
                <option v-for="skill in skillsInSelectedSubcategory" :key="skill.id" :value="skill.id">
                  {{ skill.name }}
                </option>
              </select>
            </div>
          </template>

          <div v-if="isMatchedFromUrl" class="mt-2 flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
            <Icon icon="solar:verified-check-bold" class="h-3.5 w-3.5 shrink-0 text-emerald-500" />
            <span>Terpilih otomatis sesuai filter pencarian Anda</span>
          </div>
          <div v-else-if="props.selectedSubcategoryId !== null && uniqueSubcategories.length > 1" class="mt-2 flex items-center gap-1.5 text-[11px] text-secondary">
            <Icon icon="solar:info-circle-bold-duotone" class="h-3.5 w-3.5 shrink-0 text-primary" />
            <span>Layanan default terpilih. Anda dapat mengganti pilihan di atas.</span>
          </div>
        </div>

        <div v-if="props.selectedSubcategoryId === null" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-outline-variant py-8 px-4 text-center">
          <Icon icon="solar:info-circle-bold-duotone" class="h-8 w-8 text-primary/70 mb-2" />
          <p class="text-sm font-semibold text-on-surface">Pilih Bidang Layanan Terlebih Dahulu</p>
          <p class="text-xs text-secondary mt-1 max-w-[240px]">
            Paket layanan yang tersedia akan disesuaikan dengan bidang layanan yang Anda pilih.
          </p>
        </div>

        <div v-else-if="filteredPackages.length === 0" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-outline-variant py-10 px-6 text-center">
          <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/10 text-amber-500 mb-3 animate-pulse">
            <Icon icon="solar:sad-square-bold-duotone" class="h-6 w-6" />
          </div>
          <p class="text-sm font-bold text-on-surface">Paket Layanan Belum Tersedia</p>
          <p class="text-xs text-secondary mt-1.5 max-w-[250px] leading-relaxed">
            Expert belum mengatur paket layanan konsultasi untuk bidang <span class="font-semibold text-primary">"{{ selectedSubcategoryName }}"</span>.
          </p>
          <div class="mt-4 rounded-lg bg-surface-container px-3 py-2 border border-outline-variant text-[11px] text-on-surface-variant flex items-center gap-1.5 max-w-[260px] text-left">
            <Icon icon="solar:info-circle-bold-duotone" class="h-4 w-4 shrink-0 text-amber-500" />
            <span>Anda dapat memilih bidang layanan lain yang tersedia di atas.</span>
          </div>
        </div>

        <div v-else class="space-y-4">
          <article
            v-for="pkg in filteredPackages"
            :key="pkg.id"
            class="group relative rounded-xl border bg-surface-container-lowest p-4 transition-colors"
            :class="
              pkg.popular
                ? 'border-2 border-primary'
                : 'border-outline-variant hover:border-primary'
            ">
            <div
              v-if="pkg.popular"
              class="absolute -top-3 left-4 rounded-full bg-primary px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-on-primary">
              Populer
            </div>

            <div :class="pkg.popular ? 'mb-3 mt-1' : 'mb-3'">
              <h4
                class="font-label-md font-bold text-primary transition-colors group-hover:text-primary">
                {{ pkg.name }}
              </h4>

              <p v-if="pkg.subtitle" class="mt-0.5 text-[11px] text-secondary">
                {{ pkg.subtitle }}
              </p>
            </div>

            <!-- Package Description (Collapsible Line-Clamp) -->
            <div v-if="pkg.description" class="mb-4 text-[11px] leading-relaxed text-on-surface-variant bg-surface-container-low/30 rounded-lg p-2.5 border border-outline-variant/40">
              <p :class="expandedPackages[pkg.id] ? '' : 'line-clamp-2'">
                {{ pkg.description }}
              </p>
              <button
                v-if="pkg.description.length > 85"
                type="button"
                class="mt-1 font-semibold text-primary hover:underline text-[10px]"
                @click.stop="toggleExpandPackage(pkg.id)"
              >
                {{ expandedPackages[pkg.id] ? 'Sembunyikan' : 'Selengkapnya' }}
              </button>
            </div>

            <ul class="mb-4 space-y-1.5 text-[12px] text-on-surface-variant">
              <li
                v-for="feature in pkg.features"
                :key="feature"
                class="flex items-center gap-2">
                <Icon
                  icon="solar:check-read-linear"
                  class="h-4 w-4 shrink-0 text-primary" />
                <span>{{ feature }}</span>
              </li>
            </ul>

            <!-- Scope of Work pills -->
            <div
              v-if="(pkg.revisionsCount ?? 0) > 0 || (pkg.deliverables && pkg.deliverables.length > 0) || (pkg.followUpDays ?? 0) > 0"
              class="mb-4 flex flex-wrap gap-1.5">
              <span
                v-if="(pkg.revisionsCount ?? 0) > 0"
                class="inline-flex items-center gap-1 rounded-md bg-blue-500/10 px-2 py-0.5 text-[10px] font-semibold text-blue-600 dark:text-blue-400">
                <Icon icon="solar:refresh-circle-bold-duotone" class="h-3 w-3" />
                {{ pkg.revisionsCount }}x Revisi
              </span>
              <span
                v-if="(pkg.followUpDays ?? 0) > 0"
                class="inline-flex items-center gap-1 rounded-md bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                <Icon icon="solar:calendar-bold-duotone" class="h-3 w-3" />
                {{ pkg.followUpDays }}hr Follow-up
              </span>
              <span
                v-if="pkg.deliverables && pkg.deliverables.length > 0"
                class="inline-flex items-center gap-1 rounded-md bg-amber-500/10 px-2 py-0.5 text-[10px] font-semibold text-amber-600 dark:text-amber-400">
                <Icon icon="solar:clipboard-list-bold-duotone" class="h-3 w-3" />
                {{ pkg.deliverables.length }} Deliverable
              </span>
            </div>

            <div class="border-t border-outline-variant/30 py-3">
              <div class="mb-3 flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-1.5">
                  <Icon
                    icon="solar:wallet-money-bold-duotone"
                    class="h-4.5 w-4.5 shrink-0 text-primary" />
                  <span class="text-label-md truncate font-bold text-primary">
                    {{ pkg.formattedPrice }}
                  </span>
                </div>

                <div class="flex shrink-0 items-center gap-1 text-secondary">
                  <Icon
                    icon="solar:clock-circle-bold-duotone"
                    class="h-4 w-4" />
                  <span class="text-[11px] font-medium">
                    {{ pkg.durationMinutes }} Menit
                  </span>
                </div>
              </div>

              <div
                v-if="pkg.nearestAvailableSlot"
                class="mb-4 flex items-center gap-1.5 text-secondary">
                <Icon
                  icon="solar:calendar-bold-duotone"
                  class="h-4 w-4 shrink-0" />

                <button
                  type="button"
                  class="text-left text-[11px] transition-colors hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container-lowest"
                  :aria-label="`Pilih ${pkg.name} dengan slot terdekat ${formatNearestSlotLabel(pkg.nearestAvailableSlot)}`"
                  @click.stop="emit('quick-select-slot', { pkg, slot: pkg.nearestAvailableSlot })">
                  Slot terdekat
                  <span class="font-semibold text-primary">
                    {{ formatNearestSlotLabel(pkg.nearestAvailableSlot) }}
                  </span>
                  tersedia.
                </button>
              </div>

              <button
                type="button"
                class="w-full rounded-lg bg-primary py-2.5 font-label-md text-on-primary transition-all hover:opacity-90 active:scale-95"
                @click.stop="emit('select-package', pkg)">
                Lihat Jadwal
              </button>
            </div>
          </article>
        </div>

        <p
          v-if="props.errors.consultation_package_id"
          class="flex items-center gap-1 text-xs font-semibold text-red-500">
          <Icon icon="solar:info-circle-bold" class="h-4 w-4 shrink-0" />
          {{ props.errors.consultation_package_id }}
        </p>
      </div>
    </template>

    <template v-else>
      <div class="space-y-6 p-6">
        <button
          type="button"
          class="group inline-flex items-center gap-1.5 text-sm font-semibold text-secondary transition-colors hover:text-primary"
          @click="emit('clear-package')">
          <Icon
            icon="solar:arrow-left-linear"
            class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" />
          Kembali ke paket
        </button>

        <div
          class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
          <p
            class="mb-1 text-[10px] font-bold uppercase tracking-widest text-secondary">
            Paket Terpilih
          </p>

          <h4 class="text-base font-bold text-primary">
            {{ props.selectedPackage.name }}
          </h4>

          <p
            v-if="props.selectedPackage.subtitle"
            class="mt-1 text-xs text-on-surface-variant">
            {{ props.selectedPackage.subtitle }}
          </p>

          <div class="mt-2 flex items-center gap-3">
            <span class="text-sm font-bold text-primary">
              {{ props.selectedPackage.formattedPrice }}
            </span>

            <span class="flex items-center gap-1 text-xs text-secondary">
              <Icon
                icon="solar:clock-circle-bold-duotone"
                class="h-3.5 w-3.5" />
              {{ props.selectedPackage.durationMinutes }} Menit
            </span>
          </div>
        </div>

        <div
          v-if="props.requiresEmailVerification"
          class="rounded-xl border border-primary/30 bg-primary/8 p-4 text-sm">
          <div class="flex items-start gap-3">
            <Icon
              icon="solar:letter-unread-bold-duotone"
              class="mt-0.5 h-5 w-5 shrink-0 text-primary" />

            <div class="min-w-0 flex-1">
              <h4 class="font-bold text-primary">
                Verifikasi email terlebih dahulu
              </h4>
              <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                Kami perlu memastikan email kamu aktif sebelum booking
                konsultasi.
              </p>

              <p
                v-if="props.verificationLinkSent"
                class="mt-3 rounded-lg bg-surface-container-lowest px-3 py-2 text-xs font-semibold text-primary">
                Link verifikasi baru sudah dikirim ke email kamu.
              </p>

              <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-xs font-bold text-on-primary transition-all hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="props.verificationProcessing"
                  @click="emit('resend-verification')">
                  {{
                    props.verificationProcessing
                      ? "Mengirim..."
                      : "Kirim Ulang Verifikasi"
                  }}
                </button>

                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-lg border border-outline-variant px-3 py-2 text-xs font-bold text-primary transition-colors hover:bg-surface-container"
                  @click="emit('open-verification-page')">
                  Buka Halaman Verifikasi
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h4 class="text-base font-bold text-primary">Waktu & Tanggal</h4>

          <p
            v-if="props.slotSelectionNotice"
            class="flex items-start gap-1.5 rounded-lg border border-amber-500/25 bg-amber-500/8 px-3 py-2 text-xs font-medium text-amber-700 dark:text-amber-300">
            <Icon
              icon="solar:info-circle-bold-duotone"
              class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ props.slotSelectionNotice }}</span>
          </p>

          <div
            v-if="props.isLoadingSlots"
            class="flex flex-col items-center justify-center rounded-xl border border-outline-variant bg-surface-container py-6 text-center">
            <Icon
              icon="solar:refresh-circle-bold-duotone"
              class="mb-2 h-8 w-8 animate-spin text-outline" />
            <p class="text-sm font-medium text-on-surface-variant">
              Memuat jadwal tersedia...
            </p>
          </div>

          <div
            v-else-if="props.slotLoadError !== null"
            class="flex flex-col items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-6 text-center">
            <Icon
              icon="solar:danger-triangle-bold-duotone"
              class="mb-2 h-8 w-8 text-red-500" />
            <p class="text-sm font-bold text-red-600">Jadwal gagal dimuat</p>
            <p class="mt-1 text-xs leading-relaxed text-red-500">
              {{ props.slotLoadError }}
            </p>
            <button
              type="button"
              class="mt-4 rounded-lg bg-primary px-4 py-2 text-xs font-bold text-on-primary transition-all hover:opacity-90 active:scale-95"
              @click="emit('retry-load-slots')">
              Coba Lagi
            </button>
          </div>

          <div
            v-else-if="props.availableSlots.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-outline-variant bg-surface-container py-6 text-center">
            <Icon
              icon="solar:calendar-minimalistic-bold-duotone"
              class="mb-2 h-8 w-8 text-outline" />
            <p class="text-sm font-medium text-on-surface-variant">
              Tidak ada slot tersedia
            </p>
            <p class="mt-0.5 text-xs text-outline">
              Coba pilih paket lain atau cek kalender lengkap
            </p>
          </div>

          <div
            v-else
            class="grid grid-cols-2 gap-2.5"
            role="radiogroup"
            aria-label="Pilih waktu konsultasi">
            <button
              v-for="(slot, index) in props.visibleSlots"
              :key="`${slot.dateIso}-${slot.startTime}-${slot.endTime}`"
              type="button"
              role="radio"
              :aria-checked="props.selectedSlotIndex === index"
              :aria-label="`${slot.day}, ${slot.date}, pukul ${slot.startTime} sampai ${slot.endTime} WIB${slot.isAvailable ? '' : ', tidak tersedia'}`"
              :disabled="!slot.isAvailable"
              class="flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-all"
              :class="
                !slot.isAvailable
                  ? 'border-outline-variant bg-surface-container text-outline cursor-not-allowed opacity-70'
                  : props.selectedSlotIndex === index
                    ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                    : 'border-outline-variant bg-surface-container-lowest hover:border-primary/50'
              "
              @click="emit('select-slot-index', index)">
              <span
                class="text-xs font-semibold"
                :class="slot.isAvailable ? 'text-on-surface' : 'text-outline'">
                {{ slot.day }}, {{ slot.date }}
              </span>
              <span
                class="mt-0.5 text-sm font-bold"
                :class="slot.isAvailable ? 'text-primary' : 'text-outline'">
                {{ slot.startTime }} WIB
              </span>
              <span
                v-if="slot.isSoldOut"
                class="mt-1 rounded-full bg-surface-container-high px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-outline">
                Sold Out
              </span>
            </button>
          </div>

          <button
            type="button"
            class="text-xs font-semibold text-primary transition-colors hover:text-primary/80"
            @click="emit('open-calendar')">
            Lihat kalender lengkap
          </button>

          <p
            v-if="props.hiddenSlotCount > 0"
            class="text-[11px] text-secondary">
            +{{ props.hiddenSlotCount }} slot lainnya di kalender lengkap.
          </p>

          <p
            v-if="props.errors.start_time"
            class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-red-500">
            <Icon icon="solar:info-circle-bold" class="h-4 w-4 shrink-0" />
            {{ props.errors.start_time }}
          </p>

          <p
            v-if="props.errors.date"
            class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-red-500">
            <Icon icon="solar:info-circle-bold" class="h-4 w-4 shrink-0" />
            {{ props.errors.date }}
          </p>
        </div>

        <div class="space-y-2">
          <h4 class="text-base font-bold text-primary">Note Booking</h4>

          <textarea
            :value="props.bookingNote"
            rows="4"
            maxlength="2000"
            placeholder="Ceritakan singkat kebutuhan konsultasi Anda..."
            class="w-full resize-none rounded-xl border border-outline-variant bg-surface-container-lowest p-3.5 text-sm text-on-surface placeholder:text-outline transition-all focus:border-primary/50 focus:outline-none focus:ring-1 focus:ring-primary/20"
            @input="updateBookingNote" />

          <p class="text-right text-[11px] text-secondary">
            {{ props.bookingNote.length }}/2000
          </p>

          <p
            v-if="props.errors.description"
            class="mt-1 flex items-center gap-1 text-xs font-semibold text-red-500">
            <Icon icon="solar:info-circle-bold" class="h-4 w-4 shrink-0" />
            {{ props.errors.description }}
          </p>
        </div>

        <!-- Pre-Consultation Questions -->
        <div
          v-if="props.selectedPackage.preConsultationQuestions && props.selectedPackage.preConsultationQuestions.length > 0"
          class="space-y-4 rounded-xl border border-outline-variant bg-surface-container-low/20 p-4">
          <h4 class="text-sm font-bold text-primary flex items-center gap-1.5">
            <Icon icon="solar:clipboard-list-bold-duotone" class="h-4 w-4 shrink-0 text-primary" />
            Kuesioner Pra-Konsultasi
          </h4>
          <p class="text-xs text-secondary leading-relaxed">
            Harap jawab beberapa pertanyaan berikut dari expert untuk mempersiapkan sesi Anda.
          </p>

          <div
            v-for="(question, index) in props.selectedPackage.preConsultationQuestions"
            :key="index"
            class="space-y-1.5">
            <label :for="`pre_q_${index}`" class="block text-xs font-semibold text-on-surface-variant">
              {{ index + 1 }}. {{ question }} <span class="text-error">*</span>
            </label>
            <textarea
              :id="`pre_q_${index}`"
              v-model="props.preConsultationAnswers[question]"
              rows="2"
              maxlength="255"
              placeholder="Tulis jawaban Anda di sini..."
              class="w-full resize-none rounded-xl border border-outline-variant bg-surface-container-lowest p-3 text-xs text-on-surface placeholder:text-outline transition-all focus:border-primary/50 focus:outline-none focus:ring-1 focus:ring-primary/20"
              required
            />
          </div>
        </div>

        <div
          v-if="props.selectedScheduleSummary"
          class="mb-4 border-y border-outline-variant/30 py-4">
          <div class="mb-1 flex items-center justify-between">
            <span
              class="text-[10px] font-bold uppercase tracking-wider text-secondary">
              Ringkasan Jadwal Terpilih
            </span>
          </div>

          <div class="flex items-end justify-between gap-4">
            <div class="space-y-0.5">
              <p class="text-xs font-bold text-primary">
                {{ props.selectedScheduleSummary.date }}
              </p>
              <p class="text-[12px] text-secondary">
                {{ props.selectedScheduleSummary.time }}
              </p>
            </div>

            <div class="shrink-0 text-right">
              <p class="text-[10px] font-medium text-secondary">Total Biaya</p>
              <p class="text-lg font-bold text-primary">
                {{ props.selectedScheduleSummary.price }}
              </p>
            </div>
          </div>

          <p class="mt-3 text-[11px] leading-relaxed text-secondary">
            Total akhir dapat mencakup biaya platform dan payment gateway di
            halaman pembayaran.
          </p>
        </div>

        <div class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-secondary">
            Setelah pesan
          </p>
          <ul class="mt-3 space-y-2 text-xs text-on-surface-variant">
            <li class="flex gap-2">
              <Icon icon="solar:card-transfer-bold-duotone" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span>Anda diarahkan ke pembayaran dan slot di-hold sementara.</span>
            </li>
            <li class="flex gap-2">
              <Icon icon="solar:chat-round-dots-bold-duotone" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span>Detail booking, pesan, dan persiapan sesi tersedia setelah booking dibuat.</span>
            </li>
          </ul>
        </div>

        <button
          type="button"
          :disabled="
            props.selectedSlotIndex === null ||
            props.isBooking ||
            props.requiresEmailVerification ||
            !props.selectedSlot?.isAvailable
          "
          class="flex w-full items-center justify-center gap-2 rounded-xl bg-on-surface py-3.5 text-sm font-bold text-surface transition-all hover:bg-on-surface/90 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-40"
          @click="emit('confirm-booking')">
          <Icon
            v-if="props.isBooking"
            icon="solar:refresh-circle-bold-duotone"
            class="h-4 w-4 animate-spin" />
          <span>
            {{
              !props.isAuthenticated
                ? "Login untuk Booking"
                : props.requiresEmailVerification
                  ? "Verifikasi Email untuk Booking"
                  : props.isBooking
                    ? "Memproses booking..."
                    : "Pesan Sekarang"
            }}
          </span>
        </button>
      </div>
    </template>
  </div>
</template>

<style scoped>
.scrollbar-thin {
  scrollbar-width: thin;
}

.scrollbar-thin::-webkit-scrollbar {
  width: 6px;
}

.scrollbar-thin::-webkit-scrollbar-thumb {
  background: var(--color-outline-variant);
  border-radius: 9999px;
}

.scrollbar-thin::-webkit-scrollbar-track {
  background: transparent;
}
</style>
