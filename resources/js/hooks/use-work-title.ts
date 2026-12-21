import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';

/**
 * The name of the signed-in student's final work: Tugas Akhir (D3) or
 * Skripsi (S1). Staff get the generic term.
 */
export function useWorkTitle(): { title: string; lower: string } {
    const { workTitle } = usePage().props;
    const { t } = useTranslation();
    const title = workTitle ?? t('common.work');

    return { title, lower: title.toLowerCase() };
}
