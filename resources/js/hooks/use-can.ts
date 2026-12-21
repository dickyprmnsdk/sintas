import { usePage } from '@inertiajs/react';
import type { PermissionName } from '@/lib/permissions';

export type UseCanReturn = {
    /** Whether the signed-in user holds the permission through any of their roles. */
    can: (permission: PermissionName) => boolean;
    /** Whether the signed-in user has the account role. */
    hasRole: (role: string) => boolean;
};

/**
 * Permission checks for showing or hiding UI. This only mirrors the server:
 * every route and action is still authorized with `can` on the backend.
 */
export function useCan(): UseCanReturn {
    const { auth } = usePage().props;

    return {
        can: (permission) => auth.permissions.includes(permission),
        hasRole: (role) => auth.roles.includes(role),
    };
}
