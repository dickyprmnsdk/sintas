<?php

namespace Database\Seeders;

use App\Enums\Feature;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * The default sidebar: [tag, title (id), title (en), route name, icon, feature, children].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string|null, 4: string, 5: Feature, 6?: list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: Feature}>}>
     */
    private array $menus = [
        ['dashboard', 'Beranda', 'Dashboard', 'dashboard', 'LayoutGrid', Feature::Dashboards],
        ['master', 'Data Master', 'Master Data', null, 'Database', Feature::Masters, [
            ['users', 'Manajemen Pengguna', 'User Management', 'admin.users.index', 'Users', Feature::Users],
            ['roles', 'Manajemen Peran', 'Role Management', 'admin.roles.index', 'ShieldCheck', Feature::Roles],
            ['permissions', 'Manajemen Akses', 'Permission Management', 'admin.permissions.index', 'KeyRound', Feature::Permissions],
            ['menus', 'Manajemen Menu', 'Menu Management', 'admin.menus.index', 'ListTree', Feature::Menus],
            ['workflows', 'Manajemen Langkah', 'Workflow Management', 'admin.workflows.index', 'Workflow', Feature::Workflows],
            ['sequences', 'Manajemen Nomor Urut', 'Numbering Sequences', 'admin.sequences.index', 'ListOrdered', Feature::Sequences],
            ['documents', 'Manajemen Dokumen', 'Document Management', 'admin.documents.index', 'FileText', Feature::Documents],
            ['study-programs', 'Manajemen Program Studi', 'Study Programs', 'admin.study-programs.index', 'Building2', Feature::StudyPrograms],
            ['academic-periods', 'Periode Akademik', 'Academic Periods', 'admin.academic-periods.index', 'CalendarRange', Feature::AcademicPeriods],
            ['students', 'Data Mahasiswa', 'Students', 'admin.students.index', 'GraduationCap', Feature::Students],
            ['lecturers', 'Data Dosen', 'Lecturers', 'admin.lecturers.index', 'UserRound', Feature::Lecturers],
        ]],
        ['system', 'Sistem', 'System', null, 'ServerCog', Feature::Systems, [
            ['sync', 'Sinkronisasi SIAKAD Cloud', 'SIAKAD Cloud Sync', 'admin.sync.index', 'RefreshCw', Feature::Syncs],
            ['activities', 'Log Aktivitas', 'Activity Log', 'admin.audit-logs.index', 'History', Feature::Activities],
        ]],
        ['program-management', 'Pengelolaan Prodi', 'Program Management', null, 'Building', Feature::ProgramManagements, [
            ['title-approvals', 'Persetujuan Judul', 'Title Approval', 'prodi.title-submissions.index', 'FileCheck', Feature::TitleApprovals],
            ['supervisor-assignments', 'Penetapan Pembimbing', 'Supervisor Assignment', 'prodi.supervisor-assignments.index', 'UserCheck', Feature::SupervisorAssignments],
            ['examiner-assignments', 'Penetapan Penguji', 'Examiner Assignment', 'prodi.examiner-assignments.index', 'UserCog', Feature::ExaminerAssignments],
            ['monitoring', 'Monitoring Progres', 'Progress Monitoring', 'prodi.monitoring.index', 'ChartLine', Feature::Monitorings],
            ['requirement-rules', 'Aturan Persyaratan', 'Requirement Rules', 'prodi.requirement-rules.index', 'ListChecks', Feature::RequirementRules],
        ]],
        ['seminar-defense', 'Seminar & Sidang', 'Seminars & Defenses', null, 'Presentation', Feature::SeminarDefenses, [
            ['activity-periods', 'Periode Seminar/Sidang', 'Seminar/Defense Periods', 'prodi.activity-periods.index', 'CalendarDays', Feature::ActivityPeriods],
            ['registrations', 'Verifikasi Pendaftaran', 'Registration Verification', 'prodi.registrations.index', 'ClipboardCheck', Feature::Registrations],
            ['schedules', 'Jadwal', 'Schedules', 'prodi.schedules.index', 'CalendarClock', Feature::Schedules],
            ['rooms', 'Ruangan', 'Rooms', 'prodi.rooms.index', 'DoorOpen', Feature::Rooms],
            ['rubrics', 'Rubrik Penilaian', 'Assessment Rubrics', 'prodi.rubrics.index', 'ListChecks', Feature::Rubrics],
            ['examination-results', 'Hasil Seminar/Sidang', 'Seminar/Defense Results', 'prodi.examination-results.index', 'Award', Feature::ExaminationResults],
        ]],
        ['graduation', 'Yudisium', 'Graduation', null, 'Award', Feature::Graduations, [
            ['yudisium', 'Pengelolaan Yudisium', 'Yudisium Management', 'prodi.yudisium.index', 'Award', Feature::Yudisiums],
            ['graduation-decisions', 'SK Kelulusan', 'Graduation Decisions', 'prodi.graduation-decisions.index', 'ScrollText', Feature::GraduationDecisions],
        ]],
        ['lecturer-supervision', 'Bimbingan Dosen', 'Lecturer Supervision', null, 'MessagesSquare', Feature::LecturerSupervisions, [
            ['supervisions', 'Mahasiswa Bimbingan', 'Supervised Students', 'dosen.supervisions.index', 'Users', Feature::Supervisions],
            ['conversations', 'Chat Bimbingan', 'Supervision Chat', 'dosen.conversations.index', 'MessageSquare', Feature::Conversations],
            ['approval-requests', 'Permintaan ACC', 'Approval Requests', 'dosen.approval-requests.index', 'BadgeCheck', Feature::ApprovalRequests],
        ]],
        /* Examining seminars and defenses is a separate duty from supervising. */
        ['lecturer-examination', 'Pengujian Dosen', 'Lecturer Examinations', null, 'ClipboardCheck', Feature::LecturerExaminations, [
            ['my-schedules', 'Jadwal Saya', 'My Schedule', 'dosen.schedules.index', 'CalendarClock', Feature::MySchedules],
            ['assessments', 'Penilaian', 'Assessments', 'dosen.assessments.index', 'ClipboardList', Feature::Assessments],
        ]],
        /* Students have few pages, so they sit directly in the sidebar. */
        ['eligibility', 'Kelayakan', 'Eligibility', 'mahasiswa.eligibility.show', 'ListChecks', Feature::Eligibilities],
        ['title-submission', 'Pengajuan Judul', 'Title Submission', 'mahasiswa.title.show', 'FilePen', Feature::TitleSubmissions],
        ['student-supervision', 'Bimbingan', 'Supervision', 'mahasiswa.supervision.show', 'MessagesSquare', Feature::StudentSupervisions],
        ['my-documents', 'Dokumen Saya', 'My Documents', 'mahasiswa.documents.index', 'FolderOpen', Feature::MyDocuments],
        ['proposal-seminar', 'Seminar Proposal', 'Proposal Seminar', 'mahasiswa.proposal-seminar.show', 'Presentation', Feature::ProposalSeminars],
        ['final-defense', 'Sidang Akhir', 'Final Defense', 'mahasiswa.final-defense.show', 'GraduationCap', Feature::FinalDefenses],
        ['revision', 'Revisi', 'Revision', 'mahasiswa.revision.show', 'FileDiff', Feature::Revisions],
        ['student-yudisium', 'Pendaftaran Yudisium', 'Yudisium Registration', 'mahasiswa.yudisium.show', 'Award', Feature::StudentYudisiums],
    ];

    /**
     * The student's eligibility lives on the dashboard, so its own menu
     * starts switched off (Manajemen Menu can turn it on).
     *
     * @var list<string>
     */
    private array $disabledByDefault = ['eligibility'];

    /**
     * Create the default menus. Existing menus are left untouched so changes
     * made in Manajemen Menu survive a re-seed.
     */
    public function run(): void
    {
        foreach ($this->menus as $order => $menu) {
            $parent = $this->firstOrCreate($menu, null, $order + 1);

            foreach ($menu[6] ?? [] as $childOrder => $child) {
                $this->firstOrCreate($child, $parent->id, $childOrder + 1);
            }
        }
    }

    /**
     * @param  array{0: string, 1: string, 2: string, 3: string|null, 4: string, 5: Feature}  $menu
     */
    private function firstOrCreate(array $menu, ?int $parentId, int $sortOrder): Menu
    {
        return Menu::query()->firstOrCreate(['tag' => $menu[0]], [
            'parent_id' => $parentId,
            'title' => $menu[1],
            'title_en' => $menu[2],
            'url' => $menu[3],
            'icon' => $menu[4],
            'permission' => $menu[5]->value,
            'is_enabled' => ! in_array($menu[0], $this->disabledByDefault, true),
            'sort_order' => $sortOrder,
        ]);
    }
}
