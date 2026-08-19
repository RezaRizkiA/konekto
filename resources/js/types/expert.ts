import type { FormDataConvertible } from "@inertiajs/core";

export interface ExpertCard {
  id: number;
  slug: string;
  name: string;
  title: string;
  price: string;
  rating: number;
  image: string | null;
  isTrusted: boolean;
  bio: string | null;
}

export interface ExpertGroup {
  category: string;
  categorySlug: string;
  experts: ExpertCard[];
}

export interface SkillFilterOption {
  label: string;
  slug: string;
}

export interface SubcategoryFilterOption {
  label: string;
  slug: string;
  skills: SkillFilterOption[];
}

export interface CategoryFilterOption {
  label: string;
  slug: string;
  subcategories: SubcategoryFilterOption[] | null;
}

export interface CategoriesData {
  categories: CategoryFilterOption[];
}

export interface ExpertIndexFilters {
  category: string | null;
  subcategory: string | null;
  skills: string[];
  sort: string;
  search: string | null;
  min_rating: number | null;
  price: string | null;
  available: string | null;
}

export interface PopularSearchTag {
  label: string;
  slug: string;
  count: number;
}

export interface PopularSearchesData {
  categories: PopularSearchTag[];
  skills: PopularSearchTag[];
}

export interface ExpertIndexPageProps {
  experts: ExpertGroup[];
  categoriesData: CategoriesData;
  filters: ExpertIndexFilters;
  popularSearches: PopularSearchesData;
}

export interface ExpertIndexQuery extends Record<string, FormDataConvertible> {
  category?: string;
  subcategory?: string;
  skills?: string;
  sort?: string;
  search?: string;
  min_rating?: number;
  price?: string;
  available?: string;
}

export interface ExpertEducation {
  institution: string;
  degree: string;
  start_year: string;
  end_year: string;
}

export interface ExpertWorkExperience {
  job_title: string;
  company_name: string;
  start_year: string;
  end_year: string;
  summary?: string;
}

export interface ExpertReview {
  id: number;
  user: string;
  avatar: string | null;
  rating: number;
  comment: string;
  date: string | null;
}

export interface ExpertShow {
  id: number;
  slug: string;
  name: string;
  avatar: string | null;
  title: string;
  bio: string;
  rating: number;
  totalReviews: number;
  totalAppointments: number;
  yearsOfExperience: number;
  defaultSessionDuration: string;
  defaultSessionDurationMinutes: number;
  linkedinUrl: string | null;
  portfolioUrl: string | null;
  isTrusted: boolean;
  availabilityStatus: string | null;
  languages: string[];
  certifications: string[];
  education: ExpertEducation[];
  workExperiences: ExpertWorkExperience[];
  skillsBySubcategory: Record<string, string[]>;
  skills: Array<{
    id: number;
    name: string;
    slug: string;
    subcategoryId: number;
    subcategoryName: string;
    subcategorySlug: string | null;
    categorySlug: string | null;
  }>;
  subCategories: string[];
  categories: string[];
  reviews: ExpertReview[];
}

export interface ConsultationPackage {
  id: number;
  expertId?: number;
  subcategoryId?: number | null;
  subcategoryName?: string | null;
  name: string;
  description: string | null;
  durationMinutes?: number;
  price: number;
  formattedPrice: string;
  preConsultationQuestions?: string[];
  isActive?: boolean;
  sortOrder?: number;
  nearestAvailableSlot?: AvailableSlot | null;
}

export interface AvailableSlot {
  day: string;
  date: string;
  time: string;
  full: string;
  dateIso: string;
  startTime: string;
  endTime: string;
  durationMinutes: number;
  isAvailable: boolean;
  isSoldOut: boolean;
}

export type CalendarSelectedSlot = AvailableSlot;

export interface ExpertShowPageProps {
  expert: ExpertShow;
  packages: ConsultationPackage[];
  available_slots: AvailableSlot[];
}

export type ExpertShowTabKey = "profil" | "keahlian" | "ulasan";
