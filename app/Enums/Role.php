<?php

namespace App\Enums;

/**
 * Account roles in SINTASI.
 *
 * Supervisor and examiner positions are assignments on a thesis or activity,
 * not account roles, and are authorized through policies.
 */
enum Role: string
{
    case Admin = 'admin';
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';
    case Sekprodi = 'sekprodi';
    case Kaprodi = 'kaprodi';

    /**
     * The role name in the current locale (lang/{locale}/roles.php).
     */
    public function label(): string
    {
        return __("roles.{$this->value}");
    }

    /**
     * Default permissions for a new role. Administrators pass every feature
     * check through Gate::before, but also receive every non-personal
     * permission so the role form shows their access truthfully.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        $grants = match ($this) {
            self::Admin => array_map(
                fn (Feature $feature): array => [$feature, $feature->actions()],
                array_filter(Feature::cases(), fn (Feature $feature): bool => ! $feature->isPersonal() && ! $feature->isProgramOperation()),
            ),
            self::Mahasiswa => [
                [Feature::Dashboards, [Feature::Read]],
                [Feature::Notifications, [Feature::Read]],
                [Feature::Theses, [Feature::Read]],
                [Feature::Eligibilities, [Feature::Read]],
                [Feature::TitleSubmissions, [Feature::Read, Feature::Create]],
                [Feature::StudentSupervisions, [Feature::Read]],
                [Feature::MyDocuments, Feature::MyDocuments->actions()],
                [Feature::ProposalSeminars, Feature::ProposalSeminars->actions()],
                [Feature::FinalDefenses, Feature::FinalDefenses->actions()],
                [Feature::Revisions, Feature::Revisions->actions()],
                [Feature::StudentYudisiums, Feature::StudentYudisiums->actions()],
            ],
            self::Dosen => [
                [Feature::Dashboards, [Feature::Read]],
                [Feature::Notifications, [Feature::Read]],
                [Feature::LecturerSupervisions, [Feature::Read]],
                [Feature::Supervisions, [Feature::Read]],
                [Feature::Conversations, [Feature::Read]],
                [Feature::ApprovalRequests, [Feature::Read]],
                [Feature::LecturerExaminations, [Feature::Read]],
                [Feature::MySchedules, [Feature::Read]],
                [Feature::Assessments, Feature::Assessments->actions()],
            ],
            self::Sekprodi => [
                [Feature::Dashboards, [Feature::Read]],
                [Feature::Notifications, [Feature::Read]],
                [Feature::ProgramManagements, [Feature::Read]],
                [Feature::RequirementRules, Feature::RequirementRules->actions()],
                [Feature::Monitorings, [Feature::Read]],
                [Feature::SeminarDefenses, [Feature::Read]],
                [Feature::ActivityPeriods, Feature::ActivityPeriods->actions()],
                [Feature::Registrations, Feature::Registrations->actions()],
                [Feature::Schedules, Feature::Schedules->actions()],
                [Feature::Rooms, Feature::Rooms->actions()],
                [Feature::Rubrics, Feature::Rubrics->actions()],
                [Feature::ExaminationResults, Feature::ExaminationResults->actions()],
                [Feature::Graduations, [Feature::Read]],
                [Feature::Yudisiums, Feature::Yudisiums->actions()],
                [Feature::GraduationDecisions, [Feature::Read]],
            ],
            self::Kaprodi => [
                [Feature::Dashboards, [Feature::Read]],
                [Feature::Notifications, [Feature::Read]],
                [Feature::ProgramManagements, [Feature::Read]],
                [Feature::TitleApprovals, Feature::TitleApprovals->actions()],
                [Feature::SupervisorAssignments, Feature::SupervisorAssignments->actions()],
                [Feature::ExaminerAssignments, Feature::ExaminerAssignments->actions()],
                [Feature::Monitorings, [Feature::Read]],
                [Feature::Graduations, [Feature::Read]],
                [Feature::GraduationDecisions, Feature::GraduationDecisions->actions()],
            ],
        };

        $permissions = [];

        foreach ($grants as [$feature, $actions]) {
            foreach ($actions as $action) {
                $permissions[] = $feature->permission($action);
            }
        }

        return $permissions;
    }
}
