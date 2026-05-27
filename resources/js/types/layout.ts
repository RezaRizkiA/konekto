import type { User } from "./user";

export type GuestLayoutPageProps = Record<string, unknown> & {
  canLogin?: boolean;
  canRegister?: boolean;
};

export type AuthenticatedLayoutPageProps = Record<string, unknown> & {
  auth: {
    user: User | null;
  };
};
