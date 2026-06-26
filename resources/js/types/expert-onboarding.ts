export interface OnboardingProgress {
  profile_complete: boolean;
  skills_complete: boolean;
  availability_set: boolean;
  packages_set: boolean;
}

export interface OnboardingExpertProfile {
  profession: string | null;
  linkedin_url: string | null;
  portfolio_url: string | null;
  years_of_experience: number | null;
  bio: string | null;
}

export interface OnboardingSkill {
  id: number;
  name: string;
}

export interface OnboardingSkillCategory {
  id: number;
  name: string;
  sub_categories: Array<{
    id: number;
    name: string;
    skills: OnboardingSkill[];
  }>;
}

export interface OnboardingAvailabilitySlot {
  day_of_week: number;
  day_name: string;
  is_available: boolean;
  start_time: string;
  end_time: string;
}

export interface OnboardingPackage {
  key: 'basic' | 'standard' | 'advanced';
  name: string;
  subtitle: string;
  difficulty_level: string;
  price: number | null;
  features: string[];
  is_active: boolean;
  sort_order: number;
}

export interface ReviewExpert {
  email: string;
  education: string | null;
  certifications: string[];
  languages: string[];
  verification_doc_name: string | null;
}
