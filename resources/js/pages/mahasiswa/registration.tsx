import { Form, Head, setLayoutProps } from '@inertiajs/react';
import {
    CalendarClock,
    CheckCircle2,
    Clock,
    Download,
    Lock,
    Presentation,
    Users,
} from 'lucide-react';
import RegistrationController from '@/actions/App/Http/Controllers/Mahasiswa/RegistrationController';
import RegistrationPresentationController from '@/actions/App/Http/Controllers/RegistrationPresentationController';
import { EligibilityChecklist } from '@/components/eligibility-summary';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useBoardRole } from '@/hooks/use-board-role';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import mahasiswa from '@/routes/mahasiswa';
import type { Eligibility } from '@/types';

type ActivityType = 'proposal_seminar' | 'final_defense' | 'yudisium';
type RegistrationStatus =
    | 'submitted'
    | 'revision_requested'
    | 'verified'
    | 'rejected';
type DocumentTypeInfo = {
    id: number;
    name: string;
    description: string | null;
};

type Props = {
    type: ActivityType;
    hasThesis: boolean;
    isAvailable: boolean;
    /** Yudisium only: whether the final defense (and any revision) is complete. */
    defenseCompleted: boolean | null;
    /** Seminar and defense only: who examines, seat by seat. */
    panel:
        | {
              role: 'supervisor' | 'examiner';
              position: number;
              name: string | null;
          }[]
        | null;
    /** Final defense only: whether the proposal seminar is passed. */
    seminarPassed: boolean | null;
    /** Final defense (Pasal 73) and yudisium (Pasal 80) academic checks. */
    requirements: (Eligibility & { met: boolean }) | null;
    approval: {
        complete: boolean;
        positions: {
            position: number;
            lecturer: string | null;
            approved: boolean;
        }[];
    } | null;
    periods: {
        id: number;
        name: string;
        closes_at: string;
        notes: string | null;
        is_full: boolean;
        document_types: DocumentTypeInfo[];
    }[];
    registration: {
        id: number;
        status: RegistrationStatus;
        period: {
            id: number;
            name: string;
            is_open: boolean;
            document_types: DocumentTypeInfo[];
        };
        submitted_at: string;
        verified_at: string | null;
        verification_notes: string | null;
        graduation: {
            decree_number: string;
            decided_on: string;
            gpa: string | null;
            predicate:
                | 'satisfactory'
                | 'very_satisfactory'
                | 'cum_laude'
                | null;
        } | null;
        result: {
            final_score: number | null;
            outcome: 'passed' | 'passed_with_revision' | 'failed';
            notes: string | null;
        } | null;
        schedule: {
            starts_at: string;
            ends_at: string;
            room: string | null;
            location: string | null;
            meeting_url: string | null;
            notes: string | null;
        } | null;
        /** Seminar and defense only: the slides sent for the panel. */
        presentation: PresentationInfo | null;
        documents: {
            document_type_id: number;
            document_type: string;
            original_name: string;
            download_url: string;
        }[];
    } | null;
    uploads: {
        max_kilobytes: number;
        extensions: string[];
        presentation_extensions: string[];
    };
};

type PresentationInfo = {
    name: string | null;
    size: number | null;
    uploaded_at: string | null;
    download_url: string | null;
    can_upload: boolean;
};

const statusStyles: Record<RegistrationStatus, string> = {
    submitted:
        'border-sky-200 bg-sky-50 dark:border-sky-900 dark:bg-sky-950/40',
    revision_requested:
        'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40',
    verified:
        'border-emerald-200 bg-emerald-50 dark:border-emerald-900 dark:bg-emerald-950/40',
    rejected: 'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/40',
};

export default function RegistrationPage({
    type,
    hasThesis,
    isAvailable,
    defenseCompleted,
    seminarPassed,
    requirements,
    approval,
    panel,
    periods,
    registration,
    uploads,
}: Props) {
    const { t, locale } = useTranslation();
    const boardRole = useBoardRole();
    const title = t(`activities.types.${type}`);
    /* A rejected registration or a failed seminar/defense can be redone. */
    const isRegistrationActive =
        registration !== null &&
        registration.status !== 'rejected' &&
        registration.result?.outcome !== 'failed';
    const canRegister =
        type === 'yudisium'
            ? defenseCompleted === true && requirements?.met !== false
            : approval?.complete === true &&
              seminarPassed !== false &&
              requirements?.met !== false;
    setLayoutProps({
        breadcrumbs: [
            type === 'proposal_seminar'
                ? {
                      title: 'nav.proposalSeminar',
                      href: mahasiswa.proposalSeminar.show(),
                  }
                : type === 'yudisium'
                  ? {
                        title: 'nav.studentYudisium',
                        href: mahasiswa.yudisium.show(),
                    }
                  : {
                        title: 'nav.finalDefense',
                        href: mahasiswa.finalDefense.show(),
                    },
        ],
    });

    const uploadHint = t('activities.registration.uploadHint', {
        extensions: uploads.extensions.join(', '),
        size: Math.round(uploads.max_kilobytes / 1024),
    });

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-6 p-4">
                <Heading title={title} />

                {!hasThesis ? (
                    <Alert>
                        <Lock />
                        <AlertDescription>
                            {t('activities.registration.noThesis')}
                        </AlertDescription>
                    </Alert>
                ) : !isAvailable ? (
                    <Alert>
                        <Lock />
                        <AlertDescription>
                            {t('activities.registration.notAvailable')}
                        </AlertDescription>
                    </Alert>
                ) : (
                    <>
                        {defenseCompleted !== null && (
                            <Alert>
                                {defenseCompleted ? (
                                    <CheckCircle2 />
                                ) : (
                                    <Clock />
                                )}
                                <AlertDescription>
                                    <span>
                                        <strong>
                                            {t(
                                                'activities.yudisium.defenseTitle',
                                            )}
                                        </strong>{' '}
                                        ·{' '}
                                        {defenseCompleted
                                            ? t(
                                                  'activities.yudisium.defenseComplete',
                                              )
                                            : t(
                                                  'activities.yudisium.defenseIncomplete',
                                              )}
                                    </span>
                                </AlertDescription>
                            </Alert>
                        )}

                        {requirements &&
                            !isRegistrationActive &&
                            type !== 'proposal_seminar' && (
                                <section className="flex flex-col gap-3">
                                    <div className="grid gap-1">
                                        <h2 className="font-semibold">
                                            {t(
                                                `activities.registration.requirementsTitle.${type}`,
                                            )}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {requirements.reason === 'no_rule'
                                                ? t(
                                                      `activities.registration.requirementsUnset.${type}`,
                                                  )
                                                : requirements.met
                                                  ? t(
                                                        `activities.registration.requirementsMet.${type}`,
                                                    )
                                                  : requirements.status ===
                                                      'not_eligible'
                                                    ? t(
                                                          `activities.registration.requirementsNotMet.${type}`,
                                                      )
                                                    : t(
                                                          `activities.registration.requirementsBlocked.${requirements.status}`,
                                                      )}
                                        </p>
                                    </div>
                                    {seminarPassed !== null && (
                                        <Badge
                                            variant={
                                                seminarPassed
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                            className="w-fit"
                                        >
                                            {seminarPassed ? (
                                                <CheckCircle2 />
                                            ) : (
                                                <Clock />
                                            )}
                                            {seminarPassed
                                                ? t(
                                                      'activities.registration.seminarPassed',
                                                  )
                                                : t(
                                                      'activities.registration.seminarPending',
                                                  )}
                                        </Badge>
                                    )}
                                    <EligibilityChecklist
                                        eligibility={requirements}
                                    />
                                </section>
                            )}

                        {approval && (
                            <section className="rounded-xl border bg-card p-5 shadow-xs">
                                <h2 className="mb-1 font-semibold">
                                    {t('activities.registration.approvalTitle')}
                                </h2>
                                <p className="mb-3 text-sm text-muted-foreground">
                                    {approval.complete
                                        ? t(
                                              'activities.registration.approvalComplete',
                                          )
                                        : t(
                                              'activities.registration.approvalIncomplete',
                                          )}
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {approval.positions.map((position) => (
                                        <Badge
                                            key={position.position}
                                            variant={
                                                position.approved
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                        >
                                            {position.approved ? (
                                                <CheckCircle2 />
                                            ) : (
                                                <Clock />
                                            )}
                                            {position.approved
                                                ? t(
                                                      'activities.registration.supervisorApproved',
                                                      {
                                                          position:
                                                              position.position,
                                                      },
                                                  )
                                                : t(
                                                      'activities.registration.supervisorPending',
                                                      {
                                                          position:
                                                              position.position,
                                                      },
                                                  )}
                                        </Badge>
                                    ))}
                                </div>
                            </section>
                        )}

                        {panel && type !== 'yudisium' && (
                            <section className="rounded-xl border bg-card p-5 shadow-xs">
                                <h2 className="mb-1 flex items-center gap-2 font-semibold">
                                    <Users className="size-4" />
                                    {t('activities.registration.panelTitle')}
                                </h2>
                                <p className="mb-3 text-sm text-muted-foreground">
                                    {t(`activities.examiners.panel.${type}`)}
                                </p>
                                <ul className="grid gap-2 sm:grid-cols-2">
                                    {panel.map((seat) => (
                                        <li
                                            key={`${seat.role}-${seat.position}`}
                                            className="grid rounded-lg border bg-background/70 px-3 py-2 text-sm"
                                        >
                                            <span className="text-xs text-muted-foreground">
                                                {boardRole(
                                                    type,
                                                    seat.role,
                                                    seat.position,
                                                )}
                                            </span>
                                            <span
                                                className={cn(
                                                    'font-medium',
                                                    seat.name === null &&
                                                        'text-muted-foreground italic',
                                                )}
                                            >
                                                {seat.name ??
                                                    t(
                                                        'activities.registration.panelPending',
                                                    )}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {registration && (
                            <section
                                className={cn(
                                    'grid gap-4 rounded-xl border p-5 shadow-xs',
                                    statusStyles[registration.status],
                                )}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h2 className="font-semibold">
                                            {t(
                                                'activities.registration.currentTitle',
                                            )}
                                            : {registration.period.name}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'activities.registration.submittedOn',
                                                {
                                                    date: formatDateTime(
                                                        registration.submitted_at,
                                                        locale,
                                                    ),
                                                },
                                            )}
                                        </p>
                                    </div>
                                    <Badge>
                                        {t(
                                            `activities.statuses.${registration.status}`,
                                        )}
                                    </Badge>
                                </div>

                                {registration.graduation && (
                                    <div className="grid gap-1 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm dark:border-emerald-800 dark:bg-emerald-950/40">
                                        <p className="flex items-center gap-2 font-semibold text-emerald-700 dark:text-emerald-300">
                                            <CheckCircle2 className="size-4" />
                                            {t(
                                                'activities.yudisium.graduatedTitle',
                                            )}
                                        </p>
                                        <p>
                                            {t(
                                                'activities.yudisium.graduatedDecree',
                                                {
                                                    number: registration
                                                        .graduation
                                                        .decree_number,
                                                    date: formatDate(
                                                        registration.graduation
                                                            .decided_on,
                                                        locale,
                                                    ),
                                                },
                                            )}
                                        </p>
                                        {registration.graduation.predicate && (
                                            <p className="font-medium">
                                                {t(
                                                    'activities.yudisium.graduatedPredicate',
                                                    {
                                                        predicate: t(
                                                            `activities.graduations.predicates.${registration.graduation.predicate}`,
                                                        ),
                                                        gpa:
                                                            registration
                                                                .graduation
                                                                .gpa ?? '–',
                                                    },
                                                )}
                                            </p>
                                        )}
                                    </div>
                                )}

                                {registration.result && (
                                    <div className="grid gap-1 rounded-lg border bg-background p-4 text-sm">
                                        <p className="font-semibold">
                                            {t(
                                                'activities.registration.resultTitle',
                                            )}
                                            :{' '}
                                            {t(
                                                `activities.outcomes.${registration.result.outcome}`,
                                            )}
                                        </p>
                                        {registration.result.final_score !==
                                            null && (
                                            <p>
                                                {t(
                                                    'activities.registration.finalScore',
                                                    {
                                                        score: registration.result.final_score!.toFixed(
                                                            2,
                                                        ),
                                                    },
                                                )}
                                            </p>
                                        )}
                                        {registration.result.notes && (
                                            <p className="whitespace-pre-line text-muted-foreground">
                                                {registration.result.notes}
                                            </p>
                                        )}
                                    </div>
                                )}

                                {registration.schedule && (
                                    <div className="grid gap-1 rounded-lg border bg-background p-4 text-sm">
                                        <p className="flex items-center gap-2 font-semibold">
                                            <CalendarClock className="size-4" />
                                            {t(
                                                'activities.registration.scheduleTitle',
                                            )}
                                        </p>
                                        <p>
                                            {formatDateTime(
                                                registration.schedule.starts_at,
                                                locale,
                                            )}{' '}
                                            –{' '}
                                            {formatDateTime(
                                                registration.schedule.ends_at,
                                                locale,
                                            )}
                                        </p>
                                        <p>
                                            {registration.schedule.room ??
                                                t(
                                                    'activities.schedules.online',
                                                )}
                                            {registration.schedule.location &&
                                                ` · ${registration.schedule.location}`}
                                        </p>
                                        {registration.schedule.meeting_url && (
                                            <a
                                                href={
                                                    registration.schedule
                                                        .meeting_url
                                                }
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-primary hover:underline"
                                            >
                                                {t(
                                                    'activities.mySchedules.join',
                                                )}
                                            </a>
                                        )}
                                        {registration.schedule.notes && (
                                            <p className="whitespace-pre-line text-muted-foreground">
                                                {registration.schedule.notes}
                                            </p>
                                        )}
                                    </div>
                                )}

                                {registration.presentation &&
                                    (registration.presentation.can_upload ||
                                        registration.presentation
                                            .download_url) && (
                                        <PresentationCard
                                            registrationId={registration.id}
                                            presentation={
                                                registration.presentation
                                            }
                                            extensions={
                                                uploads.presentation_extensions
                                            }
                                            maxKilobytes={uploads.max_kilobytes}
                                        />
                                    )}

                                {registration.verification_notes && (
                                    <div className="rounded-lg bg-background/70 p-3 text-sm">
                                        <p className="mb-1 text-xs font-semibold text-muted-foreground">
                                            {t('activities.registration.notes')}
                                        </p>
                                        <p className="whitespace-pre-line">
                                            {registration.verification_notes}
                                        </p>
                                    </div>
                                )}

                                <ul className="grid gap-2 sm:grid-cols-2">
                                    {registration.documents.map((document) => (
                                        <li
                                            key={document.document_type_id}
                                            className="flex min-w-0 items-center justify-between gap-2 rounded-lg border bg-background/70 px-3 py-2 text-sm"
                                        >
                                            <span className="grid min-w-0">
                                                <span className="font-medium">
                                                    {document.document_type}
                                                </span>
                                                <span className="truncate text-xs text-muted-foreground">
                                                    {document.original_name}
                                                </span>
                                            </span>
                                            <a
                                                href={document.download_url}
                                                className="shrink-0 text-primary"
                                                aria-label={
                                                    document.original_name
                                                }
                                            >
                                                <Download className="size-4" />
                                            </a>
                                        </li>
                                    ))}
                                </ul>

                                {registration.status === 'revision_requested' &&
                                    registration.period.is_open && (
                                        <RegistrationForm
                                            periodId={registration.period.id}
                                            documentTypes={
                                                registration.period
                                                    .document_types
                                            }
                                            uploadHint={uploadHint}
                                            isResubmission
                                        />
                                    )}
                            </section>
                        )}

                        {!isRegistrationActive && (
                            <section className="grid gap-3">
                                <h2 className="font-semibold">
                                    {t('activities.registration.periodsTitle')}
                                </h2>
                                {periods.length === 0 ? (
                                    <p className="rounded-xl border bg-card p-5 text-sm text-muted-foreground">
                                        {t('activities.registration.noPeriods')}
                                    </p>
                                ) : (
                                    periods.map((period) => (
                                        <div
                                            key={period.id}
                                            className="grid gap-4 rounded-xl border bg-card p-5 shadow-xs"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <h3 className="font-semibold">
                                                    {period.name}
                                                </h3>
                                                <span className="inline-flex items-center gap-1 text-sm text-muted-foreground">
                                                    <CalendarClock className="size-4" />
                                                    {t(
                                                        'activities.registration.closesAt',
                                                        {
                                                            date: formatDateTime(
                                                                period.closes_at,
                                                                locale,
                                                            ),
                                                        },
                                                    )}
                                                </span>
                                            </div>
                                            {period.notes && (
                                                <p className="text-sm whitespace-pre-line text-muted-foreground">
                                                    {period.notes}
                                                </p>
                                            )}
                                            {period.is_full ? (
                                                <Badge variant="outline">
                                                    {t(
                                                        'activities.registration.full',
                                                    )}
                                                </Badge>
                                            ) : (
                                                <RegistrationForm
                                                    periodId={period.id}
                                                    documentTypes={
                                                        period.document_types
                                                    }
                                                    uploadHint={uploadHint}
                                                    disabled={!canRegister}
                                                />
                                            )}
                                        </div>
                                    ))
                                )}
                            </section>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

function RegistrationForm({
    periodId,
    documentTypes,
    uploadHint,
    isResubmission = false,
    disabled = false,
}: {
    periodId: number;
    documentTypes: DocumentTypeInfo[];
    uploadHint: string;
    isResubmission?: boolean;
    disabled?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <Form
            {...RegistrationController.store.form(periodId)}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    {documentTypes.length > 0 && (
                        <p className="text-xs text-muted-foreground">
                            {isResubmission
                                ? `${t('activities.registration.replaceHint')} ${uploadHint}`
                                : uploadHint}
                        </p>
                    )}
                    <div className="grid gap-4 sm:grid-cols-2">
                        {documentTypes.map((documentType) => (
                            <FormField
                                key={documentType.id}
                                id={`file-${periodId}-${documentType.id}`}
                                label={documentType.name}
                                error={
                                    (errors as Record<string, string>)[
                                        `files.${documentType.id}`
                                    ]
                                }
                            >
                                <Input
                                    id={`file-${periodId}-${documentType.id}`}
                                    name={`files[${documentType.id}]`}
                                    type="file"
                                    required={!isResubmission}
                                    disabled={disabled}
                                />
                                {documentType.description && (
                                    <p className="text-xs text-muted-foreground">
                                        {documentType.description}
                                    </p>
                                )}
                            </FormField>
                        ))}
                    </div>
                    <div className="flex justify-end">
                        <Button
                            className="h-10 px-6"
                            disabled={disabled || processing}
                        >
                            {processing && <Spinner />}
                            {isResubmission
                                ? t('activities.registration.resubmit')
                                : t('activities.registration.submit')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * The slides for the panel: sent after verification, replaceable until the
 * result is finalized.
 */
function PresentationCard({
    registrationId,
    presentation,
    extensions,
    maxKilobytes,
}: {
    registrationId: number;
    presentation: PresentationInfo;
    extensions: string[];
    maxKilobytes: number;
}) {
    const { t, locale } = useTranslation();

    return (
        <div className="grid gap-3 rounded-lg border bg-background p-4 text-sm">
            <div className="grid gap-1">
                <p className="flex items-center gap-2 font-semibold">
                    <Presentation className="size-4" />
                    {t('activities.registration.presentation.title')}
                </p>
                <p className="text-muted-foreground">
                    {t('activities.registration.presentation.description')}
                </p>
            </div>

            {presentation.download_url ? (
                <a
                    href={presentation.download_url}
                    className="flex min-w-0 items-center gap-2 rounded-lg border px-3 py-2 hover:bg-muted"
                >
                    <Download className="size-4 shrink-0" />
                    <span className="grid min-w-0">
                        <span className="truncate font-medium">
                            {presentation.name}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {Math.max(
                                1,
                                Math.round((presentation.size ?? 0) / 1024),
                            )}{' '}
                            KB
                            {presentation.uploaded_at &&
                                ` · ${formatDateTime(presentation.uploaded_at, locale)}`}
                        </span>
                    </span>
                </a>
            ) : (
                <p className="text-muted-foreground">
                    {t('activities.registration.presentation.empty')}
                </p>
            )}

            {presentation.can_upload && (
                <Form
                    {...RegistrationPresentationController.store.form(
                        registrationId,
                    )}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="grid gap-2 sm:grid-cols-[1fr_auto] sm:items-start"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id={`presentation-${registrationId}`}
                                label={t(
                                    'activities.registration.presentation.file',
                                )}
                                error={errors.file}
                            >
                                <Input
                                    id={`presentation-${registrationId}`}
                                    name="file"
                                    type="file"
                                    accept={extensions
                                        .map((extension) => `.${extension}`)
                                        .join(',')}
                                    required
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'activities.registration.presentation.hint',
                                        {
                                            extensions: extensions
                                                .join(', ')
                                                .toUpperCase(),
                                            max: Math.round(
                                                maxKilobytes / 1024,
                                            ),
                                        },
                                    )}
                                </p>
                            </FormField>
                            <Button
                                className="h-10 px-6 sm:mt-6"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {presentation.download_url
                                    ? t(
                                          'activities.registration.presentation.replace',
                                      )
                                    : t(
                                          'activities.registration.presentation.send',
                                      )}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}
