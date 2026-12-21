const thesis = {
    status: {
        submitted: 'Waiting for decision',
        revision_requested: 'Revision requested',
        rejected: 'Rejected',
        approved: 'Approved',
    },
    supervisorPosition: 'Supervisor :position',
    submission: {
        formTitle: 'Submit :work titles',
        resubmitTitle: 'Submit revised titles',
        formDescription:
            'Propose up to :count different titles, ordered by preference. The first is required, the others are optional. Your eligibility is checked again when you submit, and the program head will choose one of them.',
        optional: 'optional',
        option: 'Title option :position',
        title: 'Title',
        titlePlaceholder: 'At least 10 characters',
        summary: 'Summary',
        summaryPlaceholder:
            'Background, problem, and planned method (at least 50 characters)',
        submit: 'Submit titles',
        pendingTitle: 'Your titles are being reviewed',
        pendingDescription:
            'You will be able to submit again if the program head requests a revision or rejects it.',
        approvedTitle: 'Your title has been approved',
        approvedOn: 'Approved on :date',
        period: {
            on_track:
                'Supervision period until :deadline, with an extension until :extension (Academic Guidelines Art. 72).',
            extension:
                'The supervision period is over; you are in the extension until :extension. Finish your final defense soon.',
            overdue:
                'The supervision period and extension ended on :extension. The Kaprodi may ask you to change your title.',
        },
        closedTitle: 'Your previous thesis was closed',
        closedDescription:
            'The title ":title" was closed on :date because the supervision period and its extension ran out. Please submit a new title.',
        closedReason: 'Reason from the Kaprodi: :reason',
        supervisorsTitle: 'Supervisors',
        noSupervisors:
            'Supervisors have not been assigned yet. The program head will assign them.',
        historyTitle: 'Submission history',
        submittedOn: 'Submitted :date',
        decisionNotes: 'Program head notes',
        chosen: 'Chosen',
    },
    review: {
        title: 'Title Approval',
        description:
            'Review titles from students in the programs you lead. Notes are required when requesting revisions or rejecting.',
        empty: 'No title submissions with this status.',
        searchPlaceholder: 'Search title, student ID, or name',
        columns: {
            student: 'Student',
            title: 'Proposed titles',
            submittedAt: 'Submitted',
            status: 'Status',
        },
        review: 'Review',
        view: 'View',
        dialogTitle: 'Review title submission',
        eligibilityAtSubmission: 'Eligibility when submitted',
        previousSubmissions: 'Previous submissions',
        proposedTitles: 'Proposed titles',
        chooseTitle: 'Choose the title to approve',
        chosenTitle: 'Chosen title',
        decision: 'Decision',
        decisions: {
            approved: 'Approve',
            revision_requested: 'Request revision',
            rejected: 'Reject',
        },
        notes: 'Notes for the student',
        notesPlaceholder: 'Required when requesting revisions or rejecting',
        submitDecision: 'Save decision',
        decidedBy: 'Decided by :name on :date',
    },
    supervisors: {
        title: 'Supervisor Assignment',
        description:
            'Assign supervisor 1 and 2 for approved titles. Replacing a supervisor keeps the previous assignment on record.',
        empty: 'No approved titles yet.',
        searchPlaceholder: 'Search title, student ID, or name',
        columns: {
            student: 'Student',
            title: 'Title',
            supervisor1: 'Supervisor 1',
            supervisor2: 'Supervisor 2',
        },
        notAssigned: 'Not assigned',
        assign: 'Assign',
        change: 'Change',
        dialogTitle: 'Supervisors for :name',
        selectLecturer: 'Select a lecturer',
        activeCount: ':count active',
        quotaCount: ':count/:max active',
        full: 'reference limit reached',
        quotaHint:
            'Reference limit: :max active supervisions per lecturer. Lecturers above it can still be chosen after confirming.',
        reason: 'Reason for replacement',
        reasonPlaceholder: 'Required when replacing a current supervisor',
        history: 'Previous supervisors',
        historyItem: 'Supervisor :position: :name (until :date) — :reason',
    },
    lecturer: {
        title: 'Supervised Students',
        description:
            'Students you currently supervise. Supervision chats will be available here next.',
        empty: 'You are not supervising any students yet.',
        notLinked:
            'Your account is not linked to lecturer data. Please contact the administrator.',
        searchPlaceholder: 'Search title, student ID, or name',
        columns: {
            student: 'Student',
            title: 'Title',
            role: 'Your role',
            coSupervisor: 'Other supervisor',
            assignedAt: 'Assigned',
        },
    },
};

export default thesis;
