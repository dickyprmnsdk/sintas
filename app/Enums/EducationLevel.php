<?php

namespace App\Enums;

/**
 * Degree level of a study program. SINTASI covers D3 Keuangan dan Perbankan
 * and S1 Manajemen only.
 *
 * D3 goes straight from supervision to the final defense; S1 includes a
 * proposal seminar first.
 */
enum EducationLevel: string
{
    case D3 = 'D3';
    case S1 = 'S1';

    /**
     * The final work of this level: Laporan Tugas Akhir (D3) or Skripsi (S1),
     * per Pedoman Akademik Pasal 72.
     */
    public function workTitle(): string
    {
        return __("work.{$this->value}");
    }

    /**
     * Minimum study load to graduate, per Pedoman Akademik Pasal 11. Used as
     * the suggested "all credits completed" figure of the final defense rule.
     */
    public function graduationCredits(): int
    {
        return match ($this) {
            self::D3 => 108,
            self::S1 => 144,
        };
    }

    public function requiresProposalSeminar(): bool
    {
        return $this === self::S1;
    }
}
