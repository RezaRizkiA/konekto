export type ExpertDashboardMoney = number | string | null;
export type ExpertDashboardExpertStatus =
  | "approved"
  | "pending"
  | "rejected"
  | "suspended";
export type ExpertDashboardAppointmentStatus = "confirmed" | "in_progress";
export type ExpertDashboardMeetingPlatform =
  | "zoom"
  | "google_meet"
  | "microsoft_teams"
  | "other";
export type ExpertDashboardResponseState =
  | "normal"
  | "waiting"
  | "warning_h24"
  | "urgent_h1"
  | "overdue";

export interface ExpertDashboardSummary {
  name: string;
  avatar: string | null;
  starting_package_price: ExpertDashboardMoney;
  active_package_count: number;
  rating: number | string | null;
  total_reviews: number;
  isTrusted: boolean;
  status: ExpertDashboardExpertStatus | null;
  statusLabel: string;
}

export interface ExpertDashboardStats {
  pending_requests: number;
  today_appointments: number;
  month_completed: number;
  month_earnings: ExpertDashboardMoney;
  total_completed: number;
  rating: number | string | null;
}

export interface ExpertDashboardEarningsSummary {
  total_earnings: ExpertDashboardMoney;
  pending_balance: ExpertDashboardMoney;
  last_7_days: ExpertDashboardMoney;
  this_month: ExpertDashboardMoney;
  last_month: ExpertDashboardMoney;
}

export interface ExpertDashboardPendingAppointment {
  id: number;
  user_name: string;
  user_avatar: string | null;
  skill: string;
  title: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  price: ExpertDashboardMoney;
  created_at: string | null;
  expert_response_state: ExpertDashboardResponseState;
  detail_url: string;
  chat_url: string;
}

export interface ExpertDashboardUpcomingAppointment {
  id: number;
  code: string;
  user_name: string;
  user_avatar: string | null;
  skill: string;
  title: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  starts_at: string;
  ends_at: string;
  server_now: string;
  join_available_at: string;
  show_countdown: boolean;
  countdown_target: string | null;
  status: ExpertDashboardAppointmentStatus;
  status_label: string;
  meeting_link: string | null;
  meeting_platform: ExpertDashboardMeetingPlatform | null;
  meeting_platform_label: string | null;
  can_join_meeting: boolean;
  can_manage_meeting_link: boolean;
  can_complete: boolean;
  can_propose_reschedule: boolean;
  reschedule_disabled_reason: string | null;
  detail_url: string;
  chat_url: string;
}

export interface ExpertDashboardRescheduleRequest {
  id: number;
  appointment_id: number;
  user_name: string | null;
  user_avatar: string | null;
  skill: string;
  title: string;
  current_date: string;
  current_time: string;
  requested_date: string | null;
  requested_time: string;
  reason: string;
  detail_url: string;
}
