export interface DashboardStats {
    totalB2cClients: number;
    totalUsers: number;
    totalExperts: number;
    pendingExperts: number;
    monthlyAppointments: number;
    monthlyRevenue: number;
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
