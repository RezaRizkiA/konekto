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
