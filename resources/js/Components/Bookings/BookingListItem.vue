<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import {
  CreditCard,
  Eye,
  FileOutput,
  Headphones,
  Video,
} from "lucide-vue-next";
import { computed } from "vue";
import { useI18n } from "vue-i18n";
import BookingStatusPill from "@/Components/Bookings/BookingStatusPill.vue";
import type { BookingListItem } from "@/types";

interface Props {
  booking: BookingListItem;
}

const props = defineProps<Props>();
const { t } = useI18n();

const emit = defineEmits<{
  "manage-outcomes": [bookingId: number];
}>();

const isExpertPortal = computed(() => route().current('expert.*'));
const isCompleted = computed(() => props.booking.status === 'completed');

const canReviewSupportOptions = (): boolean => (
  props.booking.requiresSupportReview || props.booking.expertResponseState === "overdue"
);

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

const workflowHref = (): string => `${props.booking.showUrl}#support-workflow`;

const primaryAction = (): {
  href: string;
  label: string;
  type: "link" | "external";
  icon: "support" | "payment" | "meeting" | "detail";
  variant: "primary" | "secondary";
} => {
  if (canReviewSupportOptions()) {
    return {
      href: workflowHref(),
      label: t("dashboard.bookingList.reviewOptions"),
      type: "link",
      icon: "support",
      variant: "primary",
    };
  }

  if (props.booking.canContinuePayment) {
    return {
      href: props.booking.checkoutUrl,
      label: t("dashboard.bookingList.continuePayment"),
      type: "link",
      icon: "payment",
      variant: "primary",
    };
  }

  if (props.booking.canJoinMeeting && props.booking.meetingLink) {
    return {
      href: props.booking.meetingLink,
      label: t("dashboard.bookingList.joinMeeting"),
      type: "external",
      icon: "meeting",
      variant: "primary",
    };
  }

  return {
    href: props.booking.showUrl,
    label: t("dashboard.upcoming.viewBooking"),
    type: "link",
    icon: "detail",
    variant: "secondary",
  };
};
</script>

<template>
  <tr class="transition-colors hover:bg-surface-container-low">
    <td class="px-4 py-4 align-middle">
      <div class="flex min-w-0 items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-outline-variant bg-surface-container text-primary">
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
          <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
            <h2
              class="truncate text-sm font-semibold text-on-surface"
              :title="props.booking.expert.name ?? t('dashboard.bookingList.unknownExpert')">
              {{ props.booking.expert.name ?? t("dashboard.bookingList.unknownExpert") }}
            </h2>
            <span class="text-xs font-medium uppercase tracking-wider text-primary">
              {{ props.booking.code }}
            </span>
          </div>
          <p
            class="mt-1 truncate text-sm font-normal text-on-surface-variant"
            :title="props.booking.title">
            {{ props.booking.title }}
          </p>
          <p
            v-if="props.booking.requiresSupportReview || props.booking.expertResponseState === 'overdue'"
            class="mt-1 line-clamp-2 text-xs font-medium leading-5 text-error">
            {{ t("dashboard.bookingList.reviewMessage") }}
          </p>
        </div>
      </div>
    </td>

    <td class="px-4 py-4 align-middle">
      <div class="min-w-0 text-sm">
        <p class="truncate font-medium text-on-surface" :title="props.booking.dateLabel ?? ''">
          {{ props.booking.dateLabel }}
        </p>
        <p
          class="mt-1 truncate font-normal text-on-surface-variant"
          :title="`${props.booking.timeRange} ${props.booking.timezoneLabel}`">
          {{ props.booking.timeRange }} {{ props.booking.timezoneLabel }}
        </p>
      </div>
    </td>

    <td class="px-4 py-4 align-middle">
      <div class="flex flex-wrap gap-2">
        <BookingStatusPill :status="displayStatus().status" :label="displayStatus().label" />
      </div>
    </td>

    <td class="px-4 py-4 text-right align-middle">
      <div class="flex flex-col items-end gap-2">
        <a
          v-if="primaryAction().type === 'external'"
          :href="primaryAction().href"
          target="_blank"
          rel="noopener noreferrer"
          :class="[
            'inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors xl:w-auto',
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
            'inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors xl:w-auto',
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
          class="inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-1.5 text-xs font-medium text-primary transition-colors hover:border-primary hover:bg-surface-container-low xl:w-auto"
          @click="emit('manage-outcomes', props.booking.id)">
          <FileOutput class="h-3.5 w-3.5" />
          Kelola Hasil Sesi
        </button>
      </div>
    </td>
  </tr>
</template>
