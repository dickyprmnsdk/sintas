import { Form, Head, Link } from '@inertiajs/react';
import {
    CalendarClock,
    Hourglass,
    Lock,
    PartyPopper,
    RefreshCcw,
    UserRound,
} from 'lucide-react';
import TitleSubmissionController from '@/actions/App/Http/Controllers/Mahasiswa/TitleSubmissionController';
import { AddButton } from '@/components/data-table';
import { EligibilityStatusCard } from '@/components/eligibility-summary';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TitleOptionList } from '@/components/title-option-list';
import type { TitleOption } from '@/components/title-option-list';
import { TitleStatusBadge } from '@/components/title-status-badge';
import type { TitleSubmissionStatus } from '@/components/title-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { useWorkTitle } from '@/hooks/use-work-title';
import { formatDate } from '@/lib/format';
import mahasiswa from '@/routes/mahasiswa';
import type { Eligibility } from '@/types';

type Submission = {
    id: number;
    options: TitleOption[];
    selected_option_id: number | null;
    status: TitleSubmissionStatus;
    submitted_at: string;
    decided_at: string | null;
    decision_notes: string | null;
};

type Props = {
    canSubmit: boolean;
    isEligible: boolean;
    eligibility: Eligibility;
    optionCount: number;
    thesis: {
        title: string | null;
        title_approved_at: string | null;
        period: {
            status: 'on_track' | 'extension' | 'overdue' | null;
            deadline: string | null;
            extension_deadline: string | null;
        };
        supervisors: { position: number; name: string }[];
    } | null;
    closedThesis: {
        title: string | null;
        closed_at: string | null;
        reason: string | null;
    } | null;
    submissions: Submission[];
};

export default function TitleSubmission({
    canSubmit,
    isEligible,
    eligibility,
    optionCount,
    thesis,
    closedThesis,
    submissions,
}: Props) {
    const { t, locale } = useTranslation();
    const latest = submissions[0] ?? null;
    const isApproved = thesis?.title_approved_at != null;
    const isPending = latest?.status === 'submitted';

    return (
        <>
            <Head title={t('eligibility.titleSubmission.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading title={t('eligibility.titleSubmission.title')} />

                {closedThesis && (
                    <section className="flex items-start gap-4 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 dark:border-amber-900 dark:bg-amber-950/40">
                        <RefreshCcw className="mt-0.5 size-5 shrink-0 text-amber-600" />
                        <div className="grid gap-1 text-sm">
                            <p className="font-semibold">
                                {t('thesis.submission.closedTitle')}
                            </p>
                            <p>
                                {t('thesis.submission.closedDescription', {
                                    title: closedThesis.title ?? '–',
                                    date: closedThesis.closed_at
                                        ? formatDate(
                                              closedThesis.closed_at,
                                              locale,
                                          )
                                        : '–',
                                })}
                            </p>
                            {closedThesis.reason && (
                                <p className="text-muted-foreground">
                                    {t('thesis.submission.closedReason', {
                                        reason: closedThesis.reason,
                                    })}
                                </p>
                            )}
                        </div>
                    </section>
                )}

                {isApproved && thesis ? (
                    <section className="overflow-hidden rounded-xl border border-emerald-200 bg-card shadow-xs dark:border-emerald-900">
                        <div className="flex items-start gap-4 bg-emerald-50 px-5 py-4 dark:bg-emerald-950/40">
                            <PartyPopper className="mt-0.5 size-6 shrink-0 text-emerald-600" />
                            <div className="grid gap-1">
                                <p className="font-semibold">
                                    {t('thesis.submission.approvedTitle')}
                                </p>
                                <p className="text-lg">{thesis.title}</p>
                                {thesis.title_approved_at && (
                                    <p className="text-xs text-muted-foreground">
                                        {t('thesis.submission.approvedOn', {
                                            date: formatDate(
                                                thesis.title_approved_at,
                                                locale,
                                            ),
                                        })}
                                    </p>
                                )}
                                {thesis.period.status && (
                                    <p className="mt-1 flex items-center gap-1.5 text-sm font-medium">
                                        <CalendarClock className="size-4 text-muted-foreground" />
                                        {t(
                                            `thesis.submission.period.${thesis.period.status}`,
                                            {
                                                deadline: formatDate(
                                                    thesis.period.deadline ??
                                                        '',
                                                    locale,
                                                ),
                                                extension: formatDate(
                                                    thesis.period
                                                        .extension_deadline ??
                                                        '',
                                                    locale,
                                                ),
                                            },
                                        )}
                                    </p>
                                )}
                            </div>
                        </div>
                        <div className="grid gap-3 px-5 py-4">
                            <p className="text-sm font-semibold">
                                {t('thesis.submission.supervisorsTitle')}
                            </p>
                            {thesis.supervisors.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('thesis.submission.noSupervisors')}
                                </p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {thesis.supervisors.map((supervisor) => (
                                        <div
                                            key={supervisor.position}
                                            className="flex items-center gap-3 rounded-lg border p-3"
                                        >
                                            <UserRound className="size-5 text-muted-foreground" />
                                            <div className="grid">
                                                <span className="text-xs text-muted-foreground">
                                                    {t(
                                                        'thesis.supervisorPosition',
                                                        {
                                                            position:
                                                                supervisor.position,
                                                        },
                                                    )}
                                                </span>
                                                <span className="font-medium">
                                                    {supervisor.name}
                                                </span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </section>
                ) : isPending ? (
                    <div className="flex items-start gap-4 rounded-xl border border-sky-200 bg-sky-50 p-5 dark:border-sky-900 dark:bg-sky-950/40">
                        <Hourglass className="mt-0.5 size-6 shrink-0 text-sky-600" />
                        <div className="grid gap-1">
                            <p className="font-semibold">
                                {t('thesis.submission.pendingTitle')}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {t('thesis.submission.pendingDescription')}
                            </p>
                        </div>
                    </div>
                ) : !isEligible ? (
                    <>
                        <div className="flex flex-col items-center gap-3 rounded-xl border bg-card px-6 py-10 text-center shadow-xs">
                            <div className="flex size-14 items-center justify-center rounded-full bg-muted">
                                <Lock className="size-7 text-muted-foreground" />
                            </div>
                            <p className="text-lg font-semibold">
                                {t('eligibility.titleSubmission.lockedTitle')}
                            </p>
                            <p className="max-w-md text-sm text-muted-foreground">
                                {t(
                                    'eligibility.titleSubmission.lockedDescription',
                                )}
                            </p>
                            <AddButton asChild>
                                <Link href={mahasiswa.eligibility.show()}>
                                    {t(
                                        'eligibility.titleSubmission.viewEligibility',
                                    )}
                                </Link>
                            </AddButton>
                        </div>
                        <EligibilityStatusCard eligibility={eligibility} />
                    </>
                ) : (
                    canSubmit && (
                        <TitleForm
                            optionCount={optionCount}
                            previous={latest}
                        />
                    )
                )}

                {submissions.length > 0 && (
                    <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        <header className="border-b bg-muted/40 px-5 py-3">
                            <h2 className="font-semibold">
                                {t('thesis.submission.historyTitle')}
                            </h2>
                        </header>
                        <ul className="divide-y">
                            {submissions.map((submission) => (
                                <li
                                    key={submission.id}
                                    className="grid gap-2 px-5 py-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'thesis.submission.submittedOn',
                                                {
                                                    date: formatDate(
                                                        submission.submitted_at,
                                                        locale,
                                                    ),
                                                },
                                            )}
                                        </p>
                                        <TitleStatusBadge
                                            status={submission.status}
                                        />
                                    </div>
                                    <TitleOptionList
                                        options={submission.options}
                                        selectedOptionId={
                                            submission.selected_option_id
                                        }
                                    />
                                    {submission.decision_notes && (
                                        <div className="rounded-lg bg-muted/60 p-3 text-sm">
                                            <p className="mb-1 text-xs font-semibold text-muted-foreground">
                                                {t(
                                                    'thesis.submission.decisionNotes',
                                                )}
                                            </p>
                                            <p className="whitespace-pre-line">
                                                {submission.decision_notes}
                                            </p>
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

function TitleForm({
    optionCount,
    previous,
}: {
    optionCount: number;
    previous: Submission | null;
}) {
    const { t } = useTranslation();
    const work = useWorkTitle();
    const positions = Array.from({ length: optionCount }, (_, index) => index);

    return (
        <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
            <header className="border-b bg-muted/40 px-5 py-4">
                <h2 className="font-semibold">
                    {previous
                        ? t('thesis.submission.resubmitTitle')
                        : t('thesis.submission.formTitle', {
                              work: work.lower,
                          })}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {t('thesis.submission.formDescription', {
                        count: optionCount,
                    })}
                </p>
            </header>
            <Form
                {...TitleSubmissionController.store.form()}
                options={{ preserveScroll: true }}
                className="grid gap-5 px-5 py-5"
            >
                {({ processing, errors }) => (
                    <>
                        <InputError message={errors.titles} />
                        <div className="grid gap-4">
                            {positions.map((index) => {
                                const before = previous?.options[index];
                                const isRequired = index === 0;
                                const errorFor = (field: string) =>
                                    (errors as Record<string, string>)[
                                        `titles.${index}.${field}`
                                    ];

                                return (
                                    <fieldset
                                        key={index}
                                        className="grid content-start gap-4 rounded-lg border p-4"
                                    >
                                        <legend className="flex items-center gap-2 px-1 text-sm font-semibold">
                                            <span className="flex size-6 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">
                                                {index + 1}
                                            </span>
                                            {t('thesis.submission.option', {
                                                position: index + 1,
                                            })}
                                            {!isRequired && (
                                                <span className="font-normal text-muted-foreground">
                                                    (
                                                    {t(
                                                        'thesis.submission.optional',
                                                    )}
                                                    )
                                                </span>
                                            )}
                                        </legend>
                                        <div className="grid gap-2">
                                            <Label htmlFor={`title-${index}`}>
                                                {t('thesis.submission.title')}
                                            </Label>
                                            <Input
                                                id={`title-${index}`}
                                                name={`titles[${index}][title]`}
                                                required={isRequired}
                                                maxLength={255}
                                                defaultValue={before?.title}
                                                placeholder={t(
                                                    'thesis.submission.titlePlaceholder',
                                                )}
                                                className="h-10"
                                            />
                                            <InputError
                                                message={errorFor('title')}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor={`summary-${index}`}>
                                                {t('thesis.submission.summary')}
                                            </Label>
                                            <Textarea
                                                id={`summary-${index}`}
                                                name={`titles[${index}][summary]`}
                                                required={isRequired}
                                                rows={6}
                                                maxLength={5000}
                                                defaultValue={before?.summary}
                                                placeholder={t(
                                                    'thesis.submission.summaryPlaceholder',
                                                )}
                                            />
                                            <InputError
                                                message={errorFor('summary')}
                                            />
                                        </div>
                                    </fieldset>
                                );
                            })}
                        </div>
                        <div className="flex justify-end">
                            <Button className="h-10 px-6" disabled={processing}>
                                {processing && <Spinner />}
                                {t('thesis.submission.submit')}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}

TitleSubmission.layout = {
    breadcrumbs: [
        {
            title: 'eligibility.titleSubmission.title',
            href: mahasiswa.title.show(),
        },
    ],
};
