import { z } from "zod";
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
  current_position: z
    .string()
    .min(5, "Jabatan minimal 5 karakter (contoh: Senior Product Manager)"),

  linkedin_url: z
    .string()
    .url("Format URL tidak valid")
    .includes("linkedin.com", { message: "Harus berupa link profil LinkedIn" }),

  portfolio_url: z.string().url("Format URL tidak valid").or(z.literal("")), // Mengizinkan URL valid ATAU string kosong

  years_of_experience: z.coerce
    .number({ invalid_type_error: "Pengalaman harus berupa angka" })
    .min(1, "Minimal pengalaman 1 tahun")
    .max(50, "Maksimal pengalaman 50 tahun"),

  bio: z
    .string()
    .min(50, "Ceritakan diri Anda secara profesional (minimal 50 karakter)"),

  detailed_experience: z.string().optional(),

  skill_ids: z
    .array(z.number())
    .min(1, "Pilih minimal 1 keahlian")
    .max(10, "Maksimal 10 keahlian"),

  terms: z.literal(true, {
    errorMap: () => ({ message: "Anda harus menyetujui Syarat & Ketentuan" }),
  }),
});
