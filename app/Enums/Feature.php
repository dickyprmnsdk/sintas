<?php

namespace App\Enums;

/**
 * Every feature the application checks access to, following the
 * `{action}-{feature}` permission convention: `r-` read (also shows the
 * menu), `c-` create, `u-` update, `d-` delete, plus a few thesis actions
 * such as `decide-title-approvals`.
 *
 * The feature key is also stored on its menu (`menus.permission`) and on its
 * permissions (`permissions.feature`), so the role form can group them.
 * Group menus only need `r-`.
 */
enum Feature: string
{
    case Dashboards = 'dashboards';

    case Masters = 'masters';
    case Users = 'users';
    case Roles = 'roles';
    case Permissions = 'permissions';
    case Menus = 'menus';
    case Workflows = 'workflows';
    case Sequences = 'sequences';
    case Documents = 'documents';
    case StudyPrograms = 'study-programs';
    case AcademicPeriods = 'academic-periods';
    case Students = 'students';
    case Lecturers = 'lecturers';

    case Systems = 'systems';
    case Syncs = 'syncs';
    case Activities = 'activities';
    case Notifications = 'notifications';

    case ProgramManagements = 'program-managements';
    case TitleApprovals = 'title-approvals';
    case SupervisorAssignments = 'supervisor-assignments';
    case ExaminerAssignments = 'examiner-assignments';
    case Monitorings = 'monitorings';
    case RequirementRules = 'requirement-rules';

    case SeminarDefenses = 'seminar-defenses';
    case ActivityPeriods = 'activity-periods';
    case Registrations = 'registrations';
    case Schedules = 'schedules';
    case Rooms = 'rooms';
    case Rubrics = 'rubrics';
    case ExaminationResults = 'examination-results';

    case Graduations = 'graduations';
    case Yudisiums = 'yudisiums';
    case GraduationDecisions = 'graduation-decisions';

    case LecturerSupervisions = 'lecturer-supervisions';
    case Supervisions = 'supervisions';
    case Conversations = 'conversations';
    case ApprovalRequests = 'approval-requests';

    case LecturerExaminations = 'lecturer-examinations';
    case MySchedules = 'my-schedules';
    case Assessments = 'assessments';

    case Theses = 'theses';
    case Eligibilities = 'eligibilities';
    case TitleSubmissions = 'title-submissions';
    case StudentSupervisions = 'student-supervisions';
    case MyDocuments = 'my-documents';
    case ProposalSeminars = 'proposal-seminars';
    case FinalDefenses = 'final-defenses';
    case Revisions = 'revisions';
    case StudentYudisiums = 'student-yudisiums';

    public const string Read = 'r';

    public const string Create = 'c';

    public const string Update = 'u';

    public const string Delete = 'd';

    /**
     * The actions this feature has a permission for.
     *
     * @return list<string>
     */
    public function actions(): array
    {
        $crud = [self::Read, self::Create, self::Update, self::Delete];

        return match ($this) {
            self::Dashboards, self::Masters, self::Systems, self::ProgramManagements, self::SeminarDefenses,
            self::Graduations, self::LecturerSupervisions, self::Theses, self::Students, self::Activities,
            self::Notifications, self::Monitorings, self::Supervisions, self::Conversations, self::ApprovalRequests,
            self::LecturerExaminations, self::MySchedules, self::Eligibilities, self::StudentSupervisions => [self::Read],
            self::Syncs, self::RequirementRules, self::TitleSubmissions, self::ProposalSeminars, self::FinalDefenses,
            self::Revisions, self::StudentYudisiums => [self::Read, self::Create],
            self::Assessments => [self::Read, self::Create, self::Update],
            self::TitleApprovals => [self::Read, 'decide'],
            self::SupervisorAssignments, self::ExaminerAssignments => [self::Read, 'assign'],
            self::Registrations => [self::Read, 'verify'],
            self::Rubrics => [self::Read, self::Create, self::Delete],
            self::ExaminationResults => [self::Read, 'finalize'],
            default => $crud,
        };
    }

    /**
     * Self-service features of students and lecturers. They only make sense
     * for an account linked to a student or lecturer, so the Administrator
     * bypass does not cover them.
     */
    public function isPersonal(): bool
    {
        return in_array($this, [
            self::Theses, self::Eligibilities, self::TitleSubmissions, self::StudentSupervisions, self::MyDocuments,
            self::ProposalSeminars, self::FinalDefenses, self::Revisions, self::StudentYudisiums,
            self::LecturerSupervisions, self::Supervisions, self::Conversations, self::ApprovalRequests,
            self::LecturerExaminations, self::MySchedules, self::Assessments,
        ], true);
    }

    /**
     * Academic operations of a study program: title approval, assignments,
     * seminars and defenses, and yudisium. They belong to the Kaprodi and
     * Sekprodi, so the Administrator neither receives them by default nor
     * passes them through the bypass (a role can still be granted them in
     * Manajemen Peran).
     */
    public function isProgramOperation(): bool
    {
        return in_array($this, [
            self::ProgramManagements, self::TitleApprovals, self::SupervisorAssignments, self::ExaminerAssignments,
            self::Monitorings, self::RequirementRules,
            self::SeminarDefenses, self::ActivityPeriods, self::Registrations, self::Schedules, self::Rooms,
            self::Rubrics, self::ExaminationResults,
            self::Graduations, self::Yudisiums, self::GraduationDecisions,
        ], true);
    }

    /**
     * The permission name for an action, e.g. `r-users` or `decide-title-approvals`.
     */
    public function permission(string $action = self::Read): string
    {
        return "{$action}-{$this->value}";
    }

    /**
     * Route middleware authorizing the action through Laravel's Gate.
     */
    public function middleware(string $action = self::Read): string
    {
        return 'can:'.$this->permission($action);
    }

    /**
     * The label stored in `permissions.title`, as shown on the role form.
     */
    public static function actionTitle(string $action): string
    {
        return match ($action) {
            self::Read => 'Read',
            self::Create => 'Create',
            self::Update => 'Update',
            self::Delete => 'Delete',
            default => ucfirst($action),
        };
    }

    /**
     * Every permission defined in code, with its feature and title.
     *
     * @return list<array{name: string, feature: string, title: string}>
     */
    public static function catalog(): array
    {
        $permissions = [];

        foreach (self::cases() as $feature) {
            foreach ($feature->actions() as $action) {
                $permissions[] = [
                    'name' => $feature->permission($action),
                    'feature' => $feature->value,
                    'title' => self::actionTitle($action),
                ];
            }
        }

        return $permissions;
    }
}
