import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Clock, Lock, MessagesSquare } from 'lucide-react';
import { AddButton } from '@/components/data-table';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { formatDateTime } from '@/lib/format';
import mahasiswa from '@/routes/mahasiswa';

type Outcome = 'passed' | 'passed_with_revision' | 'failed';

export default function RevisionPage({
    result,
    approval,
    isComplete,
}: {
    result: {
        outcome: Outcome;
        final_score: number | null;
        notes: string | null;
        finalized_at: string;
    } | null;
    approval: {
        complete: boolean;
        positions: {
            position: number;
            lecturer: string | null;
            approved: boolean;
        }[];
    } | null;
    isComplete: boolean;
}) {
    const { t, locale } = useTranslation();

    return (
        <>
            <Head title={t('activities.revision.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('activities.revision.title')}
                    description={t('activities.revision.description')}
                />

                {result === null ? (
                    <Alert>
                        <Lock />
                        <AlertDescription>
                            {t('activities.revision.noResult')}
                        </AlertDescription>
                    </Alert>
                ) : approval === null ? (
                    <Alert>
                        <CheckCircle2 />
                        <AlertDescription>
                            {result.outcome === 'failed'
                                ? t('activities.revision.failed')
                                : t('activities.revision.notNeeded')}
                        </AlertDescription>
                    </Alert>
                ) : (
                    <>
                        <section className="grid gap-2 rounded-xl border bg-card p-5 shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h2 className="font-semibold">
                                    {t('activities.revision.notesTitle')}
                                </h2>
                                <span className="text-sm text-muted-foreground">
                                    {formatDateTime(
                                        result.finalized_at,
                                        locale,
                                    )}
                                </span>
                            </div>
                            <p className="text-sm whitespace-pre-line">
                                {result.notes ?? '–'}
                            </p>
                        </section>

                        <section className="grid gap-3 rounded-xl border bg-card p-5 shadow-xs">
                            <h2 className="font-semibold">
                                {t('activities.revision.approvalTitle')}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {isComplete
                                    ? t('activities.revision.complete')
                                    : t('activities.revision.howTo')}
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
                            {!isComplete && (
                                <AddButton
                                    asChild
                                    className="justify-self-start"
                                >
                                    <Link href={mahasiswa.supervision.show()}>
                                        <MessagesSquare />
                                        {t('activities.revision.openChat')}
                                    </Link>
                                </AddButton>
                            )}
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

RevisionPage.layout = {
    breadcrumbs: [{ title: 'nav.revision', href: mahasiswa.revision.show() }],
};
