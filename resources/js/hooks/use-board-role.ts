import { useTranslation } from '@/hooks/use-translation';

type ActivityType = 'proposal_seminar' | 'final_defense';
type BoardKind = 'supervisor' | 'examiner';

/**
 * Label of a lecturer on a seminar or defense board. At the final defense
 * supervisor 1 chairs the board and supervisor 2 is its secretary (SOP-36).
 */
export function useBoardRole(): (
    type: ActivityType,
    kind: BoardKind,
    position: number | null,
) => string {
    const { t } = useTranslation();

    return (type, kind, position) => {
        if (type === 'final_defense' && kind === 'supervisor') {
            if (position === 1) {
                return t('activities.schedules.roles.chair');
            }

            if (position === 2) {
                return t('activities.schedules.roles.secretary');
            }
        }

        return t(`activities.schedules.roles.${kind}`, {
            position: position ?? '',
        });
    };
}
