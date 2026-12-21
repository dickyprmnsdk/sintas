import { Head } from '@inertiajs/react';
import {
    EligibilityChecklist,
    EligibilityStatusCard,
} from '@/components/eligibility-summary';
import Heading from '@/components/heading';
import { useTranslation } from '@/hooks/use-translation';
import { useWorkTitle } from '@/hooks/use-work-title';
import mahasiswa from '@/routes/mahasiswa';
import type { Eligibility as EligibilityResult } from '@/types';

type Props = {
    student: { nim: string; name: string; study_program: string } | null;
    eligibility: EligibilityResult;
};

export default function Eligibility({ student, eligibility }: Props) {
    const { t } = useTranslation();
    const work = useWorkTitle();

    return (
        <>
            <Head title={t('eligibility.title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('eligibility.title')}
                    description={
                        student
                            ? `${student.name} · ${t('eligibility.student', {
                                  nim: student.nim,
                                  program: student.study_program,
                              })}`
                            : t('eligibility.description', { work: work.lower })
                    }
                />

                <EligibilityStatusCard eligibility={eligibility} />
                <EligibilityChecklist eligibility={eligibility} />
            </div>
        </>
    );
}

Eligibility.layout = {
    breadcrumbs: [
        { title: 'eligibility.title', href: mahasiswa.eligibility.show() },
    ],
};
