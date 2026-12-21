import { Trash2 } from 'lucide-react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { buttonVariants } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type ConfirmDeleteDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    /** Extra consequence shown under the question, e.g. "Submenus are deleted too." */
    details?: string;
} & (
    | {
          /** Name of the single item being deleted. */
          itemName: string;
          count?: never;
          itemLabel?: never;
      }
    | {
          /** Number of ticked rows in a bulk delete. */
          count: number;
          /** Translated noun of the rows, e.g. "program studi". */
          itemLabel: string;
          itemName?: never;
      }
);

/**
 * Delete confirmation. An alert dialog does not close on an outside click,
 * so a deletion is only ever confirmed with the red button.
 */
export function ConfirmDeleteDialog({
    open,
    onOpenChange,
    onConfirm,
    details,
    itemName,
    count,
    itemLabel,
}: ConfirmDeleteDialogProps) {
    const { t } = useTranslation();
    const isBulk = count !== undefined;

    return (
        <AlertDialog open={open} onOpenChange={onOpenChange}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        {isBulk
                            ? t('table.delete.bulkTitle')
                            : t('table.delete.title', { name: itemName ?? '' })}
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {isBulk
                            ? t('table.delete.bulkQuestion', {
                                  count,
                                  item: itemLabel ?? '',
                              })
                            : t('table.delete.question', {
                                  name: itemName ?? '',
                              })}{' '}
                        {t('table.delete.cannotUndo')}
                        {details && (
                            <span className="mt-2 block">{details}</span>
                        )}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter className="gap-2">
                    <AlertDialogCancel className="h-10 px-5">
                        {t('common.cancel')}
                    </AlertDialogCancel>
                    <AlertDialogAction
                        className={cn(
                            buttonVariants({ variant: 'destructive' }),
                            'h-10 px-5',
                        )}
                        onClick={onConfirm}
                    >
                        <Trash2 />
                        {isBulk
                            ? t('table.delete.confirmBulk')
                            : t('table.delete.confirm')}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
