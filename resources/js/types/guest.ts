import type { ExpertGroup } from "./expert";

export type { ExpertGroup };

export interface WelcomePageProps {
  canLogin: boolean;
  canRegister: boolean;
  expertGroups: ExpertGroup[];
}
