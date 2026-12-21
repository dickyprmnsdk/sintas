const progress = {
    supervisorPosition: 'Supervisor :position',
    approvalRequests: {
        title: 'Approval Requests',
        description:
            'The newest draft of each document from your supervised students that you have not reviewed yet. Open the chat to approve it or ask for a revision.',
        searchPlaceholder: 'Search student, student ID, file, or topic',
        empty: 'No drafts are waiting for your review.',
        notLinked:
            'Your account is not linked to lecturer data. Please contact the administrator.',
        columns: {
            student: 'Student',
            draft: 'Draft',
            uploadedAt: 'Uploaded',
            role: 'Your role',
        },
        review: 'Review',
    },
    documents: {
        title: 'My Documents',
        description:
            'Every draft you sent in supervision, newest first, with each supervisor’s review. Drafts are kept as history.',
        searchPlaceholder: 'Search file or topic',
        empty: 'You have not sent any drafts yet.',
        noThesis:
            'Your documents appear here once your title is approved and you send drafts in supervision.',
        columns: {
            draft: 'Draft',
            file: 'File',
            uploadedAt: 'Uploaded',
            reviews: 'Reviews',
        },
        download: 'Download',
    },
    monitoring: {
        title: 'Progress Monitoring',
        description:
            'Supervision activity per student in your programs: last chat activity, drafts waiting for review, and formal approvals. Chat contents are not shown.',
        searchPlaceholder: 'Search student, student ID, or title',
        empty: 'No supervised students yet.',
        columns: {
            student: 'Student',
            title: 'Title',
            supervisors: 'Supervisors',
            approvals: 'Approvals',
            period: 'Supervision period',
        },
        period: {
            on_track: 'On track',
            extension: 'In extension',
            overdue: 'Overdue',
            until: 'Until :date',
            extensionUntil: 'Extension until :date',
        },
        titleChange: {
            open: 'Change title',
            title: 'Change title: :name',
            description:
                'The 2-semester supervision period and its 2-month extension are over (Academic Guidelines Art. 72). This thesis is closed, its supervisors and examiners are ended, and its history is kept. The student then submits a new title and supervisors are assigned again.',
            reason: 'Reason',
            reasonPlaceholder:
                'For example: the period and extension ended without a defense.',
            submit: 'Close and ask for a new title',
        },
        lastActivity: 'Last chat: :time',
        noActivity: 'No chat yet',
        pendingReviews: ':count drafts to review',
        noPendingReviews: 'Nothing to review',
        approvedCount: ':count/2',
        noSupervisors: 'Not assigned',
    },
};

export default progress;
