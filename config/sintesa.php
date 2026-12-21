<?php

use App\Models\TitleSubmission;

return [

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Limits for drafts and chat attachments. Files are stored on the private
    | "local" disk and only served through authorized download routes. The
    | final production policy (size, types, malware scanning) is set by the
    | campus (PLANNING.md section 11).
    |
    */

    'uploads' => [
        'max_kilobytes' => (int) env('SINTESA_UPLOAD_MAX_KB', 20480),
        'draft_extensions' => ['pdf', 'doc', 'docx'],
        'attachment_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        'presentation_extensions' => ['ppt', 'pptx', 'pdf'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Supervision chat
    |--------------------------------------------------------------------------
    */

    'chat' => [
        /* Number of most recent messages loaded when a conversation opens. */
        'message_limit' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Title submission
    |--------------------------------------------------------------------------
    |
    | A student proposes up to this many alternative titles at once (only the
    | first is mandatory); the Kaprodi approves one of them.
    |
    */

    'title_submission' => [
        'options' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Workflow subjects
    |--------------------------------------------------------------------------
    |
    | Records Manajemen Langkah can attach an approval flow to, by alias. URLs
    | and forms only ever carry the alias, never a class name.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Display time zone
    |--------------------------------------------------------------------------
    |
    | Times are stored in UTC; server-written messages (such as schedule
    | clashes) show them in the campus time zone.
    |
    */

    'display_timezone' => env('SINTESA_DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    /*
    | Supervision period (Pedoman Akademik Pasal 72): two semesters from the
    | title approval, then an extension, after which the Kaprodi asks the
    | student to change the title.
    */

    'supervision_period' => [
        'months' => (int) env('SINTESA_SUPERVISION_MONTHS', 12),
        'extension_months' => (int) env('SINTESA_SUPERVISION_EXTENSION_MONTHS', 2),
    ],

    /*
    | A seminar or defense is announced at least this many days ahead
    | (SOP-35/37): a schedule cannot be set or published closer than that.
    */

    'schedule_notice_days' => (int) env('SINTESA_SCHEDULE_NOTICE_DAYS', 3),

    /*
    | Reference workload per lecturer. Exceeding it is allowed: the Kaprodi
    | sees a warning and confirms, and the audit log records it. 0 switches
    | the warning off. Examinations count per active semester (SOP-36);
    | supervisions count while they are active.
    */

    'examiner_quota_per_semester' => (int) env('SINTESA_EXAMINER_QUOTA', 10),

    'supervisor_quota' => (int) env('SINTESA_SUPERVISOR_QUOTA', 10),

    /*
    | Module in Manajemen Nomor Urut that numbers graduation decrees.
    */

    'graduation_sequence' => env('SINTESA_GRADUATION_SEQUENCE', 'sk_yudisium'),

    /*
    | Modules that number the decrees appointing supervisors and examiners.
    | Without the module the appointment still goes ahead, unnumbered.
    */

    'supervisor_decree_sequence' => env('SINTESA_SUPERVISOR_DECREE_SEQUENCE', 'sk_pembimbing'),
    'examiner_decree_sequence' => env('SINTESA_EXAMINER_DECREE_SEQUENCE', 'sk_penguji'),

    'workflow_subjects' => [
        'title-submission' => TitleSubmission::class,
    ],

];
