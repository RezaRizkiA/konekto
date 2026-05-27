import type { FormDataConvertible } from "@inertiajs/core";

export interface ExpertCard {
  id: number;
  slug: string;
  name: string;
  title: string;
  price: string;
  startingPrice: number | null;
  rating: number;
  image: string | null;
  isTopRated: boolean;
  isTrusted: boolean;
  bio: string | null;
}

export interface ExpertGroup {
  category: string;
  experts: ExpertCard[];
}

export type CategoriesData = Record<string, Record<string, string[]> | null>;

export interface ExpertIndexFilters {
  category: string | null;
  subcategory: string | null;
  skills: string[];
  sort: string;
}

export interface ExpertIndexPageProps {
  experts: ExpertGroup[];
  categoriesData: CategoriesData;
  filters: ExpertIndexFilters;
}

export interface ExpertIndexQuery extends Record<string, FormDataConvertible> {
  category?: string;
  subcategory?: string;
  skills?: string;
  sort?: string;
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
  linkedinUrl: string | null;
  portfolioUrl: string | null;
  isTrusted: boolean;
  availabilityStatus: string | null;
  languages: string[];
  certifications: string[];
  skillsBySubcategory: Record<string, string[]>;
  subCategories: string[];
  categories: string[];
  reviews: ExpertReview[];
}

export interface ConsultationPackage {
  id: number;
  key: string;
  name: string;
  subtitle: string | null;
  description: string | null;
  difficultyLevel: string | null;
  difficultyLabel: string | null;
  duration: string;
  durationMinutes: number;
  price: number;
  formattedPrice: string;
  features: string[];
  popular: boolean;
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
}

export type CalendarSelectedSlot = AvailableSlot;

export interface ExpertShowPageProps {
  expert: ExpertShow;
  packages: ConsultationPackage[];
  available_slots: AvailableSlot[];
}

export type ExpertShowTabKey = "profil" | "keahlian" | "ulasan";
