import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Lock, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import WorkflowController from '@/actions/App/Http/Controllers/Admin/WorkflowController';
import { AddButton } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';

type Step = { name: string; approval_type: string; approvers: number[] };

type EditedWorkflow = {
    id: number;
    name: string;
    subject: string;
    is_active: boolean;
    has_approvals: boolean;
    steps: Step[];
};

type Approver = { id: number; name: string; email: string };

export default function WorkflowForm({
    workflow,
    subjects,
    approvalTypes,
    approvers,
}: {
    workflow: EditedWorkflow | null;
    subjects: string[];
    approvalTypes: string[];
    approvers: Approver[];
}) {
    const { t, translateKey } = useTranslation();
    const [name, setName] = useState(workflow?.name ?? '');
    const [subject, setSubject] = useState(workflow?.subject ?? subjects[0]);
    const [isActive, setIsActive] = useState(workflow?.is_active ?? true);
    const [steps, setSteps] = useState<Step[]>(
        workflow?.steps ?? [{ name: '', approval_type: 'any', approvers: [] }],
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const isLocked = workflow?.has_approvals ?? false;
    const title = workflow
        ? t('master.workflows.editTitle', { name: workflow.name })
        : t('master.workflows.createTitle');

    setLayoutProps({
        breadcrumbs: [
            {
                title: 'master.workflows.title',
                href: WorkflowController.index(),
            },
            {
                title: workflow
                    ? 'master.workflows.breadcrumbEdit'
                    : 'master.workflows.breadcrumbCreate',
                href: workflow
                    ? WorkflowController.edit(workflow.id)
                    : WorkflowController.create(),
            },
        ],
    });

    function updateStep(index: number, changes: Partial<Step>): void {
        setSteps((current) =>
            current.map((step, position) =>
                position === index ? { ...step, ...changes } : step,
            ),
        );
    }

    function submit(event: React.FormEvent): void {
        event.preventDefault();

        const data = { name, subject, is_active: isActive, steps };
        const options = {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: (bag: Record<string, string>) => setErrors(bag),
        };

        if (workflow) {
            router.put(
                WorkflowController.update.url(workflow.id),
                data,
                options,
            );
        } else {
            router.post(WorkflowController.store.url(), data, options);
        }
    }

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={title} />
                    <AddButton asChild>
                        <Link href={WorkflowController.index()}>
                            <ArrowLeft />
                            {t('common.back')}
                        </Link>
                    </AddButton>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-6 rounded-xl border bg-card p-4 shadow-xs sm:p-6"
                >
                    {isLocked && (
                        <Alert>
                            <Lock />
                            <AlertDescription>
                                {t('master.workflows.inUse')}
                            </AlertDescription>
                        </Alert>
                    )}

                    <div className="grid gap-4 md:grid-cols-3">
                        <FormField
                            id="name"
                            label={t('master.workflows.fields.name')}
                            error={errors.name}
                        >
                            <Input
                                id="name"
                                value={name}
                                required
                                maxLength={150}
                                onChange={(event) =>
                                    setName(event.target.value)
                                }
                                placeholder={t(
                                    'master.workflows.fields.namePlaceholder',
                                )}
                                className="h-10"
                            />
                        </FormField>
                        <FormField
                            id="subject"
                            label={t('master.workflows.fields.subject')}
                            error={errors.subject}
                        >
                            <Select
                                value={subject}
                                onValueChange={setSubject}
                                disabled={isLocked}
                            >
                                <SelectTrigger
                                    id="subject"
                                    className="h-10 w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {subjects.map((value) => (
                                        <SelectItem key={value} value={value}>
                                            {translateKey(
                                                `master.workflows.subjects.${value}`,
                                            )}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
                        <FormField
                            id="is_active"
                            label={t('master.workflows.fields.status')}
                            error={errors.is_active}
                        >
                            <Select
                                value={isActive ? '1' : '0'}
                                onValueChange={(value) =>
                                    setIsActive(value === '1')
                                }
                            >
                                <SelectTrigger
                                    id="is_active"
                                    className="h-10 w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">
                                        {t('master.status.active')}
                                    </SelectItem>
                                    <SelectItem value="0">
                                        {t('master.status.inactive')}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </FormField>
                    </div>

                    <div className="grid gap-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-base font-bold">
                                {t('master.workflows.fields.steps')}
                            </h2>
                            {!isLocked && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setSteps((current) => [
                                            ...current,
                                            {
                                                name: '',
                                                approval_type: 'any',
                                                approvers: [],
                                            },
                                        ])
                                    }
                                >
                                    <Plus />
                                    {t('master.workflows.addStep')}
                                </Button>
                            )}
                        </div>
                        <InputError message={errors.steps} />

                        <div className="grid gap-3">
                            {steps.map((step, index) => (
                                <StepCard
                                    key={index}
                                    index={index}
                                    step={step}
                                    approvalTypes={approvalTypes}
                                    approvers={approvers}
                                    errors={errors}
                                    disabled={isLocked}
                                    canRemove={!isLocked && steps.length > 1}
                                    onChange={(changes) =>
                                        updateStep(index, changes)
                                    }
                                    onRemove={() =>
                                        setSteps((current) =>
                                            current.filter(
                                                (_, position) =>
                                                    position !== index,
                                            ),
                                        )
                                    }
                                />
                            ))}
                        </div>
                    </div>

                    <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                        <Button variant="outline" className="h-10 px-5" asChild>
                            <Link href={WorkflowController.index()}>
                                {t('common.cancel')}
                            </Link>
                        </Button>
                        <Button className="h-10 px-6" disabled={processing}>
                            {processing && <Spinner />}
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

function StepCard({
    index,
    step,
    approvalTypes,
    approvers,
    errors,
    disabled,
    canRemove,
    onChange,
    onRemove,
}: {
    index: number;
    step: Step;
    approvalTypes: string[];
    approvers: Approver[];
    errors: Record<string, string>;
    disabled: boolean;
    canRemove: boolean;
    onChange: (changes: Partial<Step>) => void;
    onRemove: () => void;
}) {
    const { t, translateKey } = useTranslation();
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();
    const matches = approvers.filter(
        (approver) =>
            query === '' ||
            approver.name.toLowerCase().includes(query) ||
            approver.email.toLowerCase().includes(query),
    );

    function toggleApprover(id: number, checked: boolean): void {
        onChange({
            approvers: checked
                ? [...step.approvers, id]
                : step.approvers.filter((value) => value !== id),
        });
    }

    return (
        <fieldset className="grid content-start gap-3 rounded-lg border p-4">
            <div className="flex items-center justify-between gap-2">
                <legend className="flex items-center gap-2 text-sm font-bold">
                    <span className="flex size-6 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">
                        {index + 1}
                    </span>
                    {t('master.workflows.step', { order: index + 1 })}
                </legend>
                {canRemove && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={onRemove}
                        aria-label={t('master.workflows.removeStep')}
                    >
                        <Trash2 className="text-destructive" />
                    </Button>
                )}
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
                <FormField
                    id={`step-${index}-name`}
                    label={t('master.workflows.fields.stepName')}
                    error={errors[`steps.${index}.name`]}
                >
                    <Input
                        id={`step-${index}-name`}
                        value={step.name}
                        required
                        disabled={disabled}
                        maxLength={150}
                        onChange={(event) =>
                            onChange({ name: event.target.value })
                        }
                    />
                </FormField>
                <FormField
                    id={`step-${index}-type`}
                    label={t('master.workflows.fields.approvalType')}
                    error={errors[`steps.${index}.approval_type`]}
                >
                    <Select
                        value={step.approval_type}
                        disabled={disabled}
                        onValueChange={(value) =>
                            onChange({ approval_type: value })
                        }
                    >
                        <SelectTrigger
                            id={`step-${index}-type`}
                            className="w-full"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {approvalTypes.map((type) => (
                                <SelectItem key={type} value={type}>
                                    {translateKey(
                                        `master.workflows.approvalTypes.${type}`,
                                    )}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </FormField>
            </div>
            <div className="grid gap-2">
                <Label>{t('master.workflows.fields.approvers')}</Label>
                <Input
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={t('master.workflows.fields.searchApprovers')}
                    disabled={disabled}
                />
                <ul className="max-h-48 divide-y overflow-y-auto rounded-md border">
                    {matches.length === 0 ? (
                        <li className="px-3 py-2 text-sm text-muted-foreground">
                            {t('master.workflows.fields.noApprovers')}
                        </li>
                    ) : (
                        matches.map((approver) => (
                            <li key={approver.id}>
                                <Label className="flex cursor-pointer items-center gap-3 px-3 py-2 font-normal">
                                    <Checkbox
                                        checked={step.approvers.includes(
                                            approver.id,
                                        )}
                                        disabled={disabled}
                                        onCheckedChange={(checked) =>
                                            toggleApprover(
                                                approver.id,
                                                checked === true,
                                            )
                                        }
                                    />
                                    <span className="grid">
                                        <span className="font-medium">
                                            {approver.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {approver.email}
                                        </span>
                                    </span>
                                </Label>
                            </li>
                        ))
                    )}
                </ul>
                <InputError message={errors[`steps.${index}.approvers`]} />
            </div>
        </fieldset>
    );
}
