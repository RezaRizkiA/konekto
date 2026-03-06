import { z } from "zod";

export const emailValidation = z.email({
  error: "Format email tidak valid (contoh: nama@email.com)",
});

// Validasi Password (Min 8, Huruf Besar, Angka, Karakter Spesial)
export const passwordValidation = z
  .string({ error: "Password wajib diisi" })
  .min(8, { error: "Password minimal 8 karakter" })
  .regex(/[A-Z]/, {
    error: "Password harus mengandung minimal 1 huruf kapital",
  })
  .regex(/[0-9]/, { error: "Password harus mengandung minimal 1 angka" })
  .regex(/[^a-zA-Z0-9]/, {
    error:
      "Password harus mengandung minimal 1 karakter spesial (contoh: !@#$%)",
  });

// Validasi Nama Lengkap
export const nameValidation = z
  .string({ error: "Nama wajib diisi" })
  .min(3, { error: "Nama lengkap minimal 3 karakter" })
  .max(100, { error: "Nama lengkap maksimal 100 karakter" });
