<?php

namespace App\Enums;

/**
 * The part of the thesis process a draft belongs to.
 */
enum DocumentStage: string
{
    case Proposal = 'proposal';
    case Thesis = 'thesis';
    case Revision = 'revision';

    /**
     * Stages a student can upload drafts for, given the program level.
     *
     * @return list<self>
     */
    public static function availableFor(EducationLevel $level): array
    {
        return $level->requiresProposalSeminar()
            ? [self::Proposal, self::Thesis, self::Revision]
            : [self::Thesis, self::Revision];
    }
}
