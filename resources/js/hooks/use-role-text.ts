import { useTranslation } from '@/hooks/use-translation';

/** A role as the server describes it (App\Models\Role::toSummary). */
export type RoleSummary = {
    name: string;
    label: string | null;
    description: string | null;
    is_system: boolean;
};

/**
 * Display texts for a role: built-in roles are translated, roles an
 * administrator added show the name and description they were given.
 */
export function useRoleText() {
    const { translateKey } = useTranslation();

    return {
        name: (role: RoleSummary): string =>
            role.is_system
                ? translateKey(`roles.names.${role.name}`)
                : (role.label ?? role.name),
        short: (role: RoleSummary): string =>
            role.is_system
                ? translateKey(`roles.short.${role.name}`)
                : (role.label ?? role.name),
        description: (role: RoleSummary): string =>
            role.is_system
                ? translateKey(`roles.descriptions.${role.name}`)
                : (role.description ?? ''),
    };
}
