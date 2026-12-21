export type EligibilityStatus =
    | 'eligible'
    | 'not_eligible'
    | 'unverified'
    | 'needs_refresh';

export type EligibilityReason =
    | 'no_student'
    | 'no_rule'
    | 'no_data'
    | 'stale_data'
    | 'missing_values'
    | 'requirements_not_met';

export type EligibilityItem = {
    requirement:
        | 'gpa'
        | 'credits'
        | 'd_grades'
        | 'e_grades'
        | 'financial'
        | 'academic_status';
    status: 'passed' | 'failed' | 'unknown';
    actual: string | number | null;
    required: string | number | null;
};

export type Eligibility = {
    status: EligibilityStatus;
    reason: EligibilityReason | null;
    items: EligibilityItem[];
    rule: { version: number; max_data_age_days: number } | null;
    snapshot: { synced_at: string; academic_period_code: string | null } | null;
};
