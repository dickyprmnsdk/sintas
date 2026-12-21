/**
 * Permission names follow `{action}-{feature}` (App\Enums\Feature):
 * `r-` read, `c-` create, `u-` update, `d-` delete, plus a few thesis
 * actions such as `decide-title-approvals`.
 */
export type PermissionName = string;

export type PermissionAction = 'r' | 'c' | 'u' | 'd' | (string & {});

/** Builds a permission name, e.g. `permission('c', 'users')` → `c-users`. */
export function permission(
    action: PermissionAction,
    feature: string,
): PermissionName {
    return `${action}-${feature}`;
}

/**
 * The checkbox label of a permission title ("Read" → "Lihat"); titles of
 * permissions added by administrators are shown as entered.
 */
export function actionLabel(
    title: string | null,
    translateKey: (key: string) => string,
): string {
    if (!title) {
        return '–';
    }

    const key = `access.actions.${title.toLowerCase()}`;
    const translated = translateKey(key);

    return translated === key ? title : translated;
}
