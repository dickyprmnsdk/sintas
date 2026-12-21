const dashboard = {
    greeting: {
        morning: 'Good morning, :name',
        afternoon: 'Good afternoon, :name',
        evening: 'Good evening, :name',
        night: 'Good night, :name',
    },
    description:
        'Quick actions for everything you can do, and what needs your attention now.',
    quickActions: 'Quick actions',
    noActions: 'No menu is available for your account yet.',
    eligibilityTitle: 'Title submission eligibility',
    eligibilityDetails: 'Show details',
    eligibilityHide: 'Hide details',
    cards: {
        titlesPending: 'Titles awaiting decision',
        withoutSupervisors: 'Approved titles without supervisors',
        withoutExaminers: 'Seminars/defenses without examiners',
        overdueSupervision: 'Supervision period overdue',
        decreesUnpublished: 'Graduation decrees not published',
        registrationsPending: 'Registrations to verify',
        unscheduled: 'Verified, not scheduled',
        schedulesUnpublished: 'Schedules not published',
        resultsPending: 'Results to record',
        awaitingDecree: 'Yudisium awaiting decree',
        supervisedStudents: 'Supervised students',
        draftsToReview: 'Drafts to review',
        unreadMessages: 'Unread messages',
        upcomingSchedules: 'Seminars/defenses in 7 days',
        stage: 'Current stage',
        supervisionDeadline: 'Supervision period until',
    },
    stages: {
        no_title: 'Submit a title',
        title_pending: 'Title under review',
        supervision: 'Supervision',
        final_defense: 'Toward final defense',
        revision: 'Post-defense revision',
        yudisium: 'Yudisium',
        graduated: 'Graduated',
    },
};

export default dashboard;
