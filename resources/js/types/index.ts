import type { LucideIcon } from 'lucide-vue-next';

export type Role = 'admin' | 'producer' | 'staff' | 'participant';

export interface User {
    id: number;
    name: string;
    first_name: string;
    email: string;
    role: Role;
    adult_access: boolean;
    email_verified_at: string | null;
    avatar?: string;
    created_at?: string;
    updated_at?: string;
}

export interface Auth {
    user: User | null;
    adultUnlocked: boolean;
}

export interface Catalog {
    roles: Record<Role, string>;
    adultKinds: Record<string, { label: string; color: string; people: number }>;
    generalColors: Record<string, string>;
    ageRatings: Record<number, string>;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: { success: string | null; error: string | null };
    catalog: Catalog;
    errors: Record<string, string>;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}

export interface City {
    id: number;
    name: string;
    state: string;
    timezone?: string;
}

export interface Directions {
    maps: string;
    waze: string;
    uber: string;
    lat: number | null;
    lng: number | null;
    address: string;
}

export interface Place extends City {
    url: string;
    count?: number;
}

export interface EventCard {
    id: number;
    title: string;
    url: string;
    cover: string;
    starts_at: string;
    min_age: number;
    place: string;
    city: string | null;
    colors: string[];
    min_price: number | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export type BreadcrumbItemType = BreadcrumbItem;
