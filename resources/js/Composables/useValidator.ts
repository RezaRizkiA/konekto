// Composables/useValidator.ts
import { type InertiaForm } from "@inertiajs/vue3";
import { z } from "zod";


export function useValidator() {
  const validate = <T extends Record<string, any>, S extends z.ZodSchema<any>>(
    form: InertiaForm<T>,
    schema: S,
    data: z.input<S>,
  ): boolean => {
    form.clearErrors();

    const dataToValidate = data as z.input<S>;

    const result = schema.safeParse(dataToValidate);

    if (!result.success) {
      const formattedErrors: Partial<Record<keyof T, string>> = {};

      for (const issue of result.error.issues) {
        const key = issue.path[0] as keyof T;

        if (!formattedErrors[key]) {
          formattedErrors[key] = issue.message;
        }
      }

      form.setError(formattedErrors as any);

      console.warn("Zod validation failed:", formattedErrors);

      return false;
    }

    return true;
  };

  return { validate };
}
