import { z } from "zod";

export const emailValidation = z
  .string({ message: "The email field is required." })
  .email({ message: "The email must be a valid email address." });

// Password Validation (Min 8, Mixed Case, Numbers, Symbols)
export const passwordValidation = z
  .string({ message: "The password field is required." })
  .min(8, { message: "The password must be at least 8 characters." })
  .regex(/[A-Z]/, {
    message: "The password must contain at least one uppercase letter.",
  })
  .regex(/[a-z]/, {
    message: "The password must contain at least one lowercase letter.",
  })
  .regex(/[0-9]/, { 
    message: "The password must contain at least one number." 
  })
  .regex(/[^a-zA-Z0-9]/, {
    message: "The password must contain at least one symbol.",
  });

// Full Name Validation
export const nameValidation = z
  .string({ message: "The name field is required." })
  .min(3, { message: "The name must be at least 3 characters." })
  .max(255, { message: "The name must not be greater than 255 characters." });

// Shared Registration Schema
export const registerSchema = z.object({
  name: nameValidation,
  email: emailValidation,
  password: passwordValidation,
  website: z.string().optional(), // Honeypot field
});
