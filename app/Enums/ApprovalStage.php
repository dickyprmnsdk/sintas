<?php

namespace App\Enums;

use App\Models\Thesis;

/**
 * Stages both supervisors formally approve (K03). The first two are also
 * the kinds of seminar/defense periods; `Revision` is the post-defense
 * revision of a student who passed with revision.
 */
enum ApprovalStage: string
{
    case ProposalSeminar = 'proposal_seminar';
    case FinalDefense = 'final_defense';
    case Revision = 'revision';

    /** Only a period type: yudisium needs a completed final defense, not an approval. */
    case Yudisium = 'yudisium';

    /**
     * Seminar/defense activities of a level: D3 has no proposal seminar (K10).
     *
     * @return list<self>
     */
    public static function availableFor(EducationLevel $level): array
    {
        return $level->requiresProposalSeminar()
            ? [self::ProposalSeminar, self::FinalDefense]
            : [self::FinalDefense];
    }

    /**
     * Seminars and defenses that are scheduled and assessed.
     *
     * @return list<self>
     */
    public static function activities(): array
    {
        return [self::ProposalSeminar, self::FinalDefense];
    }

    /**
     * Kinds of registration periods of a level: its activities and yudisium.
     *
     * @return list<self>
     */
    public static function periodTypesFor(EducationLevel $level): array
    {
        return [...self::availableFor($level), self::Yudisium];
    }

    /**
     * Examiner positions the Kaprodi appoints: a proposal seminar has one
     * examiner, a final defense two.
     *
     * @return list<int>
     */
    public function examinerPositions(): array
    {
        return $this === self::ProposalSeminar ? [1] : [1, 2];
    }

    /**
     * Supervisor positions that sit on the panel and assess: supervisor 1
     * at a proposal seminar, both supervisors at a final defense. With the
     * examiners this makes two assessors at a seminar and four at a defense.
     *
     * @return list<int>
     */
    public function assessingSupervisorPositions(): array
    {
        return $this === self::ProposalSeminar ? [1] : [1, 2];
    }

    /**
     * The student's page for a registration of this kind.
     */
    public function studentRoute(): string
    {
        return match ($this) {
            self::ProposalSeminar => 'mahasiswa.proposal-seminar.show',
            self::Yudisium => 'mahasiswa.yudisium.show',
            default => 'mahasiswa.final-defense.show',
        };
    }

    /**
     * The student feature whose `c-` permission allows registering.
     */
    public function studentFeature(): Feature
    {
        return match ($this) {
            self::ProposalSeminar => Feature::ProposalSeminars,
            self::Yudisium => Feature::StudentYudisiums,
            default => Feature::FinalDefenses,
        };
    }

    /**
     * Stages supervisors can approve for a thesis: its activities, plus the
     * revision once the final defense was passed with revision.
     *
     * @return list<self>
     */
    public static function supervisableFor(Thesis $thesis): array
    {
        $stages = self::availableFor($thesis->studyProgram->level);

        if ($thesis->revisionResult() !== null) {
            $stages[] = self::Revision;
        }

        return $stages;
    }

    /**
     * Stages a supervisor may approve now: the supervisable stages whose
     * prerequisite is met, so the flow cannot skip ahead.
     *
     * @return list<self>
     */
    public static function approvableFor(Thesis $thesis): array
    {
        return array_values(array_filter(
            self::supervisableFor($thesis),
            fn (self $stage): bool => $stage->isUnlockedFor($thesis),
        ));
    }

    /**
     * Whether the step before this stage is done: the final defense opens
     * only after the proposal seminar is passed.
     */
    public function isUnlockedFor(Thesis $thesis): bool
    {
        return match ($this) {
            self::FinalDefense => $thesis->hasPassedProposalSeminar(),
            default => true,
        };
    }
}
