import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, KeyRound, ShieldCheck, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import { AddButton } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type RoleOption = {
    value: string;
    label: string;
    description: string | null;
    is_system: boolean;
};
type StudyProgramOption = { id: number; name: string; level: string };
type ScopedRole = 'kaprodi' | 'sekprodi';

type Props = {
    user: {
        id: number;
        name: string;
        email: string;
        username: string | null;
        roles: string[];
        kaprodi_program_ids: number[];
        sekprodi_program_ids: number[];
    } | null;
    roles: RoleOption[];
    studyPrograms: StudyProgramOption[];
    passwordRules: string;
};

const scopedRoles: ScopedRole[] = ['kaprodi', 'sekprodi'];

export default function UserForm({
    user,
    roles,
    studyPrograms,
    passwordRules,
}: Props) {
    const { t, translateKey } = useTranslation();
    const [selectedRoles, setSelectedRoles] = useState<string[]>(
        user?.roles ?? [],
    );
    const title = user
        ? t('admin.users.editTitle')
        : t('admin.users.createTitle');
    const roleName = (role: string): string =>
        translateKey(`roles.names.${role}`);

    setLayoutProps({
        breadcrumbs: [
            { title: 'admin.users.title', href: UserController.index() },
            {
                title: user
                    ? 'admin.users.breadcrumbEdit'
                    : 'admin.users.breadcrumbCreate',
                href: user
                    ? UserController.edit(user.id)
                    : UserController.create(),
            },
        ],
    });

    function toggleRole(role: string, checked: boolean): void {
        setSelectedRoles((current) =>
            checked
                ? [...current, role]
                : current.filter((value) => value !== role),
        );
    }

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={title}
                        description={
                            user
                                ? t('admin.users.editDescription')
                                : t('admin.users.createDescription')
                        }
                    />
                    <AddButton asChild>
                        <Link href={UserController.index()}>
                            <ArrowLeft />
                            {t('common.back')}
                        </Link>
                    </AddButton>
                </div>

                <Form
                    {...(user
                        ? UserController.update.form(user.id)
                        : UserController.store.form())}
                    resetOnSuccess={['password']}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                icon={UserRound}
                                title={t('admin.users.accountSection')}
                                description={t(
                                    'admin.users.accountSectionDescription',
                                )}
                            >
                                <div className="grid gap-5">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('admin.users.fullName')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            defaultValue={user?.name}
                                            placeholder={t(
                                                'admin.users.fullNamePlaceholder',
                                            )}
                                            className="h-10"
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="email">
                                                {t('admin.users.email')}
                                            </Label>
                                            <Input
                                                id="email"
                                                name="email"
                                                type="email"
                                                required
                                                defaultValue={user?.email}
                                                placeholder={t(
                                                    'admin.users.emailPlaceholder',
                                                )}
                                                className="h-10"
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="username">
                                                {t('admin.users.username')}{' '}
                                                <span className="font-normal text-muted-foreground">
                                                    ({t('common.optional')})
                                                </span>
                                            </Label>
                                            <Input
                                                id="username"
                                                name="username"
                                                defaultValue={
                                                    user?.username ?? ''
                                                }
                                                placeholder={t(
                                                    'admin.users.usernamePlaceholder',
                                                )}
                                                className="h-10"
                                            />
                                            <InputError
                                                message={errors.username}
                                            />
                                        </div>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                icon={KeyRound}
                                title={
                                    user
                                        ? t('admin.users.resetPasswordSection')
                                        : t(
                                              'admin.users.initialPasswordSection',
                                          )
                                }
                                description={
                                    user
                                        ? t(
                                              'admin.users.resetPasswordSectionDescription',
                                          )
                                        : t(
                                              'admin.users.initialPasswordSectionDescription',
                                          )
                                }
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        {user
                                            ? t('admin.users.newPassword')
                                            : t('admin.users.initialPassword')}
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required={!user}
                                        autoComplete="new-password"
                                        passwordrules={passwordRules}
                                        placeholder={
                                            user
                                                ? t(
                                                      'admin.users.newPasswordPlaceholder',
                                                  )
                                                : t(
                                                      'admin.users.initialPasswordPlaceholder',
                                                  )
                                        }
                                        className="h-10"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                            </FormSection>

                            <FormSection
                                icon={ShieldCheck}
                                title={t('admin.users.rolesSection')}
                                description={t(
                                    'admin.users.rolesSectionDescription',
                                )}
                            >
                                <div className="flex flex-col gap-5">
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {roles.map((role) => {
                                            const isChecked =
                                                selectedRoles.includes(
                                                    role.value,
                                                );

                                            return (
                                                <Label
                                                    key={role.value}
                                                    htmlFor={`role-${role.value}`}
                                                    className={cn(
                                                        'flex cursor-pointer items-start gap-3 rounded-lg border p-4 font-normal transition-colors hover:bg-muted/50',
                                                        isChecked &&
                                                            'border-primary bg-muted/50',
                                                    )}
                                                >
                                                    <Checkbox
                                                        id={`role-${role.value}`}
                                                        name="roles[]"
                                                        value={role.value}
                                                        checked={isChecked}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            toggleRole(
                                                                role.value,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                        className="mt-0.5"
                                                    />
                                                    <span className="grid gap-1">
                                                        <span className="font-medium">
                                                            {role.label}
                                                        </span>
                                                        <span className="text-xs text-muted-foreground">
                                                            {role.is_system
                                                                ? translateKey(
                                                                      `roles.descriptions.${role.value}`,
                                                                  )
                                                                : role.description}
                                                        </span>
                                                    </span>
                                                </Label>
                                            );
                                        })}
                                    </div>
                                    <InputError
                                        message={
                                            errors.roles ?? errors['roles.0']
                                        }
                                    />

                                    {scopedRoles
                                        .filter((role) =>
                                            selectedRoles.includes(role),
                                        )
                                        .map((role) => (
                                            <ProgramScopeField
                                                key={role}
                                                role={role}
                                                label={roleName(role)}
                                                studyPrograms={studyPrograms}
                                                selectedIds={
                                                    user?.[
                                                        `${role}_program_ids`
                                                    ] ?? []
                                                }
                                                error={
                                                    errors[
                                                        `${role}_program_ids`
                                                    ]
                                                }
                                            />
                                        ))}
                                </div>
                            </FormSection>

                            <div className="flex flex-col-reverse gap-2 rounded-xl border bg-card p-4 shadow-xs sm:flex-row sm:items-center sm:justify-end">
                                <Button
                                    variant="outline"
                                    className="h-10 px-5"
                                    asChild
                                >
                                    <Link href={UserController.index()}>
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

/**
 * A titled card grouping related form fields.
 */
function FormSection({
    icon: Icon,
    title,
    description,
    children,
}: {
    icon: LucideIcon;
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
            <header className="flex items-start gap-3 border-b bg-muted/40 px-6 py-4">
                <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background">
                    <Icon className="size-4 text-muted-foreground" />
                </div>
                <div className="grid gap-0.5">
                    <h2 className="font-semibold">{title}</h2>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
            </header>
            <div className="px-6 py-5">{children}</div>
        </section>
    );
}

function ProgramScopeField({
    role,
    label,
    studyPrograms,
    selectedIds,
    error,
}: {
    role: ScopedRole;
    label: string;
    studyPrograms: StudyProgramOption[];
    selectedIds: number[];
    error?: string;
}) {
    const { t } = useTranslation();

    return (
        <fieldset className="grid gap-3 rounded-lg border border-dashed p-4">
            <legend className="px-1 text-sm font-medium">
                {t('admin.users.scopeLegend', { role: label })}
            </legend>
            {studyPrograms.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('admin.users.noStudyPrograms')}
                </p>
            ) : (
                <div className="grid gap-3 sm:grid-cols-2">
                    {studyPrograms.map((studyProgram) => (
                        <div
                            key={studyProgram.id}
                            className="flex items-center gap-3"
                        >
                            <Checkbox
                                id={`${role}-program-${studyProgram.id}`}
                                name={`${role}_program_ids[]`}
                                value={String(studyProgram.id)}
                                defaultChecked={selectedIds.includes(
                                    studyProgram.id,
                                )}
                            />
                            <Label
                                htmlFor={`${role}-program-${studyProgram.id}`}
                                className="font-normal"
                            >
                                {studyProgram.level} {studyProgram.name}
                            </Label>
                        </div>
                    ))}
                </div>
            )}
            <InputError message={error} />
        </fieldset>
    );
}
