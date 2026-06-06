<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import axios from "axios";
import {
  Calendar,
  CheckCircle2,
  ClipboardList,
  FileUp,
  Grid2X2,
  Headphones,
  Link2,
  Plus,
  ShieldQuestion,
  Settings,
  UploadCloud,
  UserCircle,
  Video,
} from "lucide-vue-next";
import BookingHelpCard from "@/Components/Bookings/BookingHelpCard.vue";
import BookingPaymentSummary from "@/Components/Bookings/BookingPaymentSummary.vue";
import BookingSessionSummary from "@/Components/Bookings/BookingSessionSummary.vue";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import type { BookingShow, PageProps, User } from "@/types";
import type {
  DashboardNavItem,
  DashboardPrimaryAction,
} from "@/Components/Dashboard/DashboardSidebar.vue";

const props = defineProps<{
  booking: BookingShow;
}>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const isSyncingPayment = ref<boolean>(false);

const navItems = computed<DashboardNavItem[]>(() => [
  {
    label: "Overview",
    href: route("user.dashboard"),
    icon: Grid2X2,
    active: route().current("user.dashboard"),
  },
  {
    label: "My Bookings",
    href: route("bookings.index"),
    icon: Calendar,
    active: route().current("bookings.*"),
  },
  {
    label: "Profile",
    href: route("profile.edit"),
    icon: UserCircle,
  },
  {
    label: "Settings",
    href: route("profile.edit"),
    icon: Settings,
  },
]);

const primaryAction = computed<DashboardPrimaryAction>(() => ({
  label: "New Consultation",
  href: route("experts.index"),
  icon: Plus,
}));

const shouldSyncMidtransPayment = computed<boolean>(() => {
  return props.booking.canContinuePayment && props.booking.transaction?.paymentGateway === "midtrans";
});

const joinMeetingHelper = computed<string>(() => {
  if (props.booking.canJoinMeeting) {
    return "Meeting sudah tersedia untuk sesi ini.";
  }

  if (props.booking.meetingLink) {
    return "Meeting akan aktif setelah booking dikonfirmasi.";
  }

  return "Meeting link akan tampil setelah expert mengonfirmasi sesi.";
});

const noteText = computed<string>(() => props.booking.description?.trim() || "Belum ada brief kebutuhan konsultasi.");

const logout = (): void => {
  router.post(route("logout"));
};

onMounted(async () => {
  if (!shouldSyncMidtransPayment.value) {
    return;
  }

  isSyncingPayment.value = true;

  try {
    await axios.post(route("bookings.midtrans.sync-status", { appointment: props.booking.id }));
    router.reload({ only: ["booking"] });
  } catch {
    // Keep the current state if Midtrans cannot be reached.
  } finally {
    isSyncingPayment.value = false;
  }
});
</script>

<template>
  <Head title="Booking Details" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    portal-label="Client Portal"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <header class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
      <div>
        <nav class="mb-4 flex items-center gap-2 text-sm font-semibold text-on-surface-variant">
          <Link :href="route('bookings.index')" class="transition-colors hover:text-primary">My Bookings</Link>
          <span>/</span>
          <span class="text-primary">Details</span>
        </nav>
        <h1 class="text-3xl font-black tracking-normal text-primary md:text-4xl">Booking Details</h1>
        <p class="mt-2 text-base font-semibold text-on-surface-variant">ID: {{ props.booking.code }}</p>
      </div>

      <div class="flex flex-wrap gap-2">
        <BookingStatusPill :status="props.booking.status" :label="props.booking.statusLabel" />
        <BookingStatusPill
          v-if="props.booking.transaction?.paymentStatusLabel"
          :status="props.booking.transaction.paymentStatus"
          :label="isSyncingPayment ? 'Mengecek pembayaran...' : props.booking.transaction.paymentStatusLabel"
          kind="payment" />
      </div>
    </header>

    <div class="mt-10 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(280px,0.44fr)_minmax(0,1fr)]">
      <aside class="space-y-6">
        <BookingSessionSummary :booking="props.booking" />

        <div class="space-y-3">
          <a
            v-if="props.booking.canJoinMeeting"
            :href="props.booking.meetingLink ?? '#'"
            target="_blank"
            class="flex min-h-14 items-center justify-center gap-3 rounded-lg bg-primary px-5 py-4 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
            <Video class="h-5 w-5" />
            Join Meeting
          </a>
          <button
            v-else
            type="button"
            disabled
            class="flex min-h-14 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg bg-primary/45 px-5 py-4 text-sm font-black text-on-primary shadow-modern-sm">
            <Video class="h-5 w-5" />
            Join Meeting
          </button>
          <p class="text-center text-sm font-semibold text-on-surface-variant">{{ joinMeetingHelper }}</p>

          <button
            type="button"
            disabled
            class="flex min-h-12 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-black text-on-surface-variant">
            <Calendar class="h-5 w-5" />
            Reschedule Session
          </button>

          <Link
            v-if="props.booking.canContinuePayment"
            :href="route('bookings.checkout', { appointment: props.booking.id })"
            class="flex min-h-12 items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-black text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary">
            Lanjutkan Pembayaran
          </Link>
        </div>

        <BookingPaymentSummary :booking="props.booking" />
      </aside>

      <section class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
        <div class="flex flex-col gap-4 border-b border-outline-variant pb-5 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="text-2xl font-black text-primary">Persiapan Sesi</h2>
            <p class="mt-1 text-sm font-semibold text-on-surface-variant">
              Lengkapi informasi penting sebelum konsultasi dimulai.
            </p>
          </div>
          <span class="w-fit rounded-lg bg-tertiary-container px-4 py-2 text-sm font-black text-on-tertiary-container">
            {{ props.booking.preparationProgress.completed }}/{{ props.booking.preparationProgress.total }} selesai
          </span>
        </div>

        <div class="mt-6 space-y-5">
          <article class="rounded-lg border border-outline-variant p-5">
            <div class="flex items-start gap-4">
              <ClipboardList class="mt-1 h-5 w-5 shrink-0 text-primary" />
              <div class="min-w-0">
                <h3 class="text-lg font-black text-primary">Brief kebutuhan konsultasi</h3>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant">{{ noteText }}</p>
                <button
                  type="button"
                  disabled
                  class="mt-4 text-sm font-black text-on-surface-variant">
                  Edit brief segera hadir
                </button>
              </div>
            </div>
          </article>

          <article class="rounded-lg border border-outline-variant p-5">
            <div class="flex items-start gap-4">
              <FileUp class="mt-1 h-5 w-5 shrink-0 text-primary" />
              <div class="min-w-0 flex-1">
                <h3 class="text-lg font-black text-primary">Upload dokumen pendukung</h3>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">PDF, PPT, atau Excel. Fitur upload akan tersedia pada versi berikutnya.</p>
                <div class="mt-4 flex min-h-36 cursor-not-allowed flex-col items-center justify-center rounded-lg border border-dashed border-outline-variant bg-surface-container-low text-center">
                  <UploadCloud class="h-9 w-9 text-on-surface-variant" />
                  <p class="mt-3 text-sm font-semibold text-on-surface-variant">Drop files here or click to upload</p>
                  <p class="mt-2 text-xs font-black uppercase tracking-widest text-error">Segera hadir</p>
                </div>
              </div>
            </div>
          </article>

          <article class="grid gap-4 rounded-lg bg-surface-container-low p-5 sm:grid-cols-[1fr_auto] sm:items-center">
            <div class="flex items-start gap-4">
              <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
              <div>
                <h3 class="font-black text-primary">Cek jadwal</h3>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant">Jadwal konsultasi tersimpan di detail booking Anda.</p>
              </div>
            </div>
            <button
              type="button"
              disabled
              class="rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-black text-on-surface-variant">
              Add to Calendar
            </button>
          </article>

          <article class="rounded-lg bg-surface-container-low p-5">
            <div class="flex items-start gap-4">
              <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-success" />
              <div class="min-w-0 flex-1">
                <h3 class="font-black text-primary">Cek link meeting</h3>
                <div class="mt-3 flex min-w-0 items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3">
                  <Link2 class="h-5 w-5 shrink-0 text-primary" />
                  <p class="truncate text-sm font-bold text-primary">
                    {{ props.booking.meetingPlatformLabel ?? "Konekto Secure Video" }}
                  </p>
                </div>
              </div>
            </div>
          </article>
        </div>
      </section>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
      <BookingHelpCard
        title="Butuh bantuan?"
        message="Hubungi tim support jika Anda mengalami kendala pada booking atau pembayaran."
        action-label="Hubungi CS"
        href="#help-center"
        :icon="Headphones" />
      <BookingHelpCard
        title="Kebijakan pembatalan"
        message="Pembatalan dan reschedule mengikuti status booking serta waktu sesi."
        action-label="Baca Detail"
        href="#cancellation-policy"
        :icon="ShieldQuestion" />
    </div>
  </DashboardShell>
</template>
