const sync = {
    title: 'SIAKAD Cloud Sync',
    description:
        'Copy study program, lecturer, student, and academic data from SIAKAD Cloud (by SEVIMA). Titles, chats, and thesis history are never overwritten.',
    syncNow: 'Sync now',
    inProgress: 'A sync is in progress. This page refreshes automatically.',
    empty: 'No sync has been run yet.',
    system: 'System',
    columns: {
        startedAt: 'Time',
        status: 'Status',
        triggeredBy: 'Triggered by',
        summary: 'Summary',
        failures: 'Failures',
    },
    status: {
        queued: 'Queued',
        running: 'Running',
        succeeded: 'Succeeded',
        partially_failed: 'Partially failed',
        failed: 'Failed',
    },
    summary: ':students students, :lecturers lecturers, :accounts new accounts',
    viewDetails: 'Details',
    detailsTitle: 'Sync #:id details',
    duration: 'Duration: :seconds s',
    stats: {
        study_programs: 'Study programs',
        lecturers: 'Lecturers',
        students: 'Students',
        accounts: 'Accounts',
        academic_snapshots: 'Academic data',
        created: 'new',
        updated: 'updated',
        linked: 'linked',
        unchanged: 'unchanged',
    },
    noFailures: 'No records failed.',
    errorMessage: 'Error',
    failures: {
        unknownStudyProgram: ':record: study program code :code was not found.',
        unknownStudent: 'Academic data for :record has no matching student.',
        missingEmail: ':record: no email address, so no account was created.',
        emailTaken: ':record: email :email is already used by another account.',
        accountAlreadyLinked:
            ':record: the account with this username is already linked to someone else.',
        recordError: ':record: :error',
    },
};

export default sync;
