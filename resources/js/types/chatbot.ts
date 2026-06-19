export interface HelpChatbotCta {
  label: string;
  routeName: string;
}

export interface HelpChatbotQuestion {
  id: number;
  question: string;
  answer: string;
  steps: string[];
  cta: HelpChatbotCta | null;
}

export interface HelpChatbotCategory {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  questions: HelpChatbotQuestion[];
}

export interface HelpChatbotResponse {
  categories: HelpChatbotCategory[];
}

export interface AdminHelpChatbotQuestion {
  id: number;
  categoryId: number;
  question: string;
  answer: string;
  steps: string[];
  ctaLabel: string | null;
  ctaRouteName: string | null;
  sortOrder: number;
  isActive: boolean;
}

export interface AdminHelpChatbotCategory {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  sortOrder: number;
  isActive: boolean;
  questions: AdminHelpChatbotQuestion[];
}
