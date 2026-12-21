import { Form, Head } from '@inertiajs/react';
import { ListChecks } from 'lucide-react';
import { useState } from 'react';
import RequirementRuleController from '@/actions/App/Http/Controllers/Prodi/RequirementRuleController';
import { AddButton, EditButton } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/format';

type Rule = {
    version: number;
    min_gpa: string | null;
    min_credits: number | null;
    max_d_grades: number | null;
    max_e_grades: number | null;
    requires_financial_clearance: boolean;
    requires_active_status: boolean;
    max_data_age_days: number;
    created_by: string | null;
    created_at: string | null;
};

type Stage = 'title_submission' | 'final_defense' | 'yudisium';

const stages: Stage[] = ['title_submission', 'final_defense', 'yudisium'];

type StudyProgramRules = {
    id: number;
    name: string;
    graduation_credits: number;
    rules: Record<Stage, Rule | null>;
};

type Editing = { studyProgram: StudyProgramRules; stage: Stage };

export default function RequirementRulesIndex({
    studyPrograms,
}: {
    studyPrograms: StudyProgramRules[];
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<Editing | null>(null);

    return (
        <>
            <Head title={t('requirements.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('requirements.title')}
                    description={t('requirements.description')}
                />

                {studyPrograms.length === 0 && (
                    <div className="rounded-xl border border-dashed bg-card px-6 py-12 text-center text-sm text-muted-foreground">
                        {t('requirements.empty')}
                    </div>
                )}

                <div className="grid gap-4">
                    {studyPrograms.map((studyProgram) => (
                        <section
                            key={studyProgram.id}
                            className="flex flex-col overflow-hidden rounded-xl border bg-card shadow-xs"
                        >
                            <header className="flex items-center gap-3 border-b bg-muted/40 px-5 py-4">
                                <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background">
                                    <ListChecks className="size-4 text-muted-foreground" />
                                </div>
                                <h2 className="font-semibold">
                                    {studyProgram.name}
                                </h2>
                            </header>

                            <div className="grid divide-y lg:grid-cols-3 lg:divide-x lg:divide-y-0">
                                {stages.map((stage) => (
                                    <StageRule
                                        key={stage}
                                        stage={stage}
                                        rule={studyProgram.rules[stage]}
                                        onEdit={() =>
                                            setEditing({ studyProgram, stage })
                                        }
                                    />
                                ))}
                            </div>
                        </section>
                    ))}
                </div>
            </div>

            <RuleDialog editing={editing} onClose={() => setEditing(null)} />
        </>
    );
}

function StageRule({
    stage,
    rule,
    onEdit,
}: {
    stage: Stage;
    rule: Rule | null;
    onEdit: () => void;
}) {
    const { t, locale } = useTranslation();

    return (
        <div className="flex flex-col gap-3 px-5 py-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="grid gap-0.5">
                    <h3 className="text-sm font-medium">
                        {t(`requirements.stages.${stage}`)}
                    </h3>
                    <p className="text-xs text-muted-foreground">
                        {t(`requirements.stageHints.${stage}`)}
                    </p>
                </div>
                {rule && (
                    <Badge variant="secondary">
                        {t('requirements.version', { version: rule.version })}
                    </Badge>
                )}
            </div>

            {rule ? (
                <>
                    <RuleSummary rule={rule} />
                    {rule.created_at && (
                        <p className="text-xs text-muted-foreground">
                            {rule.created_by
                                ? t('requirements.updatedBy', {
                                      name: rule.created_by,
                                      date: formatDate(rule.created_at, locale),
                                  })
                                : t('requirements.updatedOn', {
                                      date: formatDate(rule.created_at, locale),
                                  })}
                        </p>
                    )}
                </>
            ) : (
                <p className="text-sm text-amber-700 dark:text-amber-300">
                    {t(`requirements.noRule.${stage}`)}
                </p>
            )}

            <div className="mt-auto flex justify-end">
                {rule ? (
                    <EditButton onClick={onEdit}>
                        {t('requirements.editRule')}
                    </EditButton>
                ) : (
                    <AddButton onClick={onEdit}>
                        {t('requirements.setRule')}
                    </AddButton>
                )}
            </div>
        </div>
    );
}

function RuleSummary({ rule }: { rule: Rule }) {
    const { t } = useTranslation();

    const chips = [
        rule.min_gpa !== null
            ? t('requirements.summary.minGpa', { value: rule.min_gpa })
            : null,
        rule.min_credits !== null
            ? t('requirements.summary.minCredits', { value: rule.min_credits })
            : null,
        rule.max_d_grades !== null
            ? t('requirements.summary.maxDGrades', { value: rule.max_d_grades })
            : null,
        rule.max_e_grades !== null
            ? t('requirements.summary.maxEGrades', { value: rule.max_e_grades })
            : null,
        rule.requires_financial_clearance
            ? t('requirements.summary.financial')
            : null,
        rule.requires_active_status ? t('requirements.summary.active') : null,
        t('requirements.summary.maxDataAge', {
            value: rule.max_data_age_days,
        }),
    ].filter((chip): chip is string => chip !== null);

    return (
        <div className="flex flex-wrap gap-2">
            {chips.map((chip) => (
                <Badge key={chip} variant="outline" className="text-sm">
                    {chip}
                </Badge>
            ))}
        </div>
    );
}

function RuleDialog({
    editing,
    onClose,
}: {
    editing: Editing | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();

    return (
        <Dialog
            open={editing !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                {editing && (
                    <RuleForm
                        key={`${editing.studyProgram.id}-${editing.stage}`}
                        studyProgram={editing.studyProgram}
                        stage={editing.stage}
                        onSuccess={onClose}
                    />
                )}
                {!editing && (
                    <DialogTitle className="sr-only">
                        {t('requirements.title')}
                    </DialogTitle>
                )}
            </DialogContent>
        </Dialog>
    );
}

function RuleForm({
    studyProgram,
    stage,
    onSuccess,
}: {
    studyProgram: StudyProgramRules;
    stage: Stage;
    onSuccess: () => void;
}) {
    const { t } = useTranslation();
    const rule = studyProgram.rules[stage];
    const suggested = {
        title_submission: {
            min_gpa: '',
            min_credits: '',
            max_d_grades: '',
            max_e_grades: '',
        },
        final_defense: {
            min_gpa: '3.00',
            min_credits: studyProgram.graduation_credits,
            max_d_grades: '',
            max_e_grades: '',
        },
        yudisium: {
            min_gpa: '2.75',
            min_credits: studyProgram.graduation_credits,
            max_d_grades: 1,
            max_e_grades: 0,
        },
    }[stage];
    const showsGradeLimits =
        stage === 'yudisium' ||
        rule?.max_d_grades != null ||
        rule?.max_e_grades != null;
    const [requiresFinancial, setRequiresFinancial] = useState(
        rule?.requires_financial_clearance ?? true,
    );
    const [requiresActive, setRequiresActive] = useState(
        rule?.requires_active_status ?? true,
    );

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {t('requirements.editTitle', {
                        stage: t(`requirements.stages.${stage}`),
                        program: studyProgram.name,
                    })}
                </DialogTitle>
                <DialogDescription>
                    {t('requirements.editDescription', {
                        version: (rule?.version ?? 0) + 1,
                    })}
                </DialogDescription>
            </DialogHeader>

            <Form
                {...RequirementRuleController.store.form(studyProgram.id)}
                transform={(data) => ({
                    ...data,
                    requires_financial_clearance: requiresFinancial,
                    requires_active_status: requiresActive,
                })}
                options={{ preserveScroll: true, preserveState: true }}
                onSuccess={onSuccess}
                className="space-y-5"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="stage" value={stage} />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="min_gpa">
                                    {t('requirements.fields.minGpa')}
                                </Label>
                                <Input
                                    id="min_gpa"
                                    name="min_gpa"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="4"
                                    defaultValue={
                                        rule
                                            ? (rule.min_gpa ?? '')
                                            : suggested.min_gpa
                                    }
                                    placeholder={t(
                                        'requirements.summary.notRequired',
                                    )}
                                />
                                <InputError message={errors.min_gpa} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="min_credits">
                                    {t('requirements.fields.minCredits')}
                                </Label>
                                <Input
                                    id="min_credits"
                                    name="min_credits"
                                    type="number"
                                    step="1"
                                    min="0"
                                    max="300"
                                    defaultValue={
                                        rule
                                            ? (rule.min_credits ?? '')
                                            : suggested.min_credits
                                    }
                                    placeholder={t(
                                        'requirements.summary.notRequired',
                                    )}
                                />
                                {stage !== 'title_submission' && (
                                    <p className="text-xs text-muted-foreground">
                                        {t(
                                            'requirements.fields.minCreditsHint',
                                            {
                                                value: studyProgram.graduation_credits,
                                            },
                                        )}
                                    </p>
                                )}
                                <InputError message={errors.min_credits} />
                            </div>
                        </div>

                        {showsGradeLimits && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="max_d_grades">
                                        {t('requirements.fields.maxDGrades')}
                                    </Label>
                                    <Input
                                        id="max_d_grades"
                                        name="max_d_grades"
                                        type="number"
                                        step="1"
                                        min="0"
                                        max="50"
                                        defaultValue={
                                            rule
                                                ? (rule.max_d_grades ?? '')
                                                : suggested.max_d_grades
                                        }
                                        placeholder={t(
                                            'requirements.summary.notRequired',
                                        )}
                                    />
                                    <InputError message={errors.max_d_grades} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="max_e_grades">
                                        {t('requirements.fields.maxEGrades')}
                                    </Label>
                                    <Input
                                        id="max_e_grades"
                                        name="max_e_grades"
                                        type="number"
                                        step="1"
                                        min="0"
                                        max="50"
                                        defaultValue={
                                            rule
                                                ? (rule.max_e_grades ?? '')
                                                : suggested.max_e_grades
                                        }
                                        placeholder={t(
                                            'requirements.summary.notRequired',
                                        )}
                                    />
                                    <InputError message={errors.max_e_grades} />
                                </div>
                            </div>
                        )}

                        <div className="grid gap-3">
                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="requires_financial_clearance"
                                    checked={requiresFinancial}
                                    onCheckedChange={(checked) =>
                                        setRequiresFinancial(checked === true)
                                    }
                                />
                                <Label htmlFor="requires_financial_clearance">
                                    {t('requirements.fields.financial')}
                                </Label>
                            </div>
                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="requires_active_status"
                                    checked={requiresActive}
                                    onCheckedChange={(checked) =>
                                        setRequiresActive(checked === true)
                                    }
                                />
                                <Label htmlFor="requires_active_status">
                                    {t('requirements.fields.active')}
                                </Label>
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="max_data_age_days">
                                {t('requirements.fields.maxDataAge')}
                            </Label>
                            <Input
                                id="max_data_age_days"
                                name="max_data_age_days"
                                type="number"
                                step="1"
                                min="1"
                                max="365"
                                required
                                defaultValue={rule?.max_data_age_days ?? 7}
                                className="sm:w-40"
                            />
                            <p className="text-xs text-muted-foreground">
                                {t('requirements.fields.maxDataAgeHint')}
                            </p>
                            <InputError message={errors.max_data_age_days} />
                        </div>

                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    {t('common.cancel')}
                                </Button>
                            </DialogClose>
                            <Button disabled={processing}>
                                {t('common.save')}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

RequirementRulesIndex.layout = {
    breadcrumbs: [
        {
            title: 'requirements.title',
            href: RequirementRuleController.index(),
        },
    ],
};
