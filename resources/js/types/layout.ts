import type { User } from "./user";
import type { Config } from "ziggy-js";

type SharedPageState = {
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
  errors: Record<string, string>;
  showLoginModal?: boolean;
};

export type MarketingLayoutPageProps = Record<string, unknown> & SharedPageState & {
  canLogin?: boolean;
  canRegister?: boolean;
};

export type AppLayoutPageProps = Record<string, unknown> & SharedPageState;
