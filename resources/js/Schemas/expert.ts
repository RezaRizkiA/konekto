import { hostname, z } from "zod";
import { registerSchema } from "../Schemas/common";

// Step 1 (account setup) reuses the shared registration schema so both the
// user and expert registration flows enforce identical validation rules.
export const step1Schema = registerSchema;

export const step2Schema = z.object({
  profession: z
    .string({ error: "Profession is required" })
    .trim()
    .min(5, "Profession must be at least 5 characters")
    .max(100, "Profession must not exceed 100 characters"),

  linkedin_url: z
    .string({ error: "LinkedIn URL is required" })
    .trim()
    .min(1, "LinkedIn profile URL is required")
    .max(255, "LinkedIn URL must not exceed 255 characters")
    .refine((val) => /^https?:\/\//i.test(val), {
      message: "LinkedIn URL must start with http:// or https://",
    })
    .refine((val) => {
      try {
        const parsed = new URL(val);
        return ["http:", "https:"].includes(parsed.protocol);
      } catch {
        return false;
      }
    }, {
      message: "Please enter a valid URL",
    })
    .refine((val) => /^https?:\/\/(www\.)?([a-z]{2,3}\.)?linkedin\.com\//i.test(val), {
      message: "Please enter a valid LinkedIn profile URL (e.g., https://linkedin.com/in/yourprofile)",
    }),

  portfolio_url: z
    .string()
    .trim()
    .max(255, "Portfolio URL must not exceed 255 characters")
    .optional()
    .or(z.literal(""))
    .refine((val) => {
      if (!val || val.trim() === "") return true;
      return /^https?:\/\//i.test(val);
    }, {
      message: "Portfolio URL must start with http:// or https://",
    })
    .refine((val) => {
      if (!val || val.trim() === "") return true;
      try {
        const parsed = new URL(val);
        return ["http:", "https:"].includes(parsed.protocol);
      } catch {
        return false;
      }
    }, {
      message: "Please enter a valid URL for your portfolio",
    }),

  years_of_experience: z.coerce
    .number({
      error: (iss) => {
        if (iss.code === "invalid_type") {
          return "Years of experience must be a number";
        }
        return undefined;
      },
    })
    .min(1, "Years of experience must be at least 1 year")
    .max(50, "Years of experience must not exceed 50 years"),

  bio: z
    .string({ error: "Professional bio is required" })
    .min(50, "Professional bio must be at least 50 characters")
    .max(2000, "Professional bio must not exceed 2000 characters"),

  detailed_experience: z.string().optional(),

  skill_ids: z
    .array(z.number(), {
      error: (iss) => {
        if (iss.code === "invalid_type") {
          return "Skills must be an array of numbers";
        }
        return undefined;
      },
    })
    .min(1, "Select at least one skill")
    .max(10, "Select a maximum of 10 skills"),
});

export const profileSchema = z.object({
  profession: z
    .string({ error: "Profession is required" })
    .trim()
    .min(5, "Profession must be at least 5 characters")
    .max(100, "Profession must not exceed 100 characters"),

  linkedin_url: z
    .string({ error: "LinkedIn URL is required" })
    .trim()
    .min(1, "LinkedIn profile URL is required")
    .max(255, "LinkedIn URL must not exceed 255 characters")
    .refine((val) => /^https?:\/\//i.test(val), {
      message: "LinkedIn URL must start with http:// or https://",
    })
    .refine((val) => {
      try {
        const parsed = new URL(val);
        return ["http:", "https:"].includes(parsed.protocol);
      } catch {
        return false;
      }
    }, {
      message: "Please enter a valid URL",
    })
    .refine((val) => /^https?:\/\/(www\.)?([a-z]{2,3}\.)?linkedin\.com\//i.test(val), {
      message: "Please enter a valid LinkedIn profile URL (e.g., https://linkedin.com/in/yourprofile)",
    }),

  portfolio_url: z
    .string()
    .trim()
    .max(255, "Portfolio URL must not exceed 255 characters")
    .optional()
    .or(z.literal(""))
    .refine((val) => {
      if (!val || val.trim() === "") return true;
      return /^https?:\/\//i.test(val);
    }, {
      message: "Portfolio URL must start with http:// or https://",
    })
    .refine((val) => {
      if (!val || val.trim() === "") return true;
      try {
        const parsed = new URL(val);
        return ["http:", "https:"].includes(parsed.protocol);
      } catch {
        return false;
      }
    }, {
      message: "Please enter a valid URL for your portfolio",
    }),

  years_of_experience: z.coerce
    .number({ error: () => "Years of experience must be a number" })
    .min(1, "Years of experience must be at least 1 year")
    .max(50, "Years of experience must not exceed 50 years"),

  bio: z
    .string({ error: "Professional bio is required" })
    .min(50, "Professional bio must be at least 50 characters")
    .max(2000, "Professional bio must not exceed 2000 characters"),
});

export const reviewDetailsSchema = z.object({
  education: z.string().max(500, "Education maksimal 500 karakter").optional(),
  certifications: z
    .array(z.string().min(1, "Certification tidak boleh kosong").max(200))
    .min(1, "Tambahkan minimal satu sertifikasi atau kredensial profesional")
    .max(10, "Maksimal 10 sertifikasi"),
  languages: z
    .array(z.string().min(1, "Language tidak boleh kosong").max(50))
    .min(1, "Tambahkan minimal satu bahasa")
    .max(10, "Maksimal 10 bahasa"),
  professional_credential_document: z
    .unknown()
    .refine((file) => file instanceof File, {
      error: "Professional credential document wajib diupload",
    })
    .refine((file) => file instanceof File && file.type === "application/pdf", {
      error: "Professional credential document harus berupa PDF",
    })
    .refine((file) => file instanceof File && file.size <= 5 * 1024 * 1024, {
      error: "Ukuran PDF maksimal 5 MB",
    }),
});

export const skillsSchema = z.object({
  skill_ids: z
    .array(z.number())
    .min(1, "Pilih minimal 1 keahlian")
    .max(10, "Maksimal 10 keahlian"),
});

export const packagesSchema = z
  .object({
    packages: z
      .array(
        z.object({
          key: z.enum(["basic", "standard", "advanced"]),
          price: z.number().min(50000, "Harga minimal Rp 50.000").nullable(),
          features: z.array(z.string().max(100)).max(10).optional(),
          is_active: z.boolean(),
        }),
      )
      .length(3),
  })
  .refine(
    (data) =>
      data.packages.every(
        (p) => !p.is_active || (p.price !== null && p.price >= 50000),
      ),
    { error: "Package yang aktif harus memiliki harga minimal Rp 50.000" },
  );
