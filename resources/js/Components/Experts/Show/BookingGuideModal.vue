<script setup lang="ts">
import { ref, onMounted, computed } from "vue";
import { Icon } from "@iconify/vue";

interface Props {
  show: boolean;
  expertName?: string;
}

const props = withDefaults(defineProps<Props>(), {
  expertName: "",
});

const emit = defineEmits<{
  close: [];
}>();

const dontShowAgain = ref<boolean>(false);
const STORAGE_KEY = "konekto_booking_guide_dismissed";

const handleClose = (): void => {
  if (dontShowAgain.value) {
    localStorage.setItem(STORAGE_KEY, "1");
  }
  emit("close");
};

const handleKeydown = (event: KeyboardEvent): void => {
  if (event.key === "Escape") {
    handleClose();
  }
};

onMounted(() => {
  document.addEventListener("keydown", handleKeydown);
});

const steps = [
  {
    number: 1,
    title: "Pilih Bidang & Paket",
    description: "Pilih bidang layanan yang dibutuhkan, lalu pilih paket konsultasi yang sesuai dengan kebutuhan Anda.",
    icon: "solar:clipboard-list-bold-duotone",
  },
  {
    number: 2,
    title: "Pilih Jadwal",
    description: "Lihat jadwal yang tersedia dan pilih waktu yang paling nyaman untuk Anda.",
    icon: "solar:calendar-bold-duotone",
  },
  {
    number: 3,
    title: "Bayar & Konfirmasi",
    description: "Lakukan pembayaran, lalu tunggu konfirmasi dari konsultan ahli.",
    icon: "solar:wallet-bold-duotone",
  },
  {
    number: 4,
    title: "Masuk ke Ruang Konsultasi",
    description: "Pada hari yang ditentukan, masuk ke ruang konsultasi virtual sesuai jadwal yang sudah dipesan.",
    icon: "solar:video-frame-bold-duotone",
  },
];

const closeLabel = computed<string>(() => {
  return dontShowAgain.value ? "Mengerti, jangan tampilkan lagi" : "Mengerti";
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="props.show"
        class="fixed inset-0 z-[200] flex items-center justify-center bg-scrim/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="booking-guide-title"
        @click.self="handleClose"
      >
        <Transition
          appear
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="scale-95 opacity-0"
          enter-to-class="scale-100 opacity-100"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="scale-100 opacity-100"
          leave-to-class="scale-95 opacity-0"
        >
          <section
            class="relative w-full max-w-md overflow-hidden rounded-2xl bg-surface-container-lowest shadow-modern-xl"
          >
            <div class="bg-primary px-6 py-8 text-center">
              <div
                class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-on-primary/20"
              >
                <Icon
                  icon="solar:calendar-bold-duotone"
                  class="h-7 w-7 text-on-primary"
                />
              </div>
              <h2
                id="booking-guide-title"
                class="text-xl font-bold text-on-primary"
              >
                Cara Booking Konsultasi
              </h2>
              <p class="mt-2 text-sm text-on-primary/80">
                {{ props.expertName ? `Booking dengan ${props.expertName}` : "Ikuti langkah berikut untuk booking konsultasi" }}
              </p>
            </div>

            <div class="p-6">
              <ol class="space-y-4">
                <li
                  v-for="step in steps"
                  :key="step.number"
                  class="flex gap-4"
                >
                  <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-on-primary"
                  >
                    <Icon :icon="step.icon" class="h-5 w-5" />
                  </div>
                  <div class="min-w-0 flex-1 pt-1">
                    <div class="flex items-center gap-2">
                      <span
                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-primary/12 text-[10px] font-bold text-primary"
                      >
                        {{ step.number }}
                      </span>
                      <h3 class="text-sm font-bold text-on-surface">
                        {{ step.title }}
                      </h3>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                      {{ step.description }}
                    </p>
                  </div>
                </li>
              </ol>

              <div
                class="mt-6 rounded-xl border border-outline-variant bg-surface-container p-4"
              >
                <div class="flex items-start gap-3">
                  <div
                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center"
                  >
                    <Icon
                      icon="solar:info-circle-bold-duotone"
                      class="h-5 w-5 text-secondary"
                    />
                  </div>
                  <p class="text-xs leading-relaxed text-on-surface-variant">
                    Anda bisa booking kapan saja selama jadwal masih tersedia.
                    Pembayaran harus dilakukan dalam waktu
                    <span class="font-semibold text-on-surface">30 menit</span>
                    setelah booking untuk mengkonfirmasi jadwal.
                  </p>
                </div>
              </div>
            </div>

            <div class="border-t border-outline-variant px-6 py-4">
              <label
                class="mb-4 flex cursor-pointer items-center gap-3 text-xs text-on-surface-variant"
              >
                <input
                  v-model="dontShowAgain"
                  type="checkbox"
                  class="h-4 w-4 rounded border-outline focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:ring-offset-surface-container-lowest"
                />
                <span>Jangan tampilkan panduan ini lagi</span>
              </label>

              <button
                type="button"
                class="w-full rounded-xl bg-primary py-3 font-label-md font-semibold text-on-primary transition-all hover:opacity-90 active:scale-[0.98]"
                @click="handleClose"
              >
                {{ closeLabel }}
              </button>
            </div>
          </section>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>