const requirements = {
    title: 'Requirement Rules',
    description:
        'Requirements students must meet before submitting a title and before registering for the final defense. Every change is saved as a new version; earlier versions are kept.',
    empty: 'You are not assigned to any study program yet.',
    stages: {
        title_submission: 'Title submission',
        final_defense: 'Final defense registration',
        yudisium: 'Yudisium registration',
    },
    stageHints: {
        title_submission: 'Checked when a student submits title proposals.',
        final_defense:
            'Academic Guidelines Art. 73: all credits completed and the minimum GPA.',
        yudisium:
            'Academic Guidelines Art. 80: minimum GPA, no E grades, and a maximum number of D grades.',
    },
    noRule: {
        title_submission:
            'Not set yet. Students of this program cannot be verified.',
        final_defense:
            'Not set yet. Defense registration only checks the seminar and supervisor approvals.',
        yudisium:
            'Not set yet. Yudisium registration only checks the completed final defense.',
    },
    version: 'Version :version',
    updatedBy: 'Set by :name on :date',
    updatedOn: 'Set on :date',
    setRule: 'Set rule',
    editRule: 'Change rule',
    editTitle: 'Rule for :stage: :program',
    editDescription:
        'Saving creates version :version. Leave a minimum empty if it is not required.',
    fields: {
        minGpa: 'Minimum GPA',
        minCredits: 'Minimum credits earned',
        minCreditsHint:
            'Minimum study load of this level: :value credits (Art. 11).',
        financial: 'Financial obligations must be cleared',
        active: 'Academic status must be active',
        maxDataAge: 'Maximum data age (days)',
        maxDataAgeHint:
            'Older SIAKAD Cloud data marks students as "needs refreshing" instead of rejecting them.',
        maxDGrades: 'Maximum D grades',
        maxEGrades: 'Maximum E grades',
    },
    summary: {
        minGpa: 'GPA ≥ :value',
        minCredits: 'Credits ≥ :value',
        financial: 'Cleared finances',
        active: 'Active status',
        maxDataAge: 'Data ≤ :value days old',
        notRequired: 'not required',
        maxDGrades: 'D grades ≤ :value',
        maxEGrades: 'E grades ≤ :value',
    },
};

export default requirements;
