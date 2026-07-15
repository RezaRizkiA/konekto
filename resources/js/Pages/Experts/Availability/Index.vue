<script setup lang="ts">
import { computed } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import {
  CalendarCheck,
  Check,
  Clock,
  Copy,
  Loader2,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { OnboardingAvailabilitySlot } from "@/types/expert-onboarding";
import type { PageProps, User } from "@/types";

interface AvailabilitySlotForm {
  day_of_week: number;
  is_available: boolean;
  start_time: string;
  end_time: string;
}

interface AvailabilityForm {
  availability: AvailabilitySlotForm[];
}

const props = defineProps<{
  availability: OnboardingAvailabilitySlot[];
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

const form = useForm<AvailabilityForm>({
  availability: props.availability.map((slot) => ({
    day_of_week: slot.day_of_week,
    is_available: slot.is_available,
    start_time: slot.start_time,
    end_time: slot.end_time,
  })),
});

const activeDayCount = computed<number>(
  () => form.availability.filter((slot) => slot.is_available).length,
);

const toggleAvailability = (index: number): void => {
  form.availability[index].is_available =
    !form.availability[index].is_available;
};

const copyAvailability = (sourceIndex: number): void => {
  const source = form.availability[sourceIndex];

  form.availability.forEach((slot, index) => {
    if (index === sourceIndex || !slot.is_available) return;

    slot.start_time = source.start_time;
    slot.end_time = source.end_time;
  });
};

const saveAvailability = (): void => {
  form.put(route("expert.availability.update"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Availability" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8">
      <!-- Page header -->
      <header class="mb-6">
        <p class="text-xs font-medium uppercase tracking-wider text-on-surface-variant">
          Expert Availability
        </p>
        <h1 class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
          Jadwal Ketersediaan
        </h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
          Atur hari dan jam kerja Anda untuk menerima sesi konsultasi.
          Klien hanya bisa membooking sesi pada waktu yang Anda aktifkan.
        </p>
      </header>

      <!-- Google Calendar Sync Status Banner -->
      <div 
        class="mb-6 rounded-xl border p-4 flex items-start gap-3 shadow-modern-sm"
        :class="[
          user.calendar_connected 
            ? 'border-success/20 bg-success/5 text-success' 
            : 'border-amber-200 bg-amber-50/50 text-amber-800'
        ]"
      >
        <span 
          class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
          :class="[
            user.calendar_connected ? 'bg-success/10 text-success' : 'bg-amber-100 text-amber-800'
          ]"
        >
          <CalendarCheck class="h-4 w-4" />
        </span>
        <div class="min-w-0 flex-1 space-y-0.5">
          <h3 class="text-sm font-bold text-on-surface">
            {{ user.calendar_connected ? 'Google Calendar Sinkronisasi Aktif' : 'Rekomendasi: Hubungkan Google Calendar' }}
          </h3>
          <p class="text-xs text-on-surface-variant leading-relaxed">
            {{ user.calendar_connected 
              ? 'Kalender Anda berhasil disinkronkan secara dua arah. Pemesanan baru akan terbuat otomatis di Google Calendar Anda, dan kesibukan luar platform akan memblokir slot ketersediaan di sini.' 
              : 'Hubungkan Google Calendar Anda di Halaman Profil agar agenda pribadi/luar Konekto Anda dapat memblokir slot ketersediaan di sini secara otomatis guna menghindari bentrok jadwal.'
            }}
          </p>
          <div v-if="!user.calendar_connected" class="pt-1.5">
            <Link 
              :href="route('expert.profile.edit')" 
              class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline"
            >
              Hubungkan Google Calendar Sekarang &rarr;
            </Link>
          </div>
        </div>
      </div>

      <!-- Schedule form card -->
      <form
        class="rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm"
        @submit.prevent="saveAvailability">
        <!-- Card header -->
        <div class="flex items-start gap-3 border-b border-outline-variant p-5 sm:p-6">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <Clock class="h-5 w-5" />
          </span>
          <div class="min-w-0 flex-1">
            <h2 class="text-sm font-semibold text-on-surface">
              Weekly schedule
            </h2>
            <p class="mt-0.5 text-xs leading-5 text-on-surface-variant">
              Aktifkan hari yang Anda inginkan, lalu atur rentang waktu konsultasi.
            </p>
          </div>
          <span
            class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
            <CalendarCheck class="h-3.5 w-3.5" />
            {{ activeDayCount }} hari aktif
          </span>
        </div>

        <!-- Day rows -->
        <div class="divide-y divide-outline-variant">
          <div
            v-for="(slot, index) in form.availability"
            :key="slot.day_of_week"
            :class="[
              'flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:px-6',
              slot.is_available
                ? 'bg-surface-container-lowest'
                : 'bg-surface-container-low/50',
            ]">
            <!-- Toggle + day name -->
            <div class="flex items-center gap-3 sm:w-44 sm:shrink-0">
              <button
                type="button"
                role="switch"
                :aria-checked="slot.is_available"
                :aria-label="`Toggle ${props.availability[index]?.day_name}`"
                class="relative h-6 w-11 shrink-0 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20"
                :class="
                  slot.is_available
                    ? 'bg-primary'
                    : 'bg-outline-variant'
                "
                @click="toggleAvailability(index)">
                <span
                  class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                  :class="
                    slot.is_available
                      ? 'translate-x-5'
                      : 'translate-x-0'
                  "></span>
              </button>
              <span
                class="text-sm font-semibold"
                :class="
                  slot.is_available
                    ? 'text-on-surface'
                    : 'text-on-surface-variant'
                ">
                {{ props.availability[index]?.day_name ?? `Day ${slot.day_of_week}` }}
              </span>
            </div>

            <!-- Time inputs or unavailable label -->
            <Transition name="fade" mode="out-in">
              <div
                v-if="slot.is_available"
                :key="`time-${slot.day_of_week}`"
                class="grid flex-1 grid-cols-[1fr_auto_1fr_auto] items-center gap-3">
                <label class="sr-only" :for="`start_${slot.day_of_week}`">
                  Start time
                </label>
                <input
                  :id="`start_${slot.day_of_week}`"
                  v-model="form.availability[index].start_time"
                  type="time"
                  required
                  class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15" />
                <span class="text-xs font-medium text-on-surface-variant">
                  to
                </span>
                <label class="sr-only" :for="`end_${slot.day_of_week}`">
                  End time
                </label>
                <input
                  :id="`end_${slot.day_of_week}`"
                  v-model="form.availability[index].end_time"
                  type="time"
                  required
                  class="h-11 min-w-0 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 text-sm focus:border-tertiary focus:outline-none focus:ring-2 focus:ring-tertiary/15" />
                <button
                  type="button"
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                  :aria-label="`Copy ${props.availability[index]?.day_name ?? `day ${slot.day_of_week}`} hours to other active days`"
                  @click="copyAvailability(index)">
                  <Copy class="h-4 w-4" />
                </button>
              </div>
              <p
                v-else
                :key="`unavailable-${slot.day_of_week}`"
                class="flex-1 text-sm italic text-on-surface-variant">
                Unavailable
              </p>
            </Transition>
          </div>
        </div>

        <!-- Validation errors -->
        <div
          v-if="form.hasErrors"
          class="border-t border-outline-variant bg-error/5 px-5 py-3 sm:px-6">
          <p class="text-xs font-medium text-error">
            Mohon periksa kembali jadwal yang Anda masukkan.
          </p>
        </div>

        <!-- Submit footer -->
        <div class="flex items-center justify-end gap-3 border-t border-outline-variant px-5 py-4 sm:px-6">
          <button
            type="submit"
            :disabled="form.processing"
            class="inline-flex h-11 items-center gap-2 rounded-lg bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
            <Check v-else class="h-4 w-4" />
            <span>{{ form.processing ? "Menyimpan..." : "Simpan Jadwal" }}</span>
          </button>
        </div>
      </form>
    </div>
  </DashboardShell>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
