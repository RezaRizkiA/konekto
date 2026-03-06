import { string, z } from "zod";

export function useValidator() {
  const validate = (form: any, schmea: z.ZodType<any, any, any>) => {
    form.clearErrors();

    const result = schmea.safeParse(form.data);

    if (!result.success) {
      const formattedErrors: Record<string, string> = {};

      result.error.issues.forEach(issue => {
        const key = issue.path[0] as string;
        if (!formattedErrors[key]) {
          formattedErrors[key] = issue.message;
        }
      });

      form.setError(formattedErrors);

      console.error("Validation errors:", formattedErrors);

      return false;
    }

    return true;
  };

  return { validate };
}
