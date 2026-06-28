export interface ProfileUserProps {
    id: number;
    name: string;
    username: string;
    email: string;
    phone: string | null;
    gender: string | null;
    address: string | null;
    timezone: string;
    avatar_url: string | null;
    avatar?: string | null;
    email_verified_at?: string | null;
    roles: string[];
}

export interface ProfileExpertProps {
    slug: string | null;
    profession: string | null;
    linkedin_url: string | null;
    portfolio_url: string | null;
    years_of_experience: number | null;
    bio: string | null;
    education: string | null;
    certifications: string[];
    languages: string[];

    availability_status: string | null;
}
