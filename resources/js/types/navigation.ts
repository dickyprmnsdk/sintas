import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

/** A sidebar entry from Manajemen Menu (App\Models\Menu::navigationFor). */
export type NavigationLink = {
    title: string;
    href: string | null;
    icon: string | null;
    tag: string;
};

export type NavigationItem = NavigationLink & {
    children: NavigationLink[];
};
