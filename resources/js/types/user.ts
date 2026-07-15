export interface User {
  id: number;
  name: string;
  email: string;
  avatar: string | null;
  locale: "id" | "en";
  email_verified_at: string | null;
  roles: string[];
  permissions: string[];
  expert_slug?: string | null;
  calendar_connected?: boolean;
}
