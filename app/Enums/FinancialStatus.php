<?php

namespace App\Enums;

/**
 * The financial-obligation indicator agreed with the campus; transaction
 * details are deliberately not copied from SEVIMA.
 */
enum FinancialStatus: string
{
    case Cleared = 'cleared';
    case Outstanding = 'outstanding';
}
