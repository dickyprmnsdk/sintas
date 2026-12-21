const master = {
    status: {
        active: 'Active',
        inactive: 'Inactive',
    },
    documents: {
        title: 'Document Management',
        description:
            'Kinds of documents students hand in, such as transcripts or library clearance.',
        searchPlaceholder: 'Type to search, then press Enter',
        empty: 'No document types yet.',
        itemLabel: 'document types',
        columns: {
            name: 'Name',
            description: 'Description',
            status: 'Status',
        },
        createTitle: 'Add document type',
        editTitle: 'Edit document type',
        formDescription: 'Inactive document types are hidden from new forms.',
        fields: {
            name: 'Name',
            namePlaceholder: 'e.g. Transcript',
            description: 'Description',
            status: 'Status',
        },
        deleteTitle: 'Delete the document type :name?',
        deleteDescription: 'This cannot be undone.',
    },
    workflows: {
        title: 'Workflow Management',
        description:
            'Multi-step approval flows. Each step needs one approver ("any") or every approver ("all") before moving on.',
        searchPlaceholder: 'Type to search, then press Enter',
        empty: 'No workflows yet.',
        itemLabel: 'workflows',
        columns: {
            name: 'Name',
            subject: 'Applies To',
            steps: 'Steps',
            status: 'Status',
        },
        stepsCount: ':count steps',
        subjects: {
            'title-submission': 'Title submission',
        },
        approvalTypes: {
            any: 'Any one approver',
            all: 'All approvers',
        },
        createTitle: 'Add workflow',
        editTitle: 'Edit workflow: :name',
        breadcrumbCreate: 'Add New',
        breadcrumbEdit: 'Edit',
        inUse: 'This workflow already has approvals: only its name and status can change.',
        fields: {
            name: 'Name',
            namePlaceholder: 'e.g. Seminar registration verification',
            subject: 'Applies to',
            status: 'Status',
            steps: 'Steps',
            stepName: 'Step name',
            approvalType: 'Approval',
            approvers: 'Approvers',
            searchApprovers: 'Search name or email',
            noApprovers: 'No users match.',
        },
        addStep: 'Add step',
        removeStep: 'Remove step',
        step: 'Step :order',
        deleteTitle: 'Delete the workflow :name?',
        deleteDescription: 'Its steps are deleted too.',
    },
    sequences: {
        title: 'Numbering Sequences',
        description:
            'Automatic document numbers. The format may use {prefix}, {year}, {month}, {roman_month}, and {seq}.',
        searchPlaceholder: 'Type to search, then press Enter',
        empty: 'No numbering sequences yet.',
        itemLabel: 'numbering sequences',
        columns: {
            module: 'Module',
            format: 'Format',
            next: 'Next Number',
            reset: 'Reset',
        },
        resetTypes: {
            none: 'Never',
            yearly: 'Every year',
            monthly: 'Every month',
        },
        createTitle: 'Add numbering sequence',
        editTitle: 'Edit numbering sequence',
        formDescription:
            'Example: format {prefix}/{year}/{roman_month}/{seq} with prefix SK gives SK/2026/XI/001.',
        fields: {
            module: 'Module',
            modulePlaceholder: 'e.g. supervisor_decree',
            prefix: 'Prefix',
            format: 'Format',
            nextNumber: 'Next number',
            increment: 'Increment',
            padding: 'Digits',
            reset: 'Reset counter',
        },
        deleteTitle: 'Delete the sequence :name?',
        deleteDescription:
            'Numbers already issued are kept, but this module can no longer take new ones.',
    },
};

export default master;
