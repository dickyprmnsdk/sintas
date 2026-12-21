import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Info, Lock } from 'lucide-react';
import { useState } from 'react';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import { AddButton } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useRoleText } from '@/hooks/use-role-text';
import type { RoleSummary } from '@/hooks/use-role-text';
import { useTranslation } from '@/hooks/use-translation';
import { menuIcon } from '@/lib/menu-icons';
import { actionLabel } from '@/lib/permissions';

type EditedRole = RoleSummary & {
    id: number;
    users_count: number;
    permissions: string[];
};

type FeatureGroup = {
    id: number;
    title: string;
    icon: string | null;
    feature: string;
    permissions: { name: string; title: string | null }[];
};

export default function RoleForm({
    role,
    features,
}: {
    role: EditedRole | null;
    features: FeatureGroup[];
}) {
    const { t, translateKey } = useTranslation();
    const roleText = useRoleText();
    const [selected, setSelected] = useState<string[]>(role?.permissions ?? []);
    const isSystem = role?.is_system ?? false;
    const title = role
        ? t('access.roles.editPageTitle', { role: roleText.name(role) })
        : t('access.roles.createTitle');

    const allNames = features.flatMap((feature) =>
        feature.permissions.map((permission) => permission.name),
    );
    /** ✓ when every name is ticked, – when only some are. */
    const stateOf = (names: string[]): boolean | 'indeterminate' => {
        const ticked = names.filter((name) => selected.includes(name)).length;

        if (names.length > 0 && ticked === names.length) {
            return true;
        }

        return ticked > 0 ? 'indeterminate' : false;
    };

    setLayoutProps({
        breadcrumbs: [
            { title: 'access.roles.title', href: RoleController.index() },
            {
                title: role
                    ? 'access.roles.breadcrumbEdit'
                    : 'access.roles.breadcrumbCreate',
                href: role
                    ? RoleController.edit(role.id)
                    : RoleController.create(),
            },
        ],
    });

    function setMany(names: string[], checked: boolean): void {
        setSelected((current) =>
            checked
                ? Array.from(new Set([...current, ...names]))
                : current.filter((name) => !names.includes(name)),
        );
    }

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={title} />
                    <AddButton asChild>
                        <Link href={RoleController.index()}>
                            <ArrowLeft />
                            {t('common.back')}
                        </Link>
                    </AddButton>
                </div>

                <Form
                    {...(role
                        ? RoleController.update.form(role.id)
                        : RoleController.store.form())}
                    transform={(data) => ({ ...data, permissions: selected })}
                    className="flex flex-col gap-6 rounded-xl border bg-card p-4 shadow-xs sm:p-6"
                >
                    {({ processing, errors }) => (
                        <>
                            {isSystem && role ? (
                                <Alert>
                                    <Lock />
                                    <AlertDescription>
                                        <span>
                                            <strong>
                                                {roleText.name(role)}
                                            </strong>{' '}
                                            · {t('access.roles.systemLocked')}
                                        </span>
                                    </AlertDescription>
                                </Alert>
                            ) : (
                                <div className="grid gap-5 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="label">
                                            {t('access.roles.label')}
                                        </Label>
                                        <Input
                                            id="label"
                                            name="label"
                                            required
                                            maxLength={100}
                                            defaultValue={role?.label ?? ''}
                                            placeholder={t(
                                                'access.roles.labelPlaceholder',
                                            )}
                                            className="h-10"
                                        />
                                        <InputError message={errors.label} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            {t('access.roles.descriptionLabel')}
                                        </Label>
                                        <Textarea
                                            id="description"
                                            name="description"
                                            rows={1}
                                            maxLength={255}
                                            defaultValue={
                                                role?.description ?? ''
                                            }
                                            placeholder={t(
                                                'access.roles.descriptionPlaceholder',
                                            )}
                                            className="min-h-10"
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>
                                </div>
                            )}

                            {role?.name === 'admin' && (
                                <Alert>
                                    <Info />
                                    <AlertDescription>
                                        {t('access.roles.adminNote')}
                                    </AlertDescription>
                                </Alert>
                            )}

                            <div className="grid gap-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="text-base font-bold">
                                        {t('access.roles.featurePermissions')}
                                    </h2>
                                    <Label className="flex cursor-pointer items-center gap-2 font-medium">
                                        <Checkbox
                                            checked={stateOf(allNames)}
                                            onCheckedChange={(checked) =>
                                                setSelected(
                                                    checked === true
                                                        ? allNames
                                                        : [],
                                                )
                                            }
                                        />
                                        {t('access.roles.selectAll')}
                                    </Label>
                                </div>
                                <InputError
                                    message={
                                        errors.permissions ??
                                        errors['permissions.0']
                                    }
                                />

                                <div className="grid gap-3 lg:grid-cols-2">
                                    {features.map((feature) => {
                                        const Icon = menuIcon(feature.icon);
                                        const names = feature.permissions.map(
                                            (permission) => permission.name,
                                        );

                                        return (
                                            <div
                                                key={feature.id}
                                                className="grid gap-3 rounded-lg border p-3"
                                            >
                                                <Label className="flex cursor-pointer items-center gap-2 font-bold">
                                                    <Checkbox
                                                        checked={stateOf(names)}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            setMany(
                                                                names,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                    <Icon className="size-4 text-muted-foreground" />
                                                    {feature.title}
                                                </Label>
                                                <ul className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                    {feature.permissions.map(
                                                        (permission) => (
                                                            <li
                                                                key={
                                                                    permission.name
                                                                }
                                                            >
                                                                <Label
                                                                    className="flex cursor-pointer items-center gap-2 font-normal"
                                                                    title={
                                                                        permission.name
                                                                    }
                                                                >
                                                                    <Checkbox
                                                                        checked={selected.includes(
                                                                            permission.name,
                                                                        )}
                                                                        onCheckedChange={(
                                                                            checked,
                                                                        ) =>
                                                                            setMany(
                                                                                [
                                                                                    permission.name,
                                                                                ],
                                                                                checked ===
                                                                                    true,
                                                                            )
                                                                        }
                                                                    />
                                                                    {actionLabel(
                                                                        permission.title,
                                                                        translateKey,
                                                                    )}
                                                                </Label>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>

                            <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                                <Button
                                    variant="outline"
                                    className="h-10 px-5"
                                    asChild
                                >
                                    <Link href={RoleController.index()}>
                                        {t('common.cancel')}
                                    </Link>
                                </Button>
                                <Button
                                    className="h-10 px-6"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    {t('common.save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
