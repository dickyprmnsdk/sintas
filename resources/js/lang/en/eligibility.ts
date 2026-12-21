const eligibility = {
    title: 'SIAKAD Eligibility',
    description:
        'Requirements to submit a :work title, checked against your latest SIAKAD Cloud data.',
    student: ':nim · :program',
    status: {
        eligible: 'Eligible',
        not_eligible: 'Not eligible',
        unverified: 'Cannot be verified yet',
        needs_refresh: 'Data needs refreshing',
    },
    statusDescription: {
        eligible: 'You meet every requirement and can submit a title.',
        not_eligible:
            'Some requirements are not met yet. Title submission stays locked until they are.',
        unverified:
            'Your eligibility cannot be confirmed yet. This is not a rejection.',
        needs_refresh:
            'Your academic data is older than allowed. Wait for the next SIAKAD Cloud sync.',
    },
    reasons: {
        no_student:
            'Your account is not linked to student data yet. Please contact the administrator.',
        no_rule:
            'Your study program has not set the requirements yet. Please contact the program secretary.',
        no_data:
            'No academic data has been received from SIAKAD Cloud for you yet.',
        stale_data:
            'The last data is from :date; it may be at most :days days old.',
        missing_values:
            'Some values are not available from SIAKAD Cloud, so they cannot be checked.',
        requirements_not_met: 'See the items marked not met below.',
    },
    requirements: {
        gpa: 'GPA',
        credits: 'Credits earned',
        financial: 'Financial obligations',
        d_grades: 'D grades',
        e_grades: 'E grades',
        academic_status: 'Academic status',
    },
    itemStatus: {
        passed: 'Met',
        failed: 'Not met',
        unknown: 'No data',
    },
    actualRequired: 'Yours: :actual · Required: :required',
    maximum: 'at most :value',
    minimum: 'at least :value',
    values: {
        cleared: 'cleared',
        outstanding: 'outstanding',
        aktif: 'active',
        cuti: 'on leave',
        none: '–',
    },
    meta: 'Data from :date · Period :period · Rule version :version',
    titleSubmission: {
        title: 'Title Submission',
        lockedTitle: 'Title submission is locked',
        lockedDescription:
            'You can submit a title once your SIAKAD eligibility shows "Eligible".',
        viewEligibility: 'View eligibility details',
        openTitle: 'You can submit a title',
        openDescription:
            'The title submission form will be available in the next development phase.',
    },
};

export default eligibility;
