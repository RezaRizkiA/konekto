<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import type {
  AvailableSlot,
  ConsultationPackage,
  ExpertShow,
  PageProps,
  User,
} from "@/types";
import axios from "axios";
import CalendarModal from "@/Components/Layout/App/CalendarModal.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import ExpertBookingPanel from "@/Components/Experts/Show/ExpertBookingPanel.vue";
import BookingGuideModal from "@/Components/Experts/Show/BookingGuideModal.vue";

interface Props {
  expert: ExpertShow;
  packages: ConsultationPackage[];
}

interface AvailableSlotsResponse {
  slots: AvailableSlot[];
}

interface PageErrors {
  consultation_package_id?: string;
  date?: string;
  start_time?: string;
  description?: string;
}

type AppPageProps = PageProps<{
  errors?: PageErrors;
}>;

const props = defineProps<Props>();

const page = usePage<AppPageProps>();

const selectedSkillId = ref<number | null>(null);
const selectedSubcategoryId = ref<number | null>(null);
const selectedPackage = ref<ConsultationPackage | null>(null);
const selectedSlotIndex = ref<number | null>(null);
const bookingNote = ref<string>("");
const preConsultationAnswers = ref<Record<string, string>>({});
const isBooking = ref<boolean>(false);
const availableSlots = ref<AvailableSlot[]>([]);
const isLoadingSlots = ref<boolean>(false);
const slotLoadError = ref<string | null>(null);
const slotSelectionNotice = ref<string | null>(null);
const slotFetchRequestId = ref<number>(0);

const selectedSkill = computed(() => {
  return props.expert.skills.find(s => s.id === selectedSkillId.value) || null;
});

const filteredPackages = computed<ConsultationPackage[]>(() => {
  if (selectedSkillId.value === null) {
    return [];
  }
  const subcategoryId = selectedSkill.value?.subcategoryId;
  return props.packages.filter(pkg => pkg.subcategoryId === subcategoryId);
});

watch(selectedSkillId, (newSkillId) => {
  if (newSkillId !== null) {
    const skill = props.expert.skills.find(s => s.id === newSkillId);
    if (skill && skill.subcategoryId) {
      selectedSubcategoryId.value = skill.subcategoryId;
      if (
        selectedPackage.value !== null &&
        selectedPackage.value.subcategoryId !== skill.subcategoryId
      ) {
        clearPackage();
      }
    }
  } else {
    selectedSubcategoryId.value = null;
    if (selectedPackage.value !== null) {
      clearPackage();
    }
  }
});

const handleSelectSubcategory = (subcategoryId: number): void => {
  selectedSubcategoryId.value = subcategoryId;
  const skillsInSubcategory = props.expert.skills.filter(s => s.subcategoryId === subcategoryId);
  if (skillsInSubcategory.length > 0) {
    const currentSkill = props.expert.skills.find(s => s.id === selectedSkillId.value);
    if (!currentSkill || currentSkill.subcategoryId !== subcategoryId) {
      selectedSkillId.value = skillsInSubcategory[0].id;
    }
  } else {
    selectedSkillId.value = null;
  }
};

watch(selectedPackage, (pkg) => {
  preConsultationAnswers.value = {};
  if (pkg?.preConsultationQuestions) {
    pkg.preConsultationQuestions.forEach(q => {
      preConsultationAnswers.value[q] = "";
    });
  }
});
const showCalendarModal = ref<boolean>(false);
const isLoginModalOpen = ref<boolean>(false);
const isMobileBookingOpen = ref<boolean>(false);
const shouldReopenMobileBookingAfterCalendar = ref<boolean>(false);
const verificationLinkSent = ref<boolean>(false);
const verificationForm = useForm({});

const isBookingGuideShown = ref<boolean>(false);
const DISMISSED_KEY = "konekto_booking_guide_dismissed";

const mobileTitleId = "expert-booking-mobile-modal-title";
const packageQueryKey = "package";

const errors = computed<PageErrors>(() => {
  return page.props.errors ?? {};
});

const authUser = computed<User | null>(() => {
  return page.props.auth?.user ?? null;
});

const requiresEmailVerification = computed<boolean>(() => {
  return authUser.value !== null && authUser.value.email_verified_at === null;
});

const selectedSlot = computed<AvailableSlot | null>(() => {
  if (selectedSlotIndex.value === null) {
    return null;
  }

  return availableSlots.value[selectedSlotIndex.value] ?? null;
});

const visibleSlots = computed<AvailableSlot[]>(() => {
  return availableSlots.value.slice(0, 8);
});

const hiddenSlotCount = computed<number>(() => {
  return Math.max(availableSlots.value.length - visibleSlots.value.length, 0);
});

const selectedScheduleSummary = computed(() => {
  if (selectedPackage.value === null || selectedSlot.value === null) {
    return null;
  }

  return {
    date: `${selectedSlot.value.day}, ${selectedSlot.value.date}`,
    time: `${selectedSlot.value.startTime} - ${selectedSlot.value.endTime} WIB`,
    price: selectedPackage.value.formattedPrice,
  };
});

const mobileTriggerLabel = computed<string>(() => {
  return selectedPackage.value === null ? "Select Service" : "Continue Booking";
});

const mobileTriggerMeta = computed<string>(() => {
  return selectedPackage.value?.formattedPrice ?? `${props.packages.length} packages available`;
});

const closeMobileBooking = (): void => {
  isMobileBookingOpen.value = false;
};

const openCalendarModal = (): void => {
  shouldReopenMobileBookingAfterCalendar.value = isMobileBookingOpen.value;
  isMobileBookingOpen.value = false;
  showCalendarModal.value = true;
};

const closeCalendarModal = (): void => {
  showCalendarModal.value = false;

  if (shouldReopenMobileBookingAfterCalendar.value) {
    isMobileBookingOpen.value = true;
  }

  shouldReopenMobileBookingAfterCalendar.value = false;
};

const handleKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape" && isMobileBookingOpen.value) {
    closeMobileBooking();
  }
};

const readPackageIdFromUrl = (): number | null => {
  if (typeof window === "undefined") {
    return null;
  }

  const packageId = Number(
    new URL(window.location.href).searchParams.get(packageQueryKey),
  );

  return Number.isInteger(packageId) && packageId > 0 ? packageId : null;
};

const replacePackageQuery = (packageId: number | null): void => {
  if (typeof window === "undefined") {
    return;
  }

  const url = new URL(window.location.href);

  if (packageId === null) {
    url.searchParams.delete(packageQueryKey);
  } else {
    url.searchParams.set(packageQueryKey, String(packageId));
  }

  window.history.replaceState(window.history.state, "", url);
};

const fetchAvailableSlots = async (pkg: ConsultationPackage): Promise<void> => {
  const requestId = slotFetchRequestId.value + 1;
  slotFetchRequestId.value = requestId;
  isLoadingSlots.value = true;
  slotLoadError.value = null;
  slotSelectionNotice.value = null;
  availableSlots.value = [];
  selectedSlotIndex.value = null;

  try {
    const response = await axios.get<AvailableSlotsResponse>(
      route("experts.available-slots", { expert: props.expert.slug }),
      {
        params: {
          consultation_package_id: pkg.id,
          skill_id: selectedSkillId.value,
          days: 30,
        },
      },
    );

    if (slotFetchRequestId.value === requestId) {
      availableSlots.value = response.data.slots;
    }
  } catch {
    if (slotFetchRequestId.value === requestId) {
      availableSlots.value = [];
      slotLoadError.value =
        "Connection to schedule server failed. Please try again shortly.";
    }
  } finally {
    if (slotFetchRequestId.value === requestId) {
      isLoadingSlots.value = false;
    }
  }
};

const retryLoadSlots = (): void => {
  if (selectedPackage.value === null) {
    return;
  }

  void fetchAvailableSlots(selectedPackage.value);
};

const selectPackage = async (pkg: ConsultationPackage): Promise<void> => {
  selectedPackage.value = pkg;
  selectedSlotIndex.value = null;
  bookingNote.value = "";
  slotSelectionNotice.value = null;
  replacePackageQuery(pkg.id);

  await fetchAvailableSlots(pkg);
};

const selectPackageAndSlot = async (pkg: ConsultationPackage, slot: AvailableSlot): Promise<void> => {
  await selectPackage(pkg);

  const slotIndex = availableSlots.value.findIndex(availableSlot => {
    return (
      availableSlot.dateIso === slot.dateIso &&
      availableSlot.startTime === slot.startTime &&
      availableSlot.isAvailable
    );
  });

  if (slotIndex === -1) {
    selectedSlotIndex.value = null;
    slotSelectionNotice.value =
      "Nearest slot is no longer available. Please select another time slot.";
    return;
  }

  slotSelectionNotice.value = null;
  selectedSlotIndex.value = slotIndex;
};

const clearPackage = (): void => {
  selectedPackage.value = null;
  selectedSlotIndex.value = null;
  bookingNote.value = "";
  availableSlots.value = [];
  slotLoadError.value = null;
  slotSelectionNotice.value = null;
  replacePackageQuery(null);
};

const handleSelectCalendarSlot = (slot: AvailableSlot): void => {
  if (!slot.isAvailable) {
    return;
  }

  const existingIndex = availableSlots.value.findIndex(availableSlot => {
    return (
      availableSlot.dateIso === slot.dateIso &&
      availableSlot.startTime === slot.startTime
    );
  });

  if (existingIndex !== -1) {
    selectedSlotIndex.value = existingIndex;
    return;
  }

  availableSlots.value.push(slot);
  selectedSlotIndex.value = availableSlots.value.length - 1;
};

const resendVerificationEmail = (): void => {
  verificationForm.post(route("verification.send"), {
    preserveScroll: true,
    onSuccess: () => {
      verificationLinkSent.value = true;
    },
  });
};

const openVerificationPage = (): void => {
  router.visit(route("verification.notice"));
};

const handleConfirmBooking = (): void => {
  if (isBooking.value) {
    return;
  }

  if (authUser.value === null) {
    isLoginModalOpen.value = true;
    return;
  }

  if (requiresEmailVerification.value) {
    return;
  }

  const packageToBook = selectedPackage.value;
  const slotToBook = selectedSlot.value;

  if (
    packageToBook === null ||
    slotToBook === null ||
    !slotToBook.isAvailable
  ) {
    return;
  }

  isBooking.value = true;

  const cleanTime =
    slotToBook.startTime ||
    slotToBook.time.replace("WIB", "").trim();

  router.post(
    route("experts.bookings.store", { expert: props.expert.slug }),
    {
      consultation_package_id: packageToBook.id,
      skill_id: selectedSkillId.value,
      date: slotToBook.dateIso,
      start_time: cleanTime,
      description: bookingNote.value,
      pre_consultation_answers: preConsultationAnswers.value,
    },
    {
      preserveScroll: true,
      onError: (formErrors) => {
        if (
          formErrors.start_time !== undefined ||
          formErrors.date !== undefined
        ) {
          void fetchAvailableSlots(packageToBook);
        }
      },
      onFinish: () => {
        isBooking.value = false;
      },
    },
  );
};

watch(
  [() => isMobileBookingOpen.value, () => showCalendarModal.value],
  ([isMobileOpen, isCalendarOpen]) => {
    if (typeof document === "undefined") {
      return;
    }

    document.body.style.overflow =
      isMobileOpen || isCalendarOpen ? "hidden" : "";
  },
);

const autoSelectSkillFromUrl = (): void => {
  if (typeof window === "undefined") {
    return;
  }

  const url = new URL(window.location.href);
  const skillParam = url.searchParams.get("skills");
  const subcategoryParam = url.searchParams.get("subcategory");
  const categoryParam = url.searchParams.get("category");

  // 1. Try matching by skills parameter (first matching skill in the list)
  if (skillParam) {
    const skillSlugs = skillParam.split(",");
    const matchedSkill = props.expert.skills.find(s => s.slug && skillSlugs.includes(s.slug));
    if (matchedSkill) {
      selectedSkillId.value = matchedSkill.id;
      return;
    }
  }

  // 2. Try matching by subcategory slug
  if (subcategoryParam) {
    const matchedSkill = props.expert.skills.find(s => s.subcategorySlug === subcategoryParam);
    if (matchedSkill) {
      selectedSkillId.value = matchedSkill.id;
      return;
    }
  }

  // 3. Try matching by category slug
  if (categoryParam) {
    const categorySkills = props.expert.skills.filter(s => s.categorySlug === categoryParam);
    const categorySubcategoryIds = new Set(
      categorySkills
        .map(skill => skill.subcategoryId)
        .filter((id): id is number => Number.isInteger(id)),
    );
    const bookableSubcategoryIds = new Set(
      props.packages
        .map(pkg => pkg.subcategoryId)
        .filter((id): id is number => id !== null && id !== undefined && categorySubcategoryIds.has(id)),
    );

    if (bookableSubcategoryIds.size === 1) {
      const [subcategoryId] = Array.from(bookableSubcategoryIds);
      const matchedSkill = categorySkills.find(s => s.subcategoryId === subcategoryId);
      if (matchedSkill) {
        selectedSkillId.value = matchedSkill.id;
      }
      return;
    }

    if (categorySkills.length === 1) {
      const [matchedSkill] = categorySkills;
      selectedSkillId.value = matchedSkill.id;
      return;
    }

    return;
  }

  // 4. Direct profile visit: auto-select only when there is one clear bookable domain.
  const bookableSubcategoryIds = new Set(
    props.packages
      .map(pkg => pkg.subcategoryId)
      .filter((id): id is number => id !== null && id !== undefined),
  );

  if (bookableSubcategoryIds.size === 1) {
    const [subcategoryId] = Array.from(bookableSubcategoryIds);
    const matchedSkill = props.expert.skills.find(s => s.subcategoryId === subcategoryId);
    if (matchedSkill) {
      selectedSkillId.value = matchedSkill.id;
    }
  }
};

onMounted(() => {
  autoSelectSkillFromUrl();
  showBookingGuide();

  const packageId = readPackageIdFromUrl();

  if (packageId === null) {
    return;
  }

  const packageFromUrl = props.packages.find(pkg => pkg.id === packageId);

  if (packageFromUrl === undefined) {
    replacePackageQuery(null);
    return;
  }

  if (!packageFromUrl.subcategoryId) {
    replacePackageQuery(null);
    return;
  }

  const skillInSubcategory = props.expert.skills.find(s => s.subcategoryId === packageFromUrl.subcategoryId);
  if (!skillInSubcategory) {
    replacePackageQuery(null);
    return;
  }

  selectedSkillId.value = skillInSubcategory.id;
  void selectPackage(packageFromUrl);
});

const showBookingGuide = (): void => {
  if (typeof window !== "undefined" && !localStorage.getItem(DISMISSED_KEY)) {
    isBookingGuideShown.value = true;
  }
};

if (typeof window !== "undefined") {
  window.addEventListener("keydown", handleKeydown);
}

onBeforeUnmount(() => {
  if (typeof window !== "undefined") {
    window.removeEventListener("keydown", handleKeydown);
  }

  if (typeof document !== "undefined") {
    document.body.style.overflow = "";
  }
});

defineExpose({
  selectedSkillId,
});
</script>

<template>
  <div class="hidden lg:block lg:sticky lg:top-24">
    <ExpertBookingPanel
      :expert="props.expert"
      :packages="props.packages"
      :selected-skill-id="selectedSkillId"
      :selected-subcategory-id="selectedSubcategoryId"
      :selected-package="selectedPackage"
      :selected-slot-index="selectedSlotIndex"
      :selected-slot="selectedSlot"
      :booking-note="bookingNote"
      :pre-consultation-answers="preConsultationAnswers"
      :is-booking="isBooking"
      :available-slots="availableSlots"
      :is-loading-slots="isLoadingSlots"
      :slot-load-error="slotLoadError"
      :slot-selection-notice="slotSelectionNotice"
      :visible-slots="visibleSlots"
      :hidden-slot-count="hiddenSlotCount"
      :selected-schedule-summary="selectedScheduleSummary"
      :errors="errors"
      :is-authenticated="authUser !== null"
      :requires-email-verification="requiresEmailVerification"
      :verification-link-sent="verificationLinkSent"
      :verification-processing="verificationForm.processing"
      mode="desktop"
      @select-package="selectPackage"
      @quick-select-slot="selectPackageAndSlot($event.pkg, $event.slot)"
      @clear-package="clearPackage"
      @select-slot-index="selectedSlotIndex = $event"
      @select-skill-id="selectedSkillId = $event"
      @select-subcategory-id="handleSelectSubcategory"
      @open-calendar="openCalendarModal"
      @retry-load-slots="retryLoadSlots"
      @update:booking-note="bookingNote = $event"
      @resend-verification="resendVerificationEmail"
      @open-verification-page="openVerificationPage"
      @confirm-booking="handleConfirmBooking" />
  </div>

  <button
    type="button"
    class="fixed inset-x-0 bottom-0 z-40 inline-flex min-h-20 items-center justify-center gap-3 rounded-t-4xl border-t border-outline-variant bg-surface-container-lowest px-6 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-sm font-black text-on-surface shadow-modern-lg transition-colors hover:text-primary lg:hidden"
    @click="isMobileBookingOpen = true">
    <Icon icon="solar:calendar-bold-duotone" class="h-5 w-5" />
    <span class="flex min-w-0 flex-col items-start leading-tight">
      <span>{{ mobileTriggerLabel }}</span>
      <span class="max-w-56 truncate text-xs font-medium text-on-surface-variant">
        {{ mobileTriggerMeta }}
      </span>
    </span>
  </button>

  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0">
      <div
        v-if="isMobileBookingOpen"
        class="fixed inset-0 z-100 bg-scrim/45 backdrop-blur-sm lg:hidden"
        role="presentation"
        @click.self="closeMobileBooking">
        <Transition
          appear
          enter-active-class="transition duration-250 ease-out"
          enter-from-class="translate-y-6 opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="translate-y-0 opacity-100"
          leave-to-class="translate-y-6 opacity-0">
          <section
            class="flex h-dvh w-full flex-col overflow-hidden bg-surface-container-lowest text-on-surface shadow-modern-lg"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="mobileTitleId">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant px-5 py-4">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                  <Icon icon="solar:calendar-bold-duotone" class="h-5 w-5" />
                </div>

                <div class="min-w-0">
                  <h2
                    :id="mobileTitleId"
                    class="text-lg font-black tracking-normal text-on-surface">
                    Select Service
                  </h2>
                  <p class="mt-1 text-sm leading-5 text-on-surface-variant">
                    Choose package, schedule, and confirm your consultation booking.
                  </p>
                </div>
              </div>

              <button
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                aria-label="Close booking panel"
                @click="closeMobileBooking">
                <Icon icon="lucide:x" class="h-5 w-5" />
              </button>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5 scrollbar-thin">
              <ExpertBookingPanel
                :expert="props.expert"
                :packages="props.packages"
                :selected-skill-id="selectedSkillId"
                :selected-subcategory-id="selectedSubcategoryId"
                :selected-package="selectedPackage"
                :selected-slot-index="selectedSlotIndex"
                :selected-slot="selectedSlot"
                :booking-note="bookingNote"
                :pre-consultation-answers="preConsultationAnswers"
                :is-booking="isBooking"
                :available-slots="availableSlots"
                :is-loading-slots="isLoadingSlots"
                :slot-load-error="slotLoadError"
                :slot-selection-notice="slotSelectionNotice"
                :visible-slots="visibleSlots"
                :hidden-slot-count="hiddenSlotCount"
                :selected-schedule-summary="selectedScheduleSummary"
                :errors="errors"
                :is-authenticated="authUser !== null"
                :requires-email-verification="requiresEmailVerification"
                :verification-link-sent="verificationLinkSent"
                :verification-processing="verificationForm.processing"
                mode="modal"
                @select-package="selectPackage"
                @quick-select-slot="selectPackageAndSlot($event.pkg, $event.slot)"
                @clear-package="clearPackage"
                @select-slot-index="selectedSlotIndex = $event"
                @select-skill-id="selectedSkillId = $event"
                @select-subcategory-id="handleSelectSubcategory"
                @open-calendar="openCalendarModal"
                @retry-load-slots="retryLoadSlots"
                @update:booking-note="bookingNote = $event"
                @resend-verification="resendVerificationEmail"
                @open-verification-page="openVerificationPage"
                @confirm-booking="handleConfirmBooking" />
            </div>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>

  <CalendarModal
    :show="showCalendarModal"
    :available-slots="availableSlots"
    @close="closeCalendarModal"
    @select="handleSelectCalendarSlot" />

  <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />

  <BookingGuideModal
    :show="isBookingGuideShown"
    :expert-name="props.expert.name"
    @close="isBookingGuideShown = false" />
</template>
