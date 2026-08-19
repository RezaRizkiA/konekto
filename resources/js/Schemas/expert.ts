import { hostname, z } from "zod";
import { registerSchema } from "../Schemas/common";

// Step 1 (account setup) reuses the shared registration schema so both the
// user and expert registration flows enforce identical validation rules.
export const step1Schema = registerSchema;

// Produce the visible plain-text content of an HTML string (as TipTap
// CharacterCount does): markup is not counted and HTML entities (`&nbsp;`,
// `&amp;`, smart quotes, …) count as their decoded single character instead of
// their raw `&…;` form. A plain regex tag-strip would count `&nbsp;` as 6
// characters, making validation fail while the editor still shows e.g. 2000/2000.
export const htmlToPlainText = (html: string): string => {
    if (!html) return "";
    const el = document.createElement("div");
    el.innerHTML = html;
    return (el.textContent ?? "").trim();
};

export const profileSchema = z.object({
    profession: z
        .string({ error: "Profession is required" })
        .trim()
        .min(1, "Profession is required")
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
        .refine(
            (val) => {
                try {
                    const parsed = new URL(val);
                    return ["http:", "https:"].includes(parsed.protocol);
                } catch {
                    return false;
                }
            },
            {
                message: "Please enter a valid URL",
            },
        )
        .refine(
            (val) =>
                /^https?:\/\/(www\.)?([a-z]{2,3}\.)?linkedin\.com\//i.test(val),
            {
                message:
                    "Please enter a valid LinkedIn profile URL (e.g., https://linkedin.com/in/yourprofile)",
            },
        ),

    portfolio_url: z
        .string()
        .trim()
        .max(255, "Portfolio URL must not exceed 255 characters")
        .optional()
        .or(z.literal(""))
        .refine(
            (val) => {
                if (!val || val.trim() === "") return true;
                return /^https?:\/\//i.test(val);
            },
            {
                message: "Portfolio URL must start with http:// or https://",
            },
        )
        .refine(
            (val) => {
                if (!val || val.trim() === "") return true;
                try {
                    const parsed = new URL(val);
                    return ["http:", "https:"].includes(parsed.protocol);
                } catch {
                    return false;
                }
            },
            {
                message: "Please enter a valid URL for your portfolio",
            },
        ),

    years_of_experience: z
        .preprocess(
            (val) =>
                val === null || val === undefined || val === ""
                    ? ""
                    : String(val).trim(),
            z.string({ error: "Years of experience is required" }),
        )
        .refine((val) => val !== "", {
            message: "Years of experience is required",
        })
        .refine((val) => /^\d+$/.test(val), {
            message: "Years of experience must be a number",
        })
        .transform((val) => Number(val))
        .pipe(
            z
                .number()
                .min(1, "Years of experience must be at least 1 year")
                .max(50, "Years of experience must not exceed 50 years"),
        ),

    bio: z
        .string({ error: "Professional bio is required" })
        .refine(
            (val) => htmlToPlainText(val).length > 0,
            { message: "Professional bio is required" },
        )
        .refine(
            (val) => htmlToPlainText(val).length >= 50,
            { message: "Professional bio must be at least 50 characters" },
        )
        .refine(
            (val) => htmlToPlainText(val).length <= 2000,
            { message: "Professional bio must not exceed 2000 characters" },
        ),
});

export const skillsSchema = z.object({
    skill_ids: z
        .array(z.number())
        .min(1, "Select at least 1 skill")
        .max(10, "Maximum 10 skills allowed"),
});

export const availabilitySchema = z
    .object({
        availability: z.array(
            z.object({
                day_of_week: z.number().int().min(0).max(6),
                is_available: z.boolean(),
                start_time: z.string(),
                end_time: z.string(),
            }),
        ),
    })
    .refine(
        (data) => data.availability.some((slot) => slot.is_available),
        {
            message: "At least one day must be available",
            path: ["availability"],
        },
    )
    .refine(
        (data) => {
            const active = data.availability
                .filter((slot) => slot.is_available)
                .flatMap((slot) => [slot.start_time, slot.end_time]);
            return active.every((time) => time !== null && time !== "");
        },
        {
            message: "Set the start and end time for every available day",
            path: ["availability"],
        },
    )
    .refine(
        (data) =>
            data.availability.every(
                (slot) =>
                    !slot.is_available ||
                    (slot.start_time !== "" &&
                        slot.end_time !== "" &&
                        slot.end_time > slot.start_time),
            ),
        {
            message: "End time must be after the start time for every available day",
            path: ["availability"],
        },
    );


export const packageItemSchema = z.object({
    subcategory_id: z.coerce
        .number({ error: "Package subcategory is required" })
        .min(1, "Package subcategory is required"),
    name: z
        .string({ error: "Package name is required" })
        .trim()
        .min(1, "Package name is required")
        .max(150, "Package name must not exceed 150 characters"),
    description: z
        .string({ error: "Package description is required" })
        .refine(
            (val) => htmlToPlainText(val).length >= 10,
            { message: "Package description must be at least 10 characters" },
        )
        .refine(
            (val) => htmlToPlainText(val).length <= 1000,
            { message: "Package description must not exceed 1000 characters" },
        ),
    duration_minutes: z.coerce
        .number({ error: "Package duration is required" })
        .min(15, "Minimum duration is 15 minutes")
        .max(480, "Maximum duration is 480 minutes"),
    price: z.coerce
        .number({ error: "Package price is required" })
        .min(10000, "Minimum price is Rp 10,000")
        .max(100000000, "Maximum price is Rp 100,000,000"),
    pre_consultation_questions: z.array(z.string()).optional(),
    is_active: z.boolean().default(true),
    sort_order: z.coerce.number().int().default(0),
});

export const packagesSchema = z
    .object({
        packages: z
            .array(packageItemSchema)
            .min(1, "At least 1 consultation package is required"),
    });


export const educationItemSchema = z.object({
    institution: z.string().trim().min(1, "Institution name is required").max(200),
    degree: z.string().trim().min(1, "Degree / Field of study is required").max(200),
    start_year: z.string().trim().min(1, "Start year is required").max(20),
    end_year: z.string().trim().min(1, "End year is required").max(20),
});

export const certificationItemSchema = z.object({
    title: z.string().trim().min(1, "Certification title is required").max(200),
    issuer: z.string().trim().max(200).optional().or(z.literal("")),
    year: z.string().trim().max(20).optional().or(z.literal("")),
});

export const workExperienceItemSchema = z.object({
    job_title: z.string().trim().min(1, "Job title is required").max(200),
    company_name: z.string().trim().min(1, "Company name is required").max(200),
    start_year: z.string().trim().min(1, "Start year is required").max(20),
    end_year: z.string().trim().min(1, "End year is required").max(20),
    summary: z.string().trim().max(1000).optional().or(z.literal("")),
});

export const reviewDetailsSchema = z.object({
    education: z
        .array(educationItemSchema)
        .max(10, "Maximum 10 education entries")
        .optional(),
    certifications: z
        .array(z.string().trim().max(200))
        .max(10, "Maximum 10 certifications")
        .optional(),
    work_experiences: z
        .array(workExperienceItemSchema)
        .max(10, "Maximum 10 work experience entries")
        .optional(),
    languages: z
        .array(z.string().trim().max(50))
        .max(10, "Maximum 10 languages")
        .optional(),
    professional_credential_document: z
        .unknown()
        .refine((file) => file instanceof File, {
            message: "Professional credential document is required",
        })
        .refine(
            (file) => file instanceof File && file.type === "application/pdf",
            {
                message: "Professional credential document must be a PDF",
            },
        )
        .refine(
            (file) => file instanceof File && file.size <= 5 * 1024 * 1024,
            {
                message: "PDF size must not exceed 5 MB",
            },
        ),
});