// Composables/useFormErrorHandler.ts
import { type InertiaForm } from "@inertiajs/vue3";

/**
 * Type-safe form error handler for Inertia forms
 */
export function useFormErrorHandler<T extends Record<string, any>>(
  form: InertiaForm<T>,
) {
  const clearErrorOnBlur = (field: keyof T & string) => {
    if ((form.errors as any)[field]) {
      form.clearErrors(field as any);
    }
  };

  const getError = (field: keyof T & string): string | undefined => {
    return (form.errors as any)[field];
  };

  return {
    clearErrorOnBlur,
    getError,
  };
}
