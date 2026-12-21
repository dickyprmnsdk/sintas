<?php

namespace App\Enums;

/**
 * The academic action a requirement rule guards. Each study program keeps a
 * versioned rule per stage; the final defense rule follows Pedoman Akademik
 * Pasal 73 (all credits completed and a minimum GPA) and the yudisium rule
 * Pasal 80 (minimum GPA, no E and at most one D).
 */
enum RequirementStage: string
{
    case TitleSubmission = 'title_submission';
    case FinalDefense = 'final_defense';
    case Yudisium = 'yudisium';
}
