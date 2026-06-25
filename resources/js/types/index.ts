import type { Config } from "ziggy-js";
import type { User } from "./user";

export type { User } from "./user";

export type {
  MarketingLayoutPageProps,
  AppLayoutPageProps,
} from "./layout";

export type { CategoryNavItem, GuestNavigation, NavigationItem } from "./navigation";

export type {
  GuestCategoryItem,
  GuestExpertItem,
  WelcomePageProps,
} from "./guest";

export type {
  AvailableSlot,
  CalendarSelectedSlot,
  CategoriesData,
  CategoryFilterOption,
  ConsultationPackage,
  ExpertCard,
  ExpertGroup,
  ExpertIndexFilters,
  ExpertIndexPageProps,
  ExpertIndexQuery,
  ExpertReview,
  ExpertShow,
  ExpertShowPageProps,
  ExpertShowTabKey,
  SkillFilterOption,
  SubcategoryFilterOption,
} from "./expert";

export type {
  BookingAuditTimelineEvent,
  BookingAvailableAction,
  BookingAvailableActionKey,
  BookingCalendarRange,
  BookingCalendarViewMode,
  BookingIndexFilters,
  BookingExpert,
  BookingOutcome,
  BookingOutcomeReview,
  BookingSessionArtifacts,
  DashboardUpcomingSession,
  BookingListItem,
  BookingPagination,
  BookingShow,
  BookingStatusTab,
  BookingTransaction,
  BookingViewMode,
  MidtransSnapCallbacks,
  MidtransSnapResponse,
} from "./booking";

export type {
  AdminHelpChatbotCategory,
  AdminHelpChatbotQuestion,
  HelpChatbotCategory,
  HelpChatbotCta,
  HelpChatbotQuestion,
  HelpChatbotResponse,
} from "./chatbot";

export type {
  OnboardingProgress,
  OnboardingExpertProfile,
  OnboardingSkill,
  OnboardingSkillCategory,
  OnboardingAvailabilitySlot,
  OnboardingPackage,
  ReviewExpert,
  ReviewPackage,
} from './expert-onboarding';


export type PageProps<
  T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
  auth: {
    user: User | null;
  };
  ziggy: Config & {
    location: string;
  };
  flash?: {
    success?: string;
    error?: string;
    warning?: string;
    status?: string;
  };
};
