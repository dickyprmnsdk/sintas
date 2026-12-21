import { TriangleAlert } from 'lucide-react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Warning shown when a chosen lecturer is at the reference workload. The
 * quota does not block the Kaprodi: ticking the box sends
 * `confirm_over_quota` and the next save goes through.
 */
export function OverQuotaConfirm({ message }: { message?: string }) {
    const { t } = useTranslation();

    if (!message) {
        return null;
    }

    return (
        <div className="grid gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-900 dark:bg-amber-950/40">
            <p className="flex gap-2 text-amber-800 dark:text-amber-200">
                <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <span>{message}</span>
            </p>
            <div className="flex items-center gap-2">
                <Checkbox
                    id="confirm_over_quota"
                    name="confirm_over_quota"
                    value="1"
                />
                <Label htmlFor="confirm_over_quota">
                    {t('common.confirmOverQuota')}
                </Label>
            </div>
        </div>
    );
}
