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
  id?: number;
  subcategory_id: number;
  name: string;
  description: string;
  duration_minutes: number;
  price: number | null;
  is_active: boolean;
}

export interface EducationItem {
  institution: string;
  degree: string;
  start_year: string;
  end_year: string;
}

export interface WorkExperienceItem {
  job_title: string;
  company_name: string;
  start_year: string;
  end_year: string;
  summary?: string;
}

export interface ReviewExpert {
  email: string;
  education: EducationItem[];
  certifications: string[];
  work_experiences: WorkExperienceItem[];
  languages: string[];
  verification_doc_name: string | null;
}
