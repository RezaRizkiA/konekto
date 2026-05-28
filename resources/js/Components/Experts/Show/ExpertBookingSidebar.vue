<script setup lang="ts">
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import type {
  AvailableSlot,
  ConsultationPackage,
  ExpertShow,
  User,
} from "@/types";
import axios from "axios";
import CalendarModal from "@/Components/Layout/App/CalendarModal.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";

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

interface AppPageProps extends Record<string, unknown> {
  auth?: {
    user: User | null;
  };
  errors?: PageErrors;
}

const props = defineProps<Props>();

const page = usePage<AppPageProps>();

const selectedPackage = ref<ConsultationPackage | null>(null);
const selectedSlotIndex = ref<number | null>(null);
const bookingNote = ref<string>("");
const isBooking = ref<boolean>(false);
const availableSlots = ref<AvailableSlot[]>([]);
const isLoadingSlots = ref<boolean>(false);
const showCalendarModal = ref<boolean>(false);
const isLoginModalOpen = ref<boolean>(false);

const errors = computed<PageErrors>(() => {
  return page.props.errors ?? {};
});

const authUser = computed<User | null>(() => {
  return page.props.auth?.user ?? null;
});

const firstAvailableSlot = computed<AvailableSlot | null>(() => {
  return availableSlots.value[0] ?? null;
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

const fetchAvailableSlots = async (pkg: ConsultationPackage): Promise<void> => {
  isLoadingSlots.value = true;
  availableSlots.value = [];
  selectedSlotIndex.value = null;

  try {
    const response = await axios.get<AvailableSlotsResponse>(
      route("experts.available-slots", { expert: props.expert.slug }),
      {
        params: {
          consultation_package_id: pkg.id,
          days: 30,
        },
      },
    );

    availableSlots.value = response.data.slots;
  } catch {
    availableSlots.value = [];
  } finally {
    isLoadingSlots.value = false;
  }
};

const selectPackage = async (pkg: ConsultationPackage): Promise<void> => {
  selectedPackage.value = pkg;
  selectedSlotIndex.value = null;
  bookingNote.value = "";

  await fetchAvailableSlots(pkg);
};

const clearPackage = (): void => {
  selectedPackage.value = null;
  selectedSlotIndex.value = null;
  bookingNote.value = "";
  availableSlots.value = [];
};

const handleSelectCalendarSlot = (slot: AvailableSlot): void => {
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

const handleConfirmBooking = (): void => {
  if (authUser.value === null) {
    isLoginModalOpen.value = true;
    return;
  }

  if (selectedPackage.value === null || selectedSlot.value === null) {
    return;
  }

  isBooking.value = true;

  const cleanTime =
    selectedSlot.value.startTime ||
    selectedSlot.value.time.replace("WIB", "").trim();

  router.post(
    route("experts.bookings.store", { expert: props.expert.slug }),
    {
      consultation_package_id: selectedPackage.value.id,
      date: selectedSlot.value.dateIso,
      start_time: cleanTime,
      description:
        bookingNote.value ||
        `Konsultasi ${selectedPackage.value.name} dengan ${props.expert.name}`,
    },
    {
      preserveScroll: true,
      onFinish: () => {
        isBooking.value = false;
      },
    },
  );
};
</script>

<template>
  <div class="sticky top-24">
    <div
      class="max-h-[calc(100dvh-8rem)] overflow-y-auto overscroll-contain rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm scrollbar-thin">
      <template v-if="selectedPackage === null">
        <div class="p-6 space-y-4">
          <div>
            <h3 class="text-lg font-bold text-primary">
              Pilih Paket Konsultasi
            </h3>
            <p class="text-xs text-secondary mt-1">
              Pilih layanan berdasarkan tingkat kebutuhan dan kompleksitas
              masalah.
            </p>
          </div>

          <div class="space-y-4">
            <article
              v-for="pkg in props.packages"
              :key="pkg.id"
              class="p-4 rounded-xl border bg-surface-container-lowest transition-colors group relative"
              :class="
                pkg.popular
                  ? 'border-2 border-primary'
                  : 'border-outline-variant hover:border-primary'
              ">
              <div
                v-if="pkg.popular"
                class="absolute -top-3 left-4 bg-primary text-on-primary px-3 py-1 rounded-full text-[10px] font-bold tracking-wider uppercase">
                Populer
              </div>

              <div :class="pkg.popular ? 'mb-3 mt-1' : 'mb-3'">
                <h4
                  class="font-label-md font-bold text-primary group-hover:text-primary transition-colors">
                  {{ pkg.name }}
                </h4>

                <p
                  v-if="pkg.subtitle"
                  class="text-[11px] text-secondary mt-0.5">
                  {{ pkg.subtitle }}
                </p>
              </div>

              <ul class="text-[12px] text-on-surface-variant space-y-1.5 mb-4">
                <li
                  v-for="feature in pkg.features"
                  :key="feature"
                  class="flex items-center gap-2">
                  <Icon
                    icon="solar:check-read-linear"
                    class="w-4 h-4 text-primary shrink-0" />
                  <span>{{ feature }}</span>
                </li>
              </ul>

              <div class="py-3 border-t border-outline-variant/30">
                <div class="flex justify-between items-center gap-3 mb-3">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <Icon
                      icon="solar:wallet-money-bold-duotone"
                      class="w-4.5 h-4.5 text-primary shrink-0" />
                    <span class="text-primary font-bold text-label-md truncate">
                      {{ pkg.formattedPrice }}
                    </span>
                  </div>

                  <div class="flex items-center gap-1 text-secondary shrink-0">
                    <Icon
                      icon="solar:clock-circle-bold-duotone"
                      class="w-4 h-4" />
                    <span class="text-[11px] font-medium">
                      {{ pkg.duration }}
                    </span>
                  </div>
                </div>

                <div class="flex items-center gap-1.5 text-secondary mb-4">
                  <Icon
                    icon="solar:calendar-bold-duotone"
                    class="w-4 h-4 shrink-0" />

                  <span class="text-[11px]">
                    Klik
                    <span class="text-primary font-semibold">See Times</span>
                    untuk melihat jadwal tersedia
                  </span>
                </div>

                <button
                  type="button"
                  class="w-full py-2.5 rounded-lg bg-primary text-on-primary font-label-md hover:opacity-90 active:scale-95 transition-all"
                  @click.stop="selectPackage(pkg)">
                  See Times
                </button>
              </div>
            </article>
          </div>

          <p
            v-if="errors.consultation_package_id"
            class="text-xs font-semibold text-red-500 flex items-center gap-1">
            <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
            {{ errors.consultation_package_id }}
          </p>
        </div>
      </template>

      <template v-else>
        <div class="p-6 space-y-6">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:text-primary transition-colors group"
            @click="clearPackage">
            <Icon
              icon="solar:arrow-left-linear"
              class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" />
            Kembali ke paket
          </button>

          <div
            class="p-4 rounded-xl border border-outline-variant bg-surface-container-low">
            <p
              class="text-[10px] font-bold text-secondary uppercase tracking-widest mb-1">
              Paket Terpilih
            </p>

            <h4 class="text-base font-bold text-primary">
              {{ selectedPackage.name }}
            </h4>

            <p
              v-if="selectedPackage.subtitle"
              class="text-xs text-on-surface-variant mt-1">
              {{ selectedPackage.subtitle }}
            </p>

            <div class="flex items-center gap-3 mt-2">
              <span class="text-sm font-bold text-primary">
                {{ selectedPackage.formattedPrice }}
              </span>

              <span class="flex items-center gap-1 text-xs text-secondary">
                <Icon
                  icon="solar:clock-circle-bold-duotone"
                  class="w-3.5 h-3.5" />
                {{ selectedPackage.duration }}
              </span>
            </div>
          </div>

          <div class="space-y-3">
            <h4 class="text-base font-bold text-primary">
              Waktu & Tanggal yang tersedia
            </h4>

            <div
              v-if="isLoadingSlots"
              class="flex flex-col items-center justify-center py-6 text-center bg-surface-container rounded-xl border border-outline-variant">
              <Icon
                icon="solar:refresh-circle-bold-duotone"
                class="w-8 h-8 text-outline mb-2 animate-spin" />
              <p class="text-sm font-medium text-on-surface-variant">
                Memuat jadwal tersedia...
              </p>
            </div>

            <div
              v-else-if="availableSlots.length === 0"
              class="flex flex-col items-center justify-center py-6 text-center bg-surface-container rounded-xl border border-outline-variant">
              <Icon
                icon="solar:calendar-minimalistic-bold-duotone"
                class="w-8 h-8 text-outline mb-2" />
              <p class="text-sm font-medium text-on-surface-variant">
                Tidak ada slot tersedia
              </p>
              <p class="text-xs text-outline mt-0.5">
                Coba pilih paket lain atau cek kalender lengkap
              </p>
            </div>

            <div v-else class="grid grid-cols-2 gap-2.5">
              <button
                v-for="(slot, index) in visibleSlots"
                :key="`${slot.dateIso}-${slot.startTime}-${slot.endTime}`"
                type="button"
                class="flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all"
                :class="
                  selectedSlotIndex === index
                    ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                    : 'border-outline-variant bg-surface-container-lowest hover:border-primary/50'
                "
                @click="selectedSlotIndex = index">
                <span class="text-xs font-semibold text-on-surface">
                  {{ slot.day }}, {{ slot.date }}
                </span>
                <span class="text-sm font-bold text-primary mt-0.5">
                  {{ slot.startTime }} WIB
                </span>
              </button>
            </div>

            <button
              type="button"
              class="text-xs font-semibold text-primary hover:text-primary/80 transition-colors"
              @click="showCalendarModal = true">
              Lihat kalender lengkap
            </button>

            <p v-if="hiddenSlotCount > 0" class="text-[11px] text-secondary">
              +{{ hiddenSlotCount }} slot lainnya tersedia di kalender lengkap.
            </p>

            <p
              v-if="errors.start_time"
              class="text-xs font-semibold text-red-500 mt-1.5 flex items-center gap-1">
              <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
              {{ errors.start_time }}
            </p>

            <p
              v-if="errors.date"
              class="text-xs font-semibold text-red-500 mt-1.5 flex items-center gap-1">
              <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
              {{ errors.date }}
            </p>
          </div>

          <div class="space-y-2">
            <h4 class="text-base font-bold text-primary">Note Booking</h4>

            <textarea
              v-model="bookingNote"
              rows="4"
              placeholder="Ceritakan singkat kebutuhan konsultasi Anda..."
              class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest p-3.5 text-sm text-on-surface placeholder:text-outline focus:outline-none focus:border-primary/50 focus:ring-1 focus:ring-primary/20 transition-all resize-none" />

            <p
              v-if="errors.description"
              class="text-xs font-semibold text-red-500 mt-1 flex items-center gap-1">
              <Icon icon="solar:info-circle-bold" class="w-4 h-4 shrink-0" />
              {{ errors.description }}
            </p>
          </div>

          <div
            v-if="selectedScheduleSummary"
            class="py-4 border-t border-b border-outline-variant/30 mb-4">
            <div class="flex justify-between items-center mb-1">
              <span
                class="text-[10px] text-secondary font-bold uppercase tracking-wider">
                Ringkasan Jadwal
              </span>
            </div>

            <div class="flex justify-between items-end gap-4">
              <div class="space-y-0.5">
                <p class="text-xs font-bold text-primary">
                  {{ selectedScheduleSummary.date }}
                </p>
                <p class="text-[12px] text-secondary">
                  {{ selectedScheduleSummary.time }}
                </p>
              </div>

              <div class="text-right shrink-0">
                <p class="text-[10px] text-secondary font-medium">
                  Total Biaya
                </p>
                <p class="text-lg font-bold text-primary">
                  {{ selectedScheduleSummary.price }}
                </p>
              </div>
            </div>
          </div>

          <button
            type="button"
            :disabled="selectedSlotIndex === null || isBooking"
            class="w-full py-3.5 rounded-xl bg-on-surface text-surface text-sm font-bold hover:bg-on-surface/90 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
            @click="handleConfirmBooking">
            {{
              authUser === null
                ? "Login untuk Booking"
                : isBooking
                  ? "Memproses..."
                  : "Konfirmasi Jadwal"
            }}
          </button>
        </div>
      </template>
    </div>
  </div>

  <CalendarModal
    :show="showCalendarModal"
    :available-slots="availableSlots"
    @close="showCalendarModal = false"
    @select="handleSelectCalendarSlot" />

  <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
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
