<?php

namespace App\Enums;

/**
 * Outcome of an eligibility check (PLANNING.md section 4.3). Missing or
 * stale data is never treated as proof that a student fails a requirement.
 */
enum EligibilityStatus: string
{
    /** Data is complete, fresh, and every rule passes. */
    case Eligible = 'eligible';

    /** At least one requirement is proven not met. */
    case NotEligible = 'not_eligible';

    /** Data, mapping, or the rule itself is missing. */
    case Unverified = 'unverified';

    /** Data is older than the rule's freshness limit. */
    case NeedsRefresh = 'needs_refresh';
}
