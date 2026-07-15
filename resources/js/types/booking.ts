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

export type BookingAvailableActionKey =
  | "contact_support"
  | "request_reschedule"
  | "request_refund"
  | "approve_booking"
  | "reject_booking"
  | "manage_meeting_link"
  | "complete_session"
  | "propose_reschedule"
  | "decide_reschedule"
  | "admin_review_workflow";

export interface BookingAvailableAction {
  key: BookingAvailableActionKey;
  available: boolean;
  disabledReason: string | null;
  policyHint: string | null;
}

export interface BookingOutcomeReview {
  id: number;
  rating: number;
  comment: string | null;
  isAnonymous: boolean;
  expertResponse: string | null;
  expertRespondedAt: string | null;
  expertRespondedAtLabel: string | null;
  createdAtLabel: string | null;
}

export interface BookingOutcome {
  summary: string | null;
  recommendations: string | null;
  actionItems: string[];
  followUpNotes: string | null;
  publishedAt: string | null;
  publishedAtLabel: string | null;
  publishedBy: {
    id: number;
    name: string;
  } | null;
  review: BookingOutcomeReview | null;
}

export interface BookingSessionArtifacts {
  id: number;
  expertNotes: string | null;
  hasRecording: boolean;
  recordingUrl: string | null;
  hasTranscript: boolean;
  transcriptUrl: string | null;
  aiNotesStatus: "processing" | "ready" | "failed" | null;
  updatedAtLabel: string | null;
}

export interface BookingAuditTimelineEvent {
  id: number;
  eventType: string;
  label: string;
  icon: string;
  actorName: string | null;
  actorRole: "user" | "expert" | "admin" | "system" | null;
  metadata: Record<string, unknown> | null;
  occurredAt: string | null;
  occurredAtLabel: string | null;
}

export interface BookingShow {
  id: number;
  code: string;
  viewerRole: "user" | "expert" | "admin";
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
  canViewPaymentActions: boolean;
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
  activeWorkflow: {
    type: "reschedule" | "refund";
    waitingOn: string | null;
    label: string;
    severity: string;
  } | null;
  availableActions: BookingAvailableAction[];
  userReschedulesUsed: number;
  expertReschedulesUsed: number;
  maxReschedulesPerRole: number;
  reschedulePolicy: {
    used: number;
    limit: number;
    remaining: number;
    deadlineAt: string;
    deadlineLabel: string;
    statusLabel: string;
    disabledReason: string | null;
  };
  canEditPreparation: boolean;
  canManageMeetingLink: boolean;
  canCompleteSession: boolean;
  canProposeReschedule: boolean;
  canDecideReschedule: boolean;
  canUseSupportAssistant: boolean;
  canRequestRefund: boolean;
  canAdminReviewWorkflow: boolean;
  canApproveBooking: boolean;
  canRejectBooking: boolean;
  canManageOutcome: boolean;
  canManageDeliverables: boolean;
  canSubmitReview: boolean;
  preparationProgress: {
    completed: number;
    total: number;
  };
  preparation: {
    id: number | null;
    brief: string | null;
    goals: string | null;
    context: string | null;
    questionsForExpert: string | null;
    constraints: string | null;
    checklist: Array<{
      key: string;
      label: string;
      completed: boolean;
    }>;
    submittedAt: string | null;
    submittedAtLabel: string | null;
    updatedAtLabel: string | null;
    documents: Array<{
      id: number;
      name: string;
      mimeType: string | null;
      sizeBytes: number;
      sizeLabel: string;
      downloadUrl: string;
      createdAtLabel: string | null;
    }>;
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
  package: {
    id: number | null;
    name: string | null;
    tier: string | null;
    tierLabel: string | null;
    price: number;
    durationMinutes: number;
    features: string[];
    revisionsCount: number;
    deliverables: string[];
    followUpDays: number;
  } | null;
  expert: BookingExpert;
  user: {
    id: number | null;
    name: string | null;
    avatar: string | null;
  };
  transaction: BookingTransaction | null;
  supportCase: {
    id: number;
    type: string;
    category: string | null;
    categoryLabel: string;
    status: string;
    statusLabel: string;
    subject: string | null;
    description: string | null;
    createdAtLabel: string | null;
  } | null;
  refundRequests: Array<{
    id: number;
    reason: string;
    status: string;
    statusLabel: string;
    waitingOn: string | null;
    waitingOnLabel: string | null;
    amount: number | null;
    gatewayStatus: string | null;
    gatewayError: string | null;
    bankConfirmedAtLabel: string | null;
    canRetryGateway: boolean;
    createdAtLabel: string | null;
  }>;
  rescheduleRequests: Array<{
    id: number;
    appointmentId: number;
    supportCaseId: number | null;
    oldAppointmentDate: string | null;
    oldStartTime: string | null;
    oldEndTime: string | null;
    reason: string;
    status: string;
    statusLabel: string;
    requestedByRole: string;
    waitingOn: string | null;
    waitingOnLabel: string | null;
    requestedAppointmentDate: string | null;
    requestedStartTime: string | null;
    requestedEndTime: string | null;
    expiresAt: string | null;
    expiredAt: string | null;
    decidedAt: string | null;
    decisionNote: string | null;
    systemReason: string | null;
    createdAt: string | null;
    createdAtLabel: string | null;
  }>;
  outcome: BookingOutcome | null;
  sessionArtifacts: BookingSessionArtifacts | null;
  deliverables: Array<{
    id: number;
    name: string;
    mimeType: string | null;
    sizeBytes: number;
    sizeLabel: string;
    downloadUrl: string;
    createdAtLabel: string | null;
  }>;
  activityTimeline: BookingAuditTimelineEvent[];
  preConsultationAnswers?: Record<string, string> | null;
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
