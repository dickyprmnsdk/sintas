<?php

namespace App\Enums;

/**
 * Where a thesis stands against the supervision period of Pedoman Akademik
 * Pasal 72: two semesters from title approval, then a two-month extension,
 * after which the student must change the title.
 */
enum SupervisionPeriodStatus: string
{
    case OnTrack = 'on_track';
    case Extension = 'extension';
    case Overdue = 'overdue';
}
