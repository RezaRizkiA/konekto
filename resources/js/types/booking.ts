export interface BookingExpert {
  id: number | null;
  slug: string | null;
  name: string | null;
  avatar: string | null;
  profession: string | null;
  rating: number;
  totalReviews: number;
  yearsOfExperience: number;
  isTrusted: boolean;
}

export interface BookingTransaction {
  id: number;
  paymentStatus: string;
  paymentStatusLabel: string;
  paymentMethod: string | null;
  paymentMethodLabel: string | null;
  paymentGateway: string | null;
  formattedAmount: string;
  platformFeeAmount: number;
  paymentGatewayFee: number;
  formattedPaymentGatewayFee: string;
  expertEarning: number;
  formattedExpertEarning: string;
  paymentUrl: string | null;
}

export type BookingAvailableAction =
  | "contact_support"
  | "request_reschedule"
  | "request_refund";

export interface BookingShow {
  id: number;
  code: string;
  title: string | null;
  description: string | null;
  status: string | null;
  statusLabel: string | null;
  meetingLink: string | null;
  meetingPlatform: string | null;
  meetingPlatformLabel: string | null;
  paymentExpiresAt: string | null;
  canRetryPayment: boolean;
  canContinuePayment: boolean;
  canJoinMeeting: boolean;
  canReschedule: boolean;
  startsAt: string;
  endsAt: string;
  serverNow: string;
  joinAvailableAt: string;
  showCountdown: boolean;
  countdownTarget: string | null;
  urgencyState: string;
  expertResponseState: string;
  requiresSupportReview: boolean;
  availableActions: BookingAvailableAction[];
  preparationProgress: {
    completed: number;
    total: number;
  };
  appointmentDate: string | null;
  formattedDate: string | null;
  timeStr: string;
  durationMinutes: number;
  durationLabel: string;
  formattedPrice: string;
  formattedPlatformFee: string;
  formattedPaymentGatewayFee: string;
  formattedServiceFee: string;
  formattedTotalPayment: string;
  packageName: string;
  expert: BookingExpert;
  transaction: BookingTransaction | null;
  supportCase: {
    id: number;
    type: string;
    status: string;
    subject: string | null;
    description: string | null;
    createdAtLabel: string | null;
  } | null;
  refundRequests: Array<{
    id: number;
    reason: string;
    status: string;
    amount: number | null;
    createdAtLabel: string | null;
  }>;
  rescheduleRequests: Array<{
    id: number;
    reason: string;
    status: string;
    requestedAppointmentDate: string | null;
    requestedStartTime: string | null;
    requestedEndTime: string | null;
    createdAtLabel: string | null;
  }>;
}

export interface DashboardUpcomingSession {
  id: number;
  code: string;
  expertName: string;
  expertAvatar: string | null;
  sessionTitle: string;
  dateLabel: string | null;
  timeRange: string;
  timezoneLabel: string;
  meetingLabel: string;
  meetingLink: string | null;
  status: string | null;
  statusLabel: string | null;
  paymentStatus: string | null;
  paymentStatusLabel: string | null;
  startsAt: string;
  endsAt: string;
  serverNow: string;
  canViewBooking: boolean;
  canJoinMeeting: boolean;
  joinAvailableAt: string;
  showCountdown: boolean;
  countdownTarget: string | null;
  urgencyState: string;
  expertResponseState: string;
  primaryAction: "view_booking" | "join_meeting" | "disabled";
}

export interface BookingListExpert {
  name: string | null;
  avatar: string | null;
  profession: string | null;
}

export interface BookingListItem {
  id: number;
  code: string;
  title: string;
  status: string | null;
  statusLabel: string | null;
  urgencyState: string;
  expertResponseState: string;
  requiresSupportReview: boolean;
  availableActions: BookingAvailableAction[];
  paymentStatus: string | null;
  paymentStatusLabel: string | null;
  expert: BookingListExpert;
  appointmentDate: string | null;
  dateLabel: string | null;
  dateParts: {
    day: string | null;
    month: string | null;
    year: string | null;
  };
  timeRange: string;
  timezoneLabel: string;
  meetingLink: string | null;
  canContinuePayment: boolean;
  canJoinMeeting: boolean;
  showUrl: string;
  checkoutUrl: string;
}

export interface BookingStatusTab {
  value: string;
  label: string;
}

export type BookingViewMode = "card" | "table" | "calendar";
export type BookingCalendarViewMode = "month" | "week" | "day";

export interface BookingIndexFilters {
  status: string;
  search: string;
  sort: string;
  date: string | null;
  view: BookingViewMode;
  calendarView: BookingCalendarViewMode;
  anchorDate: string;
}

export interface BookingCalendarRange {
  start: string;
  end: string;
}

export interface BookingPagination {
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  nextPageUrl: string | null;
  previousPageUrl: string | null;
}

export interface MidtransSnapResponse {
  snap: {
    token: string | null;
    redirectUrl: string | null;
    expiresAt: string | null;
  };
}

export interface MidtransSnapCallbacks {
  onSuccess?: (result: unknown) => void;
  onPending?: (result: unknown) => void;
  onError?: (result: unknown) => void;
  onClose?: () => void;
}
