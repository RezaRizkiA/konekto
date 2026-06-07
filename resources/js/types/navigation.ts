export interface NavigationItem {
  name: string;
  sub: string;
  icon: string;
  href: string;
}

export interface GuestNavigation {
  solutions: NavigationItem[];
  partners: NavigationItem[];
  resources: NavigationItem[];
}

export interface CategoryNavItem {
  label: string;
  slug: string;
}
