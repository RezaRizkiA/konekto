<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { useI18n } from "vue-i18n";
import {
  CalendarDays,
  CheckCircle2,
  Clock,
  Eye,
  Link as LinkIcon,
  Video,
  X,
} from "lucide-vue-next";
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import type {
  ExpertDashboardMeetingPlatform,
  ExpertDashboardUpcomingAppointment,
} from "@/types/expert-dashboard";

const props = defineProps<{
  appointments: ExpertDashboardUpcomingAppointment[];
  syncedNow?: number;
}>();

const emit = defineEmits<{
  "refresh-appointments": [];
}>();
const { t } = useI18n();

const activeMeetingLinkId = ref<number | null>(null);
const activeCompleteId = ref<number | null>(null);
const processingId = ref<number | null>(null);
const clientNow = ref<number>(Date.now());
const serverNowBaseline = ref<number>(Date.now());
const clientNowBaseline = ref<number>(Date.now());
const hasRequestedCountdownRefresh = ref<boolean>(false);
let ticker: ReturnType<typeof window.setInterval> | null = null;

type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

interface MeetingLinkForm {
  meeting_link: string;
  meeting_platform: ExpertDashboardMeetingPlatform;
}

type EmptyForm = Record<string, never>;

const meetingLinkForm = useForm<MeetingLinkForm>({
  meeting_link: "",
  meeting_platform: "other",
});
const completeForm = useForm<EmptyForm>({});

const meetingPlatformOptions: Array<{
  value: ExpertDashboardMeetingPlatform;
  label: string;
}> = [
  { value: "zoom", label: "Zoom" },
  { value: "google_meet", label: "Google Meet" },
  { value: "microsoft_teams", label: "Microsoft Teams" },
  { value: "other", label: "Lainnya" },
];

const parseTimestamp = (value: string | null | undefined, fallback: number): number => {
  if (!value) {
    return fallback;
  }

  const timestamp = Date.parse(value);

  return Number.isNaN(timestamp) ? fallback : timestamp;
};

const firstServerTimestamp = computed<number>(() =>
  parseTimestamp(props.appointments[0]?.server_now, Date.now()),
);

const serverSyncedNow = computed<number>(
  () => props.syncedNow ?? (serverNowBaseline.value + (clientNow.value - clientNowBaseline.value)),
);

const activeMeetingLinkAppointment = computed<ExpertDashboardUpcomingAppointment | null>(
  () =>
    props.appointments.find(appointment => appointment.id === activeMeetingLinkId.value) ??
    null,
);

const elapsedCountdownExists = computed<boolean>(
  () =>
    props.appointments.some(appointment => {
      if (!appointment.show_countdown || !appointment.countdown_target) {
        return false;
      }

      const target = Date.parse(appointment.countdown_target);

      return !Number.isNaN(target) && target <= serverSyncedNow.value;
    }),
);

const canSubmitMeetingLink = computed<boolean>(
  () => meetingLinkForm.meeting_link.trim().length > 0,
);

const syncServerClock = (): void => {
  const now = Date.now();

  clientNow.value = now;
  clientNowBaseline.value = now;
  serverNowBaseline.value = firstServerTimestamp.value;
  hasRequestedCountdownRefresh.value = false;
};

const openMeetingLink = (appointment: ExpertDashboardUpcomingAppointment): void => {
  activeMeetingLinkId.value = appointment.id;
  activeCompleteId.value = null;
  meetingLinkForm.clearErrors();
  completeForm.clearErrors();
  meetingLinkForm.meeting_link = appointment.meeting_link ?? "";
  meetingLinkForm.meeting_platform = appointment.meeting_platform ?? "other";
};

const closeMeetingLink = (): void => {
  activeMeetingLinkId.value = null;
  meetingLinkForm.reset();
  meetingLinkForm.clearErrors();
};

const openComplete = (appointmentId: number): void => {
  activeCompleteId.value = appointmentId;
  activeMeetingLinkId.value = null;
  meetingLinkForm.clearErrors();
  completeForm.clearErrors();
};

const closeComplete = (): void => {
  activeCompleteId.value = null;
  completeForm.clearErrors();
};

const firstError = (errors: Record<string, string>): string =>
  Object.values(errors)[0] ?? "Aksi gagal diproses. Coba lagi.";

const formError = computed<string | null>(() => {
  if (activeMeetingLinkId.value !== null) {
    return Object.keys(meetingLinkForm.errors).length > 0
      ? firstError(meetingLinkForm.errors)
      : null;
  }

  if (activeCompleteId.value !== null) {
    return Object.keys(completeForm.errors).length > 0
      ? firstError(completeForm.errors)
      : null;
  }

  return null;
});

const submitMeetingLink = (appointmentId: number): void => {
  if (!canSubmitMeetingLink.value) {
    return;
  }

  processingId.value = appointmentId;
  meetingLinkForm.transform(data => {
    let link = data.meeting_link.trim();
    if (link && !/^https?:\/\//i.test(link)) {
      link = "https://" + link;
    }
    return {
      meeting_link: link,
      meeting_platform: data.meeting_platform,
    };
  }).put(route("expert.appointments.meeting-link.update", { appointment: appointmentId }), {
    preserveScroll: true,
    onSuccess: closeMeetingLink,
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const completeAppointment = (appointmentId: number): void => {
  processingId.value = appointmentId;
  completeForm.post(route("expert.appointments.complete", { appointment: appointmentId }), {
    preserveScroll: true,
    onSuccess: closeComplete,
    onFinish: () => {
      processingId.value = null;
    },
  });
};

const confirmComplete = (): void => {
  if (activeCompleteId.value === null) {
    return;
  }

  completeAppointment(activeCompleteId.value);
};

const statusLabel = (appointment: ExpertDashboardUpcomingAppointment): string =>
  appointment.status_label ?? appointment.status ?? "Status belum tersedia";

const statusTone = (appointment: ExpertDashboardUpcomingAppointment): StatusTone => {
  if (appointment.can_complete) {
    return "warning";
  }

  if (appointment.can_join_meeting || appointment.status === "in_progress") {
    return "success";
  }

  if (
    appointment.status === "confirmed" ||
    appointment.show_countdown ||
    (appointment.can_manage_meeting_link && !appointment.meeting_link)
  ) {
    return "info";
  }

  return "neutral";
};

const joinAvailableLabel = (appointment: ExpertDashboardUpcomingAppointment): string => {
  const timestamp = Date.parse(appointment.join_available_at);

  if (Number.isNaN(timestamp)) {
    return "Join belum tersedia";
  }

  const time = new Intl.DateTimeFormat("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
    timeZone: "Asia/Jakarta",
  }).format(new Date(timestamp));

  return `Bisa join pukul ${time}`;
};

const scheduleLabel = (appointment: ExpertDashboardUpcomingAppointment): string =>
  `${appointment.appointment_date} • ${appointment.start_time} - ${appointment.end_time}`;

const meetingLabel = (appointment: ExpertDashboardUpcomingAppointment): string =>
  appointment.meeting_platform_label ?? "Link meeting belum dipilih";

const cardHelperText = (appointment: ExpertDashboardUpcomingAppointment): string => {
  if (appointment.can_complete) {
    return "Sesi sudah bisa ditandai selesai setelah konsultasi berakhir.";
  }

  if (appointment.can_join_meeting && appointment.meeting_link) {
    return "Meeting aktif. Buka link sesi di tab baru saat siap bergabung.";
  }

  if (appointment.can_manage_meeting_link && !appointment.meeting_link) {
    return "Siapkan link meeting agar user bisa join saat window sesi dibuka.";
  }

  if (appointment.meeting_link) {
    return "Link meeting sudah tersedia. Akses join akan terbuka sesuai jadwal sesi.";
  }

  return "Buka detail booking untuk melihat konteks sesi, chat, dan workflow lengkap.";
};

const countdownLabel = (appointment: ExpertDashboardUpcomingAppointment): string => {
  if (!appointment.show_countdown || !appointment.countdown_target) {
    return "00:00";
  }

  const target = Date.parse(appointment.countdown_target);

  if (Number.isNaN(target)) {
    return "00:00";
  }

  const totalSeconds = Math.ceil(Math.max(target - serverSyncedNow.value, 0) / 1000);
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;

  return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
};

watch(
  () => props.appointments.map(appointment => `${appointment.id}:${appointment.server_now}`).join("|"),
  syncServerClock,
);

watch(elapsedCountdownExists, hasElapsed => {
  if (!hasElapsed || hasRequestedCountdownRefresh.value) {
    return;
  }

  hasRequestedCountdownRefresh.value = true;
  emit("refresh-appointments");
});

onMounted(() => {
  syncServerClock();
  if (props.syncedNow === undefined) {
    ticker = window.setInterval(() => {
      clientNow.value = Date.now();
    }, 1000);
  }
});

onUnmounted(() => {
  if (ticker) {
    window.clearInterval(ticker);
  }
});
</script>

<template>
  <section class="flex min-w-0 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
    <div class="flex items-center justify-between gap-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          Schedule
        </p>
        <h2 class="mt-1 text-lg font-semibold text-on-surface">Jadwal mendatang</h2>
      </div>
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
        <CalendarDays class="h-4 w-4 shrink-0 text-primary" />
      </div>
    </div>

    <div
      v-if="props.appointments.length > 0"
      class="mt-5 divide-y divide-outline-variant">
      <article
        v-for="appointment in props.appointments"
        :key="appointment.id"
        class="rounded-lg bg-surface-container-lowest py-5 first:pt-0 last:pb-0">
        <div class="flex flex-1 flex-col gap-5">
          <div class="flex min-w-0 flex-wrap items-center gap-2">
            <DashboardStatusBadge
              :label="statusLabel(appointment)"
              :tone="statusTone(appointment)" />
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">
              {{ appointment.code }}
            </span>
          </div>

          <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_auto]">
            <div class="flex min-w-0 flex-col gap-4 sm:flex-row">
              <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-outline-variant bg-surface-container">
                <img
                  v-if="appointment.user_avatar"
                  :src="appointment.user_avatar"
                  :alt="appointment.user_name"
                  class="h-full w-full object-cover" />
                <div
                  v-else
                  class="flex h-full w-full items-center justify-center bg-primary text-xl font-semibold text-on-primary">
                  {{ appointment.user_name.charAt(0).toUpperCase() }}
                </div>
              </div>

              <div class="min-w-0 flex-1">
                <h3
                  class="truncate text-xl font-semibold tracking-normal text-on-surface"
                  :title="appointment.user_name">
                  {{ appointment.user_name }}
                </h3>
                <p
                  class="mt-1 truncate text-base leading-6 text-on-surface-variant"
                  :title="`${appointment.skill} - ${appointment.title}`">
                  {{ appointment.skill }} - {{ appointment.title }}
                </p>

                <div class="mt-4 grid min-w-0 gap-2 text-sm font-medium text-on-surface sm:grid-cols-2">
                  <span
                    class="inline-flex min-w-0 items-center gap-2"
                    :title="scheduleLabel(appointment)">
                    <CalendarDays class="h-4 w-4 shrink-0 text-on-surface-variant" />
                    <span class="truncate">{{ scheduleLabel(appointment) }}</span>
                  </span>
                  <span
                    class="inline-flex min-w-0 items-center gap-2"
                    :title="meetingLabel(appointment)">
                    <Video class="h-4 w-4 shrink-0 text-on-surface-variant" />
                    <span class="truncate">{{ meetingLabel(appointment) }}</span>
                  </span>
                </div>

                <p class="mt-4 max-w-3xl text-sm leading-6 text-on-surface-variant">
                  {{ cardHelperText(appointment) }}
                </p>
              </div>
            </div>

            <div class="mt-auto flex flex-col gap-3 lg:min-w-68 lg:items-end lg:self-end">
              <div
                v-if="appointment.show_countdown"
                class="flex w-full items-center justify-between gap-4 rounded-lg bg-surface-container-low px-4 py-3 lg:w-auto lg:min-w-60">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Sesi dimulai dalam
                </span>
                <span class="text-xl font-semibold tabular-nums text-primary">
                  {{ countdownLabel(appointment) }}
                </span>
              </div>

              <button
                v-if="appointment.can_complete"
                type="button"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45 lg:w-auto"
                :disabled="processingId === appointment.id"
                @click="openComplete(appointment.id)">
                Tandai selesai
                <CheckCircle2 class="h-4 w-4" />
              </button>

              <a
                v-else-if="appointment.can_join_meeting && appointment.meeting_link"
                :href="appointment.meeting_link"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary lg:w-auto">
                Join session
                <Video class="h-4 w-4" />
              </a>

              <button
                v-else-if="appointment.can_manage_meeting_link && !appointment.meeting_link"
                type="button"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary lg:w-auto"
                @click="openMeetingLink(appointment)">
                Siapkan link meeting
                <LinkIcon class="h-4 w-4" />
              </button>

              <button
                v-else-if="appointment.meeting_link"
                type="button"
                disabled
                class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-surface-container-low px-5 py-3 text-sm font-semibold text-on-surface-variant lg:w-auto">
                {{ joinAvailableLabel(appointment) }}
                <Clock class="h-4 w-4" />
              </button>

              <Link
                v-else-if="appointment.detail_url"
                :href="appointment.detail_url"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary lg:w-auto">
                Lihat detail booking
                <Eye class="h-4 w-4" />
              </Link>

              <Link
                v-if="
                  appointment.detail_url &&
                    (appointment.can_complete ||
                      appointment.can_join_meeting ||
                      appointment.meeting_link ||
                      appointment.can_manage_meeting_link)
                "
                :href="appointment.detail_url"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-surface-container-low px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container lg:w-auto">
                Detail booking
                <Eye class="h-4 w-4" />
              </Link>

              <p
                v-if="formError && (activeCompleteId === appointment.id || activeMeetingLinkId === appointment.id)"
                class="max-w-60 text-sm leading-6 text-error lg:text-right">
                {{ formError }}
              </p>
            </div>
          </div>
        </div>
      </article>
    </div>

    <div
      v-else
      class="mt-5 flex min-h-72 flex-col justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-lowest px-6 py-12 text-center">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-surface-container text-on-surface-variant">
        <CalendarDays class="h-6 w-6" />
      </div>
      <h3 class="mt-4 font-semibold text-on-surface">Belum ada jadwal mendatang</h3>
      <p class="mt-1 text-sm leading-6 text-on-surface-variant">
        Sesi yang sudah dikonfirmasi akan muncul di sini.
      </p>
    </div>

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div
          v-if="activeMeetingLinkAppointment"
          class="fixed inset-0 z-50 flex items-end justify-center bg-scrim/45 px-4 py-4 backdrop-blur-sm lg:items-center lg:py-6"
          role="presentation"
          @click.self="closeMeetingLink">
          <section
            class="flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg"
            role="dialog"
            aria-modal="true"
            aria-labelledby="expert-meeting-link-modal-title">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
              <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  Link meeting
                </p>
                <h2
                  id="expert-meeting-link-modal-title"
                  class="mt-1 text-lg font-semibold text-on-surface">
                  Siapkan link meeting
                </h2>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">
                  Siapkan link meeting yang akan dipakai user saat window sesi dibuka.
                </p>
              </div>
              <button
                type="button"
                :disabled="processingId === activeMeetingLinkAppointment.id"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                aria-label="Tutup modal link meeting"
                @click="closeMeetingLink">
                <X class="h-5 w-5" />
              </button>
            </header>

            <form
              id="expert-meeting-link-form"
              class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6"
              @submit.prevent="submitMeetingLink(activeMeetingLinkAppointment.id)">
              <div class="grid gap-5">
                <label class="block text-sm font-semibold text-on-surface">
                  Link meeting
                  <input
                    v-model="meetingLinkForm.meeting_link"
                    type="url"
                    :disabled="processingId === activeMeetingLinkAppointment.id"
                    placeholder="https://..."
                    class="mt-2 min-h-12 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant transition-colors focus:border-primary focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60" />
                  <span class="mt-2 block text-xs font-medium leading-5 text-on-surface-variant">
                    Link ini akan digunakan tombol Join session saat window sesi dibuka.
                  </span>
                </label>

                <fieldset>
                  <legend class="text-sm font-semibold text-on-surface">
                    Platform
                  </legend>
                  <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                      v-for="platform in meetingPlatformOptions"
                      :key="platform.value"
                      type="button"
                      :disabled="processingId === activeMeetingLinkAppointment.id"
                      class="inline-flex min-h-11 items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                      :class="
                        meetingLinkForm.meeting_platform === platform.value
                          ? 'border-primary bg-primary-container text-on-primary-container shadow-modern-sm'
                          : 'border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary/40 hover:text-primary'
                      "
                      :aria-pressed="meetingLinkForm.meeting_platform === platform.value"
                      @click="meetingLinkForm.meeting_platform = platform.value">
                      {{ platform.label }}
                    </button>
                  </div>
                </fieldset>
              </div>

              <p
                v-if="formError"
                class="mt-4 rounded-lg bg-error-container px-3 py-2 text-xs font-medium text-on-error-container">
                {{ formError }}
              </p>
            </form>

            <footer class="flex shrink-0 flex-col-reverse gap-3 border-t border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
              <button
                type="button"
                :disabled="processingId === activeMeetingLinkAppointment.id"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2 text-sm font-semibold text-on-surface transition-colors hover:border-primary hover:bg-surface-container hover:text-primary disabled:cursor-not-allowed disabled:opacity-60"
                @click="closeMeetingLink">
                Tutup
              </button>
              <button
                type="submit"
                form="expert-meeting-link-form"
                :disabled="processingId === activeMeetingLinkAppointment.id || !canSubmitMeetingLink"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45">
                <LinkIcon class="h-4 w-4" />
                {{ processingId === activeMeetingLinkAppointment.id ? "Menyimpan" : "Simpan link" }}
              </button>
            </footer>
          </section>
        </div>
      </Transition>
    </Teleport>

    <ConfirmDialog
      :open="activeCompleteId !== null"
      title="Tandai sesi selesai?"
      message="Pastikan konsultasi sudah selesai. Setelah ditandai selesai, status sesi akan berubah dan user dapat melihat hasil sesi."
      confirm-label="Tandai selesai"
      cancel-label="Batal"
      :loading="activeCompleteId !== null && processingId === activeCompleteId"
      variant="primary"
      @close="closeComplete"
      @confirm="confirmComplete" />
  </section>
</template>
