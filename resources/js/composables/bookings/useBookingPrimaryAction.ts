import type { BookingListItem } from "@/types";

export interface BookingPrimaryAction {
  href: string;
  label: string;
  type: "link" | "external";
  icon: "support" | "payment" | "meeting" | "detail";
  variant: "primary" | "secondary";
}

export const getBookingPrimaryAction = (
  booking: BookingListItem,
  labels: {
    review: string;
    payment: string;
    meeting: string;
    detail: string;
  },
): BookingPrimaryAction => {
  if (booking.requiresSupportReview || booking.expertResponseState === "overdue") {
    return {
      href: `${booking.showUrl}#support-workflow`,
      label: labels.review,
      type: "link",
      icon: "support",
      variant: "primary",
    };
  }

  if (booking.canContinuePayment) {
    return {
      href: booking.checkoutUrl,
      label: labels.payment,
      type: "link",
      icon: "payment",
      variant: "primary",
    };
  }

  if (booking.canJoinMeeting && booking.meetingLink) {
    return {
      href: booking.meetingLink,
      label: labels.meeting,
      type: "external",
      icon: "meeting",
      variant: "primary",
    };
  }

  return {
    href: booking.showUrl,
    label: labels.detail,
    type: "link",
    icon: "detail",
    variant: "secondary",
  };
};
