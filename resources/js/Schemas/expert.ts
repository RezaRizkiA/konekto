import { hostname, z } from "zod";
import {
  emailValidation,
  nameValidation,
  passwordValidation,
} from "../Schemas/common";

export const step1Schema = z.object({
  name: nameValidation,
  email: emailValidation,
  password: passwordValidation,
  website: z.string().optional(),
});

export const step2Schema = z.object({
    profession: z
        .string({
            error: "Jabatan wajib diisi dan harus berupa teks",
        })
        .min(5, "Jabatan minimal 5 karakter"),

    linkedin_url: z
        .url({
            error: "URL LinkedIn wajib diisi dan format tidak valid",
        })
        .refine((val) => val.includes("linkedin.com"), {
            error: "URL LinkedIn harus mengandung 'linkedin.com'",
        }),

    portfolio_url: z
        .union([
            z.url({
                error: "Format URL tidak valid",
            }),
            z.literal(""),
        ])
        .optional(),

    years_of_experience: z.coerce
        .number({
            error: (iss) => {
                if (iss.code === "invalid_type") {
                    return "Tahun pengalaman harus berupa angka";
                }
                return undefined;
            },
        })
        .min(1, "Tahun pengalaman minimal 1 tahun")
        .max(50, "Tahun pengalaman maksimal 50 tahun"),

    bio: z
        .string({
            error: "Bio wajib diisi dan harus berupa teks",
        })
        .min(
            50,
            "Ceritakan diri Anda secara profesional (minimal 50 karakter)",
        ),

    detailed_experience: z.string().optional(),

    skill_ids: z
        .array(z.number(), {
            error: (iss) => {
                if (iss.code === "invalid_type") {
                    return "Keahlian harus berupa array";
                }
                return undefined;
            },
        })
        .min(1, "Pilih minimal 1 keahlian")
        .max(10, "Maksimal 10 keahlian"),

    terms: z.boolean({
        error: () => "Anda harus menyetujui Syarat & Ketentuan",
    }),

    cv_file: z
        .instanceof(File, {
            error: () => "File CV harus diupload",
        })
        .nullable(),
});

export const profileSchema = z.object({
  profession: z
    .string({ error: "Jabatan wajib diisi" })
    .min(5, "Jabatan minimal 5 karakter")
    .max(100),
  linkedin_url: z
    .url({ error: "URL LinkedIn wajib diisi dan format tidak valid" })
    .refine((val) => val.toLowerCase().includes("linkedin.com"), {
      error: "URL harus mengandung linkedin.com",
    }),
  portfolio_url: z
    .union([z.url({ error: "Format URL tidak valid" }), z.literal("")])
    .optional(),
  years_of_experience: z.coerce
    .number({ error: () => "Tahun pengalaman harus berupa angka" })
    .min(1, "Minimal 1 tahun")
    .max(50, "Maksimal 50 tahun"),
  bio: z
    .string({ error: "Bio wajib diisi" })
    .min(50, "Bio minimal 50 karakter")
    .max(2000),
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
