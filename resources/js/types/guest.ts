import type { ExpertCard } from "./expert";

export type GuestExpertItem = ExpertCard & {
  bio: string | null;
};

export interface GuestCategoryItem {
  id: number;
  name: string;
  slug: string;
  icon: string | null;
}

export interface WelcomePageProps {
  canLogin: boolean;
  canRegister: boolean;
  featuredExperts: GuestExpertItem[];
  categories: GuestCategoryItem[];
}
