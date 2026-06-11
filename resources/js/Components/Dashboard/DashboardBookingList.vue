<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Calendar, ChevronRight, Clock, CreditCard, Headphones, Video } from "lucide-vue-next";
import { useI18n } from "vue-i18n";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingListItem } from "@/types";

interface Props {
  bookings: BookingListItem[];
  embedded?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  embedded: false,
});
const { t } = useI18n();

const canReviewSupportOptions = (booking: BookingListItem): boolean => (
  booking.requiresSupportReview && booking.availableActions.length > 0
);

const hasPrimaryAction = (booking: BookingListItem): boolean => (
  canReviewSupportOptions(booking) || booking.canContinuePayment || booking.canJoinMeeting
);

const displayStatus = (booking: BookingListItem): { status: string | null; label: string | null } => {
  if (booking.requiresSupportReview) {
    return {
      status: "overdue",
      label: t("dashboard.upcoming.status.overdue"),
    };
  }

  return {
    status: booking.status,
    label: booking.statusLabel,
  };
};
</script>

<template>
  <div>
    <div
      v-if="bookings.length > 0"
      :class="[
        'overflow-hidden rounded-lg bg-surface-container-lowest',
        props.embedded ? '' : 'border border-outline-variant shadow-modern-sm',
      ]">
      <div
        :class="[
          'hidden items-center gap-5 bg-surface-container-low px-4 py-3 text-xs font-semibold uppercase tracking-wider text-on-surface-variant lg:grid',
          props.embedded
            ? 'lg:grid-cols-[minmax(18rem,0.8fr)_minmax(18rem,0.72fr)_minmax(12rem,0.42fr)]'
            : 'lg:grid-cols-[minmax(18rem,0.72fr)_minmax(18rem,0.58fr)_minmax(13rem,0.38fr)_minmax(8.5rem,auto)]',
        ]">
        <span>{{ t("dashboard.bookingList.booking") }}</span>
        <span>{{ t("dashboard.bookingList.schedule") }}</span>
        <span>{{ t("dashboard.bookingList.status") }}</span>
        <span v-if="!props.embedded" class="text-right">{{ t("dashboard.bookingList.action") }}</span>
      </div>

      <div class="divide-y divide-outline-variant">
        <article
          v-for="booking in bookings"
          :key="booking.id"
          class="group relative transition-colors hover:bg-surface-container-low">
          <Link
            :href="booking.showUrl"
            class="absolute inset-0 z-10"
            :aria-label="t('dashboard.bookingList.openDetails', { code: booking.code })" />

          <div
            :class="[
              'pointer-events-none relative z-20 grid gap-4 px-4 py-4 lg:min-h-21 lg:items-center lg:gap-5',
              props.embedded
                ? 'lg:grid-cols-[minmax(18rem,0.8fr)_minmax(18rem,0.72fr)_minmax(12rem,0.42fr)]'
                : 'lg:grid-cols-[minmax(18rem,0.72fr)_minmax(18rem,0.58fr)_minmax(13rem,0.38fr)_minmax(8.5rem,auto)]',
            ]">
            <div class="flex min-w-0 items-center gap-3">
              <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-primary">
                <img
                  v-if="booking.expert.avatar"
                  :src="booking.expert.avatar"
                  :alt="booking.expert.name ?? t('dashboard.bookingList.unknownExpert')"
                  class="h-full w-full object-cover" />
                <span v-else class="text-base font-bold">
                  {{ (booking.expert.name ?? "K").charAt(0).toUpperCase() }}
                </span>
              </div>

              <div class="min-w-0">
                <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                  <h3
                    class="truncate text-base font-semibold text-on-surface"
                    :title="booking.expert.name ?? t('dashboard.bookingList.unknownExpert')">
                    {{ booking.expert.name ?? t("dashboard.bookingList.unknownExpert") }}
                  </h3>
                  <span class="text-xs font-semibold uppercase tracking-wider text-primary">
                    {{ booking.code }}
                  </span>
                </div>
                <p
                  class="mt-1 truncate text-sm font-medium text-on-surface-variant"
                  :title="booking.title">
                  {{ booking.title }}
                </p>
              </div>
            </div>

            <div class="grid min-w-0 gap-1.5 text-sm font-medium text-on-surface sm:grid-cols-2 lg:flex lg:items-center lg:gap-4">
              <p
                class="flex min-w-0 items-center gap-2"
                :title="booking.dateLabel ?? ''">
                <Calendar class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">{{ booking.dateLabel }}</span>
              </p>
              <p
                class="flex min-w-0 items-center gap-2"
                :title="`${booking.timeRange} ${booking.timezoneLabel}`">
                <Clock class="h-4 w-4 shrink-0 text-on-surface-variant" />
                <span class="truncate">{{ booking.timeRange }} {{ booking.timezoneLabel }}</span>
              </p>
            </div>

            <div class="flex flex-wrap gap-2 lg:items-center">
              <BookingStatusPill
                :status="displayStatus(booking).status"
                :label="displayStatus(booking).label" />
              <BookingStatusPill
                v-if="booking.paymentStatusLabel && booking.paymentStatusLabel !== booking.statusLabel"
                :status="booking.paymentStatus"
                :label="booking.paymentStatusLabel"
                kind="payment" />
            </div>

            <div
              v-if="!props.embedded"
              class="flex items-center justify-end gap-2">
              <Link
                v-if="canReviewSupportOptions(booking)"
                :href="`${booking.showUrl}#support-workflow`"
                class="pointer-events-auto relative z-30 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-error-container px-4 py-2 text-sm font-semibold text-on-error-container shadow-modern-sm transition-colors hover:bg-error-container/80 sm:w-auto">
                <Headphones class="h-4 w-4" />
                {{ t("dashboard.bento.actions.reviewBooking") }}
              </Link>

              <Link
                v-else-if="booking.canContinuePayment"
                :href="booking.checkoutUrl"
                class="pointer-events-auto relative z-30 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary sm:w-auto">
                <CreditCard class="h-4 w-4" />
                {{ t("dashboard.bookingList.continuePayment") }}
              </Link>

              <a
                v-else-if="booking.canJoinMeeting"
                :href="booking.meetingLink ?? '#'"
                target="_blank"
                rel="noopener noreferrer"
                class="pointer-events-auto relative z-30 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary sm:w-auto">
                <Video class="h-4 w-4" />
                {{ t("dashboard.bookingList.joinMeeting") }}
              </a>

              <ChevronRight
                v-if="!hasPrimaryAction(booking)"
                class="ml-auto hidden h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-hover:translate-x-1 group-hover:text-primary sm:block" />
            </div>
          </div>
        </article>
      </div>
    </div>

    <div
      v-if="bookings.length === 0"
      :class="[
        'rounded-lg bg-surface-container-lowest p-5 text-sm font-medium text-on-surface-variant',
        props.embedded ? 'bg-surface-container-low' : 'border border-dashed border-outline-variant',
      ]">
      {{ t("dashboard.empty.recentBookings") }}
    </div>
  </div>
</template>
