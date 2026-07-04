export interface DashboardStats {
    totalB2cClients: number | null;
    totalUsers: number | null;
    totalExperts: number | null;
    pendingExperts: number | null;
    monthlyAppointments: number | null;
    monthlyRevenue: number | null;
}

export interface StatCardProps {
    title: string;
    value: string | number;
    icon?: string;
    color?: "blue" | "green" | "yellow" | "red" | "indigo" | "purple";
    trend?: {
        value: number;
        isPositive: boolean;
    };
}

export interface SidebarItem {
    name: string;
    href: string;
    icon: string;
    current: boolean;
    badge?: number;
}
