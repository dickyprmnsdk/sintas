const notifications = {
    title: 'Notifications',
    description: 'Updates about titles, supervisors, and other activity.',
    searchPlaceholder: 'Type to search, then press Enter',
    empty: 'No notifications yet.',
    markAllRead: 'Mark all as read',
    newCount: ':count new',
    allRead: 'You are all caught up.',
    viewAll: 'View all notifications',
    unread: 'New',
    itemLabel: 'notifications',
    columns: {
        message: 'Message',
        time: 'Time',
    },
    messages: {
        titleSubmitted: ':student submitted title options for approval.',
        titleDecided: {
            approved: 'Your title was approved: :title',
            revision_requested:
                'The program head asked you to revise your titles.',
            rejected: 'Your proposed titles were rejected.',
        },
        titleChangeRequired:
            'Your supervision period is over. The Kaprodi asks you to submit a new title to replace ":title".',
        supervisorAssigned: ':lecturer is now your supervisor :position.',
        registrationSubmitted: ':student registered for :period.',
        registrationDecided: {
            verified: 'Your registration for :period was verified.',
            revision_requested: 'Please fix your registration for :period.',
            rejected: 'Your registration for :period was rejected.',
        },
        examinationFinalized: {
            passed: 'Your result is out: passed.',
            passed_with_revision: 'Your result is out: passed with revision.',
            failed: 'Your result is out: not passed.',
        },
        graduationPublished: 'Congratulations! You graduated (decree :decree).',
        revisionCompleted:
            'Both supervisors approved your revision. Yudisium registration is open to you.',
        examinerAssigned:
            'You are examiner :position of the final defense for :student.',
        seminarExaminerAssigned:
            'You are examiner :position of the proposal seminar for :student.',
        schedulePublished: 'Schedule set: :student on :date at :place.',
        assessmentsComplete:
            'Every panel member has scored :student. Please declare the outcome.',
        scheduleChanged: 'Schedule changed: :student on :date at :place.',
        supervisionAssigned: 'You are now supervisor :position for :student.',
    },
};

export default notifications;
