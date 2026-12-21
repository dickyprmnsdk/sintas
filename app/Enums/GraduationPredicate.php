<?php

namespace App\Enums;

/**
 * Predikat kelulusan per Pedoman Akademik Pasal 81, shared by D3 and S1:
 * Memuaskan 2,76–3,00 · Sangat Memuaskan 3,01–3,50 · Dengan Pujian 3,51–4,00.
 */
enum GraduationPredicate: string
{
    case Satisfactory = 'satisfactory';
    case VerySatisfactory = 'very_satisfactory';
    case CumLaude = 'cum_laude';

    /**
     * The predicate earned with this GPA, or null when the GPA is unknown or
     * below every range.
     */
    public static function for(?float $gpa): ?self
    {
        if ($gpa === null) {
            return null;
        }

        $gpa = round($gpa, 2);

        return match (true) {
            $gpa >= 3.51 => self::CumLaude,
            $gpa >= 3.01 => self::VerySatisfactory,
            $gpa >= 2.76 => self::Satisfactory,
            default => null,
        };
    }
}
