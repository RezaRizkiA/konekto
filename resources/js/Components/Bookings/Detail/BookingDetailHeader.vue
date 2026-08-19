<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
}>();
const { t } = useI18n();

const breadcrumb = computed<{ label: string; href: string }>(() => {
  if (props.booking.viewerRole === "admin") {
    return {
      label: "Appointments",
      href: route("admin.appointments.index"),
    };
  }

  if (props.booking.viewerRole === "expert") {
    return {
      label: "Daftar Konsultasi",
      href: route("expert.appointments.index"),
    };
  }

  return {
    label: t("dashboard.nav.myBookings"),
    href: route("user.appointments.index"),
  };
});
</script>

<template>
  <header class="border-b border-outline-variant pb-6">
    <nav class="mb-4 flex items-center gap-2 text-sm font-medium text-on-surface-variant">
      <Link
        :href="breadcrumb.href"
        class="transition-colors hover:text-primary">
        {{ breadcrumb.label }}
      </Link>
      <span>/</span>
      <span class="text-on-surface">{{ t("bookingDetails.header.details") }}</span>
    </nav>

    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-normal text-on-surface md:text-3xl">
          {{ t("bookingDetails.pageTitle") }}
        </h1>
        <p class="mt-2 text-sm leading-6 text-on-surface-variant">
          {{ t("bookingDetails.header.id", { code: props.booking.code }) }}
        </p>
      </div>

      <div class="flex flex-wrap gap-2">
        <BookingStatusPill
          :status="props.booking.status"
          :label="props.booking.statusLabel" />
      </div>
    </div>
  </header>
</template>
