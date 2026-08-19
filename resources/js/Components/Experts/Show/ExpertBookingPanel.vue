<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import type { AvailableSlot, ConsultationPackage, ExpertShow } from "@/types";

const isSubcategoryDropdownOpen = ref<boolean>(false);
const isSkillDropdownOpen = ref<boolean>(false);

const selectedSubcategoryObj = computed(() => {
  return uniqueSubcategories.value.find(s => s.id === props.selectedSubcategoryId) ?? null;
});

const selectedSkillObj = computed(() => {
  return skillsInSelectedSubcategory.value.find(s => s.id === props.selectedSkillId) ?? null;
});

const toggleSubcategoryDropdown = (): void => {
  isSubcategoryDropdownOpen.value = !isSubcategoryDropdownOpen.value;
  isSkillDropdownOpen.value = false;
};

const toggleSkillDropdown = (): void => {
  if (skillsInSelectedSubcategory.value.length <= 1) return;
  isSkillDropdownOpen.value = !isSkillDropdownOpen.value;
  isSubcategoryDropdownOpen.value = false;
};

const selectSubcategory = (id: number): void => {
  emit("select-subcategory-id", id);
  isSubcategoryDropdownOpen.value = false;
};

const selectSkill = (id: number): void => {
  emit("select-skill-id", id);
  isSkillDropdownOpen.value = false;
};

const handleDocumentClick = (event: MouseEvent): void => {
  const target = event.target as HTMLElement | null;
  if (!target) return;
  if (!target.closest(".custom-dropdown-container")) {
    isSubcategoryDropdownOpen.value = false;
    isSkillDropdownOpen.value = false;
  }
};

onMounted(() => {
  if (typeof window !== "undefined") {
    window.addEventListener("click", handleDocumentClick);
  }
});

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("click", handleDocumentClick);
  }
});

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

const format12HourTime = (time24: string): string => {
  const [hStr, mStr] = time24.split(":");
  let hour = parseInt(hStr ?? "0", 10);
  const minute = mStr ?? "00";
  const period = hour >= 12 ? "pm" : "am";
  hour = hour % 12;
  if (hour === 0) hour = 12;
  const hourStr = String(hour).padStart(2, "0");
  return `${hourStr}:${minute}${period}`;
};

const formatNearestSlotLabel = (slot: AvailableSlot): string => {
  const timeFormatted = format12HourTime(slot.startTime);
  const parts = slot.dateIso.split("-");
  const monthNum = parseInt(parts[1] ?? "1", 10);
  const dayNum = parseInt(parts[2] ?? "1", 10);
  const dateFormatted = `${monthNum}/${dayNum}`;

  return `${timeFormatted} on ${dateFormatted}`;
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

const panelRef = ref<HTMLElement | null>(null);

// When a package is selected on desktop, bring the scrollable panel back to the top
// so the schedule view is visible without the user having to scroll up manually.
watch(
  () => props.selectedPackage,
  (pkg, previousPkg) => {
    if (props.mode !== "desktop" || panelRef.value === null) {
      return;
    }

    if (pkg !== null && previousPkg === null) {
      panelRef.value.scrollTo({ top: 0, behavior: "smooth" });
    }
  },
  { flush: "post" },
);
</script>

<template>
  <div
    ref="panelRef"
    class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm"
    :class="
      props.mode === 'desktop'
        ? 'max-h-[calc(100dvh-8rem)] overflow-y-auto overscroll-contain scrollbar-thin'
        : ''
    ">
    <template v-if="props.selectedPackage === null">
      <div class="space-y-4 p-6">
        <div>
          <h3 class="text-lg font-bold text-primary">Select Consultation Package</h3>
          <p class="mt-1 text-xs text-secondary">
            Choose a service based on your needs and issue complexity.
          </p>
        </div>

        <!-- Bidang Layanan Selection (Subcategory) -->
        <div class="space-y-2 rounded-xl border border-outline-variant bg-surface-container-low/30 p-4 border-b-blue-300">
          <label for="booking_subcategory" class="block text-xs font-bold uppercase tracking-wider text-primary">
            Select Service Domain <span class="text-error">*</span>
          </label>
          <div class="relative custom-dropdown-container">
            <button
              type="button"
              class="flex w-full items-center justify-between gap-3 rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 py-2.5 text-left text-sm font-semibold text-on-surface shadow-sm transition-all hover:border-primary/60 focus:outline-none focus:ring-2 focus:ring-primary/20"
              :class="{ 'border-primary ring-2 ring-primary/20': isSubcategoryDropdownOpen }"
              @click.stop="toggleSubcategoryDropdown">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <Icon icon="solar:layers-bold-duotone" class="h-4.5 w-4.5" />
                </div>
                <span class="truncate font-semibold text-on-surface">
                  {{ selectedSubcategoryObj ? selectedSubcategoryObj.name : 'Select Service Domain' }}
                </span>
              </div>
              <Icon
                icon="solar:alt-arrow-down-linear"
                class="h-4 w-4 shrink-0 text-on-surface-variant transition-transform duration-200"
                :class="{ 'rotate-180 text-primary': isSubcategoryDropdownOpen }" />
            </button>

            <!-- Custom Subcategory Dropdown Menu -->
            <div
              v-if="isSubcategoryDropdownOpen"
              class="absolute left-0 right-0 top-full z-50 mt-1.5 max-h-60 overflow-y-auto rounded-xl border border-outline-variant bg-surface-container-lowest p-1.5 shadow-modern-lg">
              <button
                v-for="sub in uniqueSubcategories"
                :key="sub.id"
                type="button"
                class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-xs font-semibold transition-colors"
                :class="props.selectedSubcategoryId === sub.id
                  ? 'bg-primary/10 text-primary font-bold'
                  : 'text-on-surface hover:bg-surface-container-low hover:text-primary'"
                @click.stop="selectSubcategory(sub.id)">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md"
                    :class="props.selectedSubcategoryId === sub.id ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant'">
                    <Icon icon="solar:folder-open-bold-duotone" class="h-3.5 w-3.5" />
                  </div>
                  <span class="truncate">{{ sub.name }}</span>
                </div>
                <Icon
                  v-if="props.selectedSubcategoryId === sub.id"
                  icon="solar:check-circle-bold"
                  class="h-4 w-4 shrink-0 text-primary" />
              </button>
            </div>
          </div>

          <!-- Secondary Selector: Topik Spesifik (Skill) - Always shown when subcategory is selected -->
          <template v-if="props.selectedSubcategoryId !== null && skillsInSelectedSubcategory.length > 0">
            <div class="pt-3 border-t border-outline-variant/30 mt-3 space-y-2">
              <label for="booking_skill" class="block text-[11px] font-bold uppercase tracking-wider text-secondary">
                Specific Consultation Topic <span class="text-error">*</span>
              </label>
              <div class="relative custom-dropdown-container">
                <button
                  type="button"
                  :disabled="skillsInSelectedSubcategory.length <= 1"
                  class="flex w-full items-center justify-between gap-2 rounded-lg border border-outline-variant px-3 py-2 text-left text-xs font-semibold transition-all"
                  :class="skillsInSelectedSubcategory.length <= 1
                    ? 'bg-surface-container text-on-surface-variant cursor-not-allowed opacity-80'
                    : isSkillDropdownOpen
                      ? 'border-primary ring-2 ring-primary/20 bg-surface-container-lowest'
                      : 'bg-surface-container-lowest text-on-surface hover:border-primary/60'"
                  @click.stop="toggleSkillDropdown">
                  <div class="flex items-center gap-2 min-w-0">
                    <Icon icon="solar:target-bold-duotone" class="h-3.5 w-3.5 shrink-0 text-secondary" />
                    <span class="truncate font-semibold">
                      {{ selectedSkillObj ? selectedSkillObj.name : 'Select Topic' }}
                    </span>
                  </div>
                  <Icon
                    v-if="skillsInSelectedSubcategory.length > 1"
                    icon="solar:alt-arrow-down-linear"
                    class="h-3.5 w-3.5 shrink-0 text-on-surface-variant transition-transform duration-200"
                    :class="{ 'rotate-180 text-primary': isSkillDropdownOpen }" />
                </button>

                <!-- Custom Skill Dropdown Menu -->
                <div
                  v-if="isSkillDropdownOpen && skillsInSelectedSubcategory.length > 1"
                  class="absolute left-0 right-0 top-full z-50 mt-1 max-h-52 overflow-y-auto rounded-xl border border-outline-variant bg-surface-container-lowest p-1 shadow-modern-lg">
                  <button
                    v-for="skill in skillsInSelectedSubcategory"
                    :key="skill.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold transition-colors"
                    :class="props.selectedSkillId === skill.id
                      ? 'bg-primary/10 text-primary font-bold'
                      : 'text-on-surface hover:bg-surface-container-low hover:text-primary'"
                    @click.stop="selectSkill(skill.id)">
                    <div class="flex items-center gap-2 min-w-0">
                      <Icon
                        :icon="props.selectedSkillId === skill.id ? 'solar:hashtag-square-bold' : 'solar:hashtag-bold-duotone'"
                        class="h-3.5 w-3.5 shrink-0 text-secondary" />
                      <span class="truncate">{{ skill.name }}</span>
                    </div>
                    <Icon
                      v-if="props.selectedSkillId === skill.id"
                      icon="solar:check-circle-bold"
                      class="h-3.5 w-3.5 shrink-0 text-primary" />
                  </button>
                </div>
              </div>

              <!-- Auto-selected indicator for single skill -->
              <div
                v-if="skillsInSelectedSubcategory.length === 1"
                id="skill-auto-selected"
                class="mt-1.5 flex items-center gap-1.5 text-[10px] font-medium text-emerald-600 dark:text-emerald-400"
              >
                <Icon icon="solar:verified-check-bold" class="h-3 w-3 shrink-0 text-emerald-500" />
                <span>Auto-selected (only 1 option available)</span>
              </div>
            </div>
          </template>

          <div v-if="isMatchedFromUrl" class="mt-2 flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
            <Icon icon="solar:verified-check-bold" class="h-3.5 w-3.5 shrink-0 text-emerald-500" />
            <span>Auto-selected based on your search filters</span>
          </div>
          <div v-else-if="props.selectedSubcategoryId !== null && uniqueSubcategories.length > 1" class="mt-2 flex items-center gap-1.5 text-[11px] text-secondary">
            <Icon icon="solar:info-circle-bold-duotone" class="h-3.5 w-3.5 shrink-0 text-primary" />
            <span>Default service selected. You can change your selection above.</span>
          </div>
        </div>

        <!-- empty state -->
        <div v-if="props.selectedSubcategoryId === null" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-outline-variant py-8 px-4 text-center">
          <Icon icon="solar:info-circle-bold-duotone" class="h-8 w-8 text-primary/70 mb-2" />
          <p class="text-sm font-semibold text-on-surface">Please Select a Service Domain First</p>
          <p class="text-xs text-secondary mt-1 max-w-60">
            Available consultation packages will be tailored to your selected service domain.
          </p>
        </div>

        <!-- empty state packages -->
        <div v-else-if="filteredPackages.length === 0" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-outline-variant py-10 px-6 text-center">
          <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/10 text-amber-500 mb-3 animate-pulse">
            <Icon icon="solar:sad-square-bold-duotone" class="h-6 w-6" />
          </div>
          <p class="text-sm font-bold text-on-surface">No Packages Available Yet</p>
          <p class="text-xs text-secondary mt-1.5 max-w-62.5 leading-relaxed">
            The expert has not configured consultation packages for <span class="font-semibold text-primary">"{{ selectedSubcategoryName }}"</span>.
          </p>
          <div class="mt-4 rounded-lg bg-surface-container px-3 py-2 border border-outline-variant text-[11px] text-on-surface-variant flex items-center gap-1.5 max-w-65 text-left">
            <Icon icon="solar:info-circle-bold-duotone" class="h-4 w-4 shrink-0 text-amber-500" />
            <span>You can select another available service domain above.</span>
          </div>
        </div>

        <div v-else class="space-y-4">
          <article
            v-for="pkg in filteredPackages"
            :key="pkg.id"
            class="group relative rounded-xl border border-outline-variant hover:border-primary bg-surface-container-lowest p-4 transition-colors">

            <div class="mb-3">
              <h4
                class="font-label-md font-bold text-primary transition-colors group-hover:text-primary">
                {{ pkg.name }}
              </h4>
            </div>

            <!-- Package Description (Rich Text HTML) -->
            <div v-if="pkg.description" class="mb-4 text-xs leading-relaxed text-on-surface-variant bg-surface-container-low/30 rounded-lg p-3 border border-outline-variant/40 prose prose-xs dark:prose-invert max-w-none prose-p:my-1 prose-ul:my-1 prose-li:my-0.5" v-html="pkg.description">
            </div>

            <div class="border-t border-outline-variant/30 py-3">
              <div class="mb-3 flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-1.5">
                  <Icon
                    icon="solar:wallet-money-bold-duotone"
                    class="h-4.5 w-4.5 shrink-0 text-primary" />
                  <span class="text-legal truncate font-bold text-primary">
                    {{ pkg.formattedPrice }}
                  </span>
                </div>

                <div class="flex shrink-0 items-center gap-1 text-secondary">
                  <Icon
                    icon="solar:clock-circle-bold-duotone"
                    class="h-4 w-4" />
                  <span class="text-legal font-medium">
                    {{ pkg.durationMinutes }} Mins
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
                  class="text-left text-legal transition-colors hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container-lowest"
                  :aria-label="`Select ${pkg.name} with Next Available - ${formatNearestSlotLabel(pkg.nearestAvailableSlot)}`"
                  @click.stop="emit('quick-select-slot', { pkg, slot: pkg.nearestAvailableSlot })">
                  <span class="font-medium text-primary">Next Available - </span>
                  <span class="font-medium text-on-tertiary-container">
                    {{ formatNearestSlotLabel(pkg.nearestAvailableSlot) }}
                  </span>
                </button>
              </div>

              <button
                type="button"
                class="w-full rounded-lg bg-primary py-2.5 font-label-md text-on-primary transition-all hover:opacity-90 active:scale-95"
                @click.stop="emit('select-package', pkg)">
                View Schedule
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

    <!-- choose a schedule -->
    <template v-else>
      <div class="space-y-6 p-6">
        <button
          type="button"
          class="group inline-flex items-center gap-1.5 text-sm font-semibold text-secondary transition-colors hover:text-primary"
          @click="emit('clear-package')">
          <Icon
            icon="solar:arrow-left-linear"
            class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" />
          Back to packages
        </button>

        <div
          class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
          <p
            class="mb-1 text-[10px] font-bold uppercase tracking-widest text-secondary">
            Selected Package
          </p>

          <h4 class="text-title-sm text-primary">
            {{ props.selectedPackage.name }}
          </h4>

          <div class="mt-2 flex items-center gap-3">
            <span class="text-caption text-primary">
              {{ props.selectedPackage.formattedPrice }}
            </span>

            <span class="flex items-center gap-1 text-caption text-secondary">
              <Icon
                icon="solar:clock-circle-bold-duotone"
                class="h-3.5 w-3.5" />
              {{ props.selectedPackage.durationMinutes }} Mins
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
                Please verify your email first
              </h4>
              <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                We need to verify your email address before you can book a session.
              </p>

              <p
                v-if="props.verificationLinkSent"
                class="mt-3 rounded-lg bg-surface-container-lowest px-3 py-2 text-xs font-semibold text-primary">
                A new verification link has been sent to your email.
              </p>

              <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-xs font-bold text-on-primary transition-all hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="props.verificationProcessing"
                  @click="emit('resend-verification')">
                  {{
                    props.verificationProcessing
                      ? "Sending..."
                      : "Resend Verification Email"
                  }}
                </button>

                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-lg border border-outline-variant px-3 py-2 text-xs font-bold text-primary transition-colors hover:bg-surface-container"
                  @click="emit('open-verification-page')">
                  Go to Verification Page
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h4 class="text-base font-bold text-primary">Date & Time</h4>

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
              Loading available schedule...
            </p>
          </div>

          <!-- failed state -->
          <div
            v-else-if="props.slotLoadError !== null"
            class="flex flex-col items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-6 text-center">
            <Icon
              icon="solar:danger-triangle-bold-duotone"
              class="mb-2 h-8 w-8 text-red-500" />
            <p class="text-sm font-bold text-red-600">Failed to load schedule</p>
            <p class="mt-1 text-xs leading-relaxed text-red-500">
              {{ props.slotLoadError }}
            </p>
            <button
              type="button"
              class="mt-4 rounded-lg bg-primary px-4 py-2 text-xs font-bold text-on-primary transition-all hover:opacity-90 active:scale-95"
              @click="emit('retry-load-slots')">
              Try Again
            </button>
          </div>

          <!-- empty slots -->
          <div
            v-else-if="props.availableSlots.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-outline-variant bg-surface-container py-6 text-center">
            <Icon
              icon="solar:calendar-minimalistic-bold-duotone"
              class="mb-2 h-8 w-8 text-outline" />
            <p class="text-sm font-medium text-on-surface-variant">
              No slots available
            </p>
            <p class="mt-0.5 text-xs text-outline">
              Try choosing another package or check the full calendar
            </p>
          </div>

          <div
            v-else
            class="grid grid-cols-2 gap-2.5"
            role="radiogroup"
            aria-label="Select consultation time">
            <button
              v-for="(slot, index) in props.visibleSlots"
              :key="`${slot.dateIso}-${slot.startTime}-${slot.endTime}`"
              type="button"
              role="radio"
              :aria-checked="props.selectedSlotIndex === index"
              :aria-label="`${slot.day}, ${slot.date}, at ${slot.startTime} to ${slot.endTime}${slot.isAvailable ? '' : ', unavailable'}`"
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
                {{ slot.startTime }}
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
            View full calendar
          </button>

          <p
            v-if="props.hiddenSlotCount > 0"
            class="text-[11px] text-secondary">
            +{{ props.hiddenSlotCount }} more slots in full calendar.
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

        

        <!-- Pre-Consultation Questions -->
        <div
          v-if="props.selectedPackage.preConsultationQuestions && props.selectedPackage.preConsultationQuestions.length > 0"
          class="space-y-4 rounded-xl border border-outline-variant bg-surface-container-low/20 p-4">
          <h4 class="text-sm font-bold text-primary flex items-center gap-1.5">
            <Icon icon="solar:clipboard-list-bold-duotone" class="h-4 w-4 shrink-0 text-primary" />
            Pre-Consultation Questionnaire
          </h4>
          <p class="text-xs text-secondary leading-relaxed">
            Please answer the following questions from the expert to help prepare for your session.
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
              placeholder="Write your answer here..."
              class="w-full resize-none rounded-xl border border-outline-variant bg-surface-container-lowest p-3 text-xs text-on-surface placeholder:text-outline transition-all focus:border-primary/50 focus:outline-none focus:ring-1 focus:ring-primary/20"
              required
            />
          </div>
        </div>

        <div class="space-y-2">
          <h4 class="text-base font-bold text-primary">
            Booking Note <span class="text-error">*</span>
          </h4>

          <textarea
            :value="props.bookingNote"
            rows="4"
            maxlength="2000"
            placeholder="Briefly describe your consultation needs..."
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

        <div
          v-if="props.selectedScheduleSummary"
          class="mb-4 border-y border-outline-variant/30 py-4">
          <div class="mb-1 flex items-center justify-between">
            <span
              class="text-[10px] font-bold uppercase tracking-wider text-secondary">
              Selected Schedule Summary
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
              <p class="text-[10px] font-medium text-secondary">Total Price</p>
              <p class="text-lg font-bold text-primary">
                {{ props.selectedScheduleSummary.price }}
              </p>
            </div>
          </div>

          <p class="mt-3 text-[11px] leading-relaxed text-secondary">
            Final total may include platform and payment gateway fees on the checkout page.
          </p>
        </div>

        <div class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-secondary">
            After Booking
          </p>
          <ul class="mt-3 space-y-2 text-xs text-on-surface-variant">
            <li class="flex gap-2">
              <Icon icon="solar:card-transfer-bold-duotone" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span>You will be redirected to payment and the slot is temporarily held.</span>
            </li>
            <li class="flex gap-2">
              <Icon icon="solar:chat-round-dots-bold-duotone" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span>Booking details, chat, and session prep are available once created.</span>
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
                ? "Login to Book"
                : props.requiresEmailVerification
                  ? "Verify Email to Book"
                  : props.isBooking
                    ? "Processing booking..."
                    : "Book Now"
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
