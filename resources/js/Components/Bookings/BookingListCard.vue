<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import {
  CalendarClock,
  CreditCard,
  Eye,
  FileOutput,
  Headphones,
  Video,
} from "lucide-vue-next";
import { computed } from "vue";
import { useI18n } from "vue-i18n";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import { getBookingPrimaryAction } from "@/composables/bookings/useBookingPrimaryAction";
import type { BookingListItem } from "@/types";

const props = defineProps<{
  booking: BookingListItem;
}>();

const emit = defineEmits<{
  "manage-outcomes": [bookingId: number];
}>();

const { t } = useI18n();

const isExpertPortal = computed(() => route().current('expert.*'));
const isCompleted = computed(() => props.booking.status === 'completed');

const displayStatus = (): { status: string | null; label: string | null } => {
  if (props.booking.requiresSupportReview || props.booking.expertResponseState === "overdue") {
    return {
      status: "overdue",
      label: t("dashboard.upcoming.status.overdue"),
    };
  }

  return {
    status: props.booking.status,
    label: props.booking.statusLabel,
  };
};

const primaryAction = () => getBookingPrimaryAction(props.booking, {
  review: t("dashboard.bookingList.reviewOptions"),
  payment: t("dashboard.bookingList.continuePayment"),
  meeting: t("dashboard.bookingList.joinMeeting"),
  detail: t("dashboard.upcoming.viewBooking"),
});
</script>

<template>
  <article class="flex h-full min-h-82 w-full min-w-0 flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm">
    <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div class="flex min-w-0 items-center gap-3 sm:flex-1">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-primary">
          <img
            v-if="props.booking.expert.avatar"
            :src="props.booking.expert.avatar"
            :alt="props.booking.expert.name ?? t('dashboard.bookingList.unknownExpert')"
            class="h-full w-full object-cover" />
          <span v-else class="text-base font-semibold">
            {{ (props.booking.expert.name ?? 'K').charAt(0).toUpperCase() }}
          </span>
        </div>

        <div class="min-w-0">
          <p class="text-xs font-medium uppercase tracking-wider text-primary">
            {{ props.booking.code }}
          </p>
          <h2
            class="mt-1 truncate text-sm font-semibold text-on-surface"
            :title="props.booking.expert.name ?? t('dashboard.bookingList.unknownExpert')">
            {{ props.booking.expert.name ?? t("dashboard.bookingList.unknownExpert") }}
          </h2>
        </div>
      </div>

      <BookingStatusPill
        class="max-w-full self-start"
        :status="displayStatus().status"
        :label="displayStatus().label" />
    </div>

    <div class="mt-4 flex flex-1 flex-col">
      <p
        class="line-clamp-2 min-h-12 text-sm font-normal leading-6 text-on-surface"
        :title="props.booking.title">
        {{ props.booking.title }}
      </p>

      <div class="mt-4 flex items-start gap-3 rounded-lg bg-surface-container-low px-3 py-3">
        <CalendarClock class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
        <div class="min-w-0 text-sm">
          <p
            class="truncate font-medium text-on-surface"
            :title="props.booking.dateLabel ?? ''">
            {{ props.booking.dateLabel }}
          </p>
          <p
            class="mt-1 truncate text-on-surface-variant"
            :title="`${props.booking.timeRange} ${props.booking.timezoneLabel}`">
            {{ props.booking.timeRange }} {{ props.booking.timezoneLabel }}
          </p>
        </div>
      </div>

      <div class="mt-4 min-h-6">
        <div class="flex flex-wrap gap-2">
          <BookingStatusPill
            v-if="props.booking.paymentStatusLabel && props.booking.paymentStatusLabel !== props.booking.statusLabel"
            :status="props.booking.paymentStatus"
            :label="props.booking.paymentStatusLabel"
            kind="payment" />
        </div>
      </div>

      <p
        v-if="props.booking.requiresSupportReview || props.booking.expertResponseState === 'overdue'"
        class="mt-3 rounded-lg bg-error-container px-3 py-2 text-xs font-medium leading-5 text-on-error-container">
        {{ t("dashboard.bookingList.reviewMessage") }}
      </p>
    </div>

    <a
      v-if="primaryAction().type === 'external'"
      :href="primaryAction().href"
      target="_blank"
      rel="noopener noreferrer"
      :class="[
        'mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors',
        primaryAction().variant === 'primary'
          ? 'bg-primary text-on-primary shadow-modern-sm hover:bg-tertiary'
          : 'border border-outline-variant bg-surface-container-lowest text-primary hover:border-primary hover:bg-surface-container-low',
      ]">
      <Headphones v-if="primaryAction().icon === 'support'" class="h-4 w-4" />
      <CreditCard v-else-if="primaryAction().icon === 'payment'" class="h-4 w-4" />
      <Video v-else-if="primaryAction().icon === 'meeting'" class="h-4 w-4" />
      <Eye v-else class="h-4 w-4" />
      {{ primaryAction().label }}
    </a>

    <Link
      v-else
      :href="primaryAction().href"
      :class="[
        'mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors',
        primaryAction().variant === 'primary'
          ? 'bg-primary text-on-primary shadow-modern-sm hover:bg-tertiary'
          : 'border border-outline-variant bg-surface-container-lowest text-primary hover:border-primary hover:bg-surface-container-low',
      ]">
      <Headphones v-if="primaryAction().icon === 'support'" class="h-4 w-4" />
      <CreditCard v-else-if="primaryAction().icon === 'payment'" class="h-4 w-4" />
      <Video v-else-if="primaryAction().icon === 'meeting'" class="h-4 w-4" />
      <Eye v-else class="h-4 w-4" />
      {{ primaryAction().label }}
    </Link>

    <button
      v-if="isExpertPortal && isCompleted"
      type="button"
      class="mt-2 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-medium text-primary transition-colors hover:border-primary hover:bg-surface-container-low"
      @click="emit('manage-outcomes', props.booking.id)">
      <FileOutput class="h-4 w-4" />
      Kelola Hasil Sesi
    </button>
  </article>
</template>
