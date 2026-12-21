const supervision = {
    title: {
        student: 'Supervision',
        lecturer: 'Conversations',
    },
    description: {
        student:
            'Chat separately with supervisor 1 and supervisor 2, send drafts, and follow approvals.',
        lecturer:
            'Supervision chats with the students you currently supervise.',
    },
    noThesis:
        'Supervision opens once your title is approved and your supervisors are assigned.',
    noConversations: 'You have no supervision conversations yet.',
    selectConversation: 'Select a conversation.',
    ended: 'Previous supervisor · read only',
    readOnly:
        'This supervisor has been replaced. You can still read the history, but no new messages can be sent.',
    chat: {
        placeholder: 'Write a message…',
        send: 'Send',
        attach: 'Attach file',
        reply: 'Reply',
        deleteMessage: 'Delete message',
        thisMessage: 'this message',
        deleteWithAttachment: 'Its attached file is deleted too.',
        replyingTo: 'Replying to :name',
        cancelReply: 'Cancel reply',
        empty: 'No messages yet. Start the conversation.',
        you: 'You',
        attachmentHint: ':types, max :size MB',
        formalNote:
            'Typing "ACC" in the chat does not approve anything; supervisors use the formal approval button.',
    },
    format: {
        bold: 'Bold',
        italic: 'Italic',
        strike: 'Strikethrough',
        code: 'Code',
        bullet: 'Bulleted list',
        numbered: 'Numbered list',
        hint: '*bold* _italic_ ~strike~ `code`',
    },
    events: {
        draft: 'Uploaded a draft',
        review: {
            approved: 'Draft approved',
            revision_requested: 'Revision requested',
        },
        approval: 'Approval given for :stage',
    },
    stages: {
        proposal: 'Proposal',
        thesis: 'Full manuscript',
        revision: 'Revision',
    },
    approvalStages: {
        proposal_seminar: 'Proposal seminar',
        final_defense: 'Final defense',
        revision: 'Revision',
    },
    draft: {
        presentation: 'Presentation slides (PPT)',
        delete: 'Delete draft',
        deleteDetails:
            'The draft is withdrawn from the chat and My Documents, and its file is deleted. Other draft version numbers stay the same.',
        upload: 'Send draft',
        dialogTitle: 'Send a draft',
        dialogDescription:
            'The draft is visible to both supervisors. Uploading the same stage and topic again creates a new version.',
        stage: 'Stage',
        topic: 'Chapter or topic',
        topicPlaceholder: 'Example: Chapter 2 – Literature Review',
        file: 'Draft file',
        notes: 'Notes for the supervisor',
        submit: 'Send draft',
        label: ':stage · :topic · v:version',
        download: 'Download',
        notReviewed: 'Not reviewed yet',
        reviewStatus: {
            approved: 'Approved',
            revision_requested: 'Needs revision',
        },
    },
    review: {
        approve: 'Approve draft',
        requestRevision: 'Request revision',
        dialogTitle: 'Review :draft',
        notes: 'Notes for the student',
        notesPlaceholder: 'Required when requesting revisions',
        submit: 'Save review',
    },
    approval: {
        button: 'Give approval',
        dialogTitle: 'Formal stage approval',
        dialogDescription:
            'The stage is complete only when both supervisors approve the same draft version. A new approval replaces your previous one for the same stage.',
        stage: 'Stage',
        draft: 'Approved draft version',
        selectDraft: 'Select a draft version',
        notes: 'Notes',
        submit: 'Give approval',
        noDrafts: 'There is no draft to approve yet.',
    },
    panel: {
        show: 'Show approval status and draft history',
        hide: 'Hide approval status and draft history',
        approvalsTitle: 'Approval status',
        complete: 'Complete',
        incomplete: 'Incomplete',
        differentVersions:
            'The two approvals refer to different draft versions.',
        approved: 'Approved',
        pending: 'Not yet',
        draftsTitle: 'Draft history',
        noDrafts: 'No drafts uploaded yet.',
        supervisor: 'Supervisor :position',
        locked: 'Locked',
        lockedReason: {
            final_defense:
                'Final defense approval opens once the proposal seminar is passed.',
        },
    },
};

export default supervision;
