<?php

namespace App\Models;

use App\Enums\SequenceReset;
use Carbon\CarbonInterface;
use Database\Factories\NumberingSequenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A document number generator. `format` may use {prefix}, {year}, {month},
 * {roman_month}, and {seq} (zero-padded to `padding` digits).
 *
 * @property int $id
 * @property string $module
 * @property string $prefix
 * @property string $format
 * @property int $next_number
 * @property int $increment
 * @property int $padding
 * @property SequenceReset $reset_type
 * @property int|null $year
 * @property int|null $month
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['module', 'prefix', 'format', 'next_number', 'increment', 'padding', 'reset_type', 'year', 'month'])]
class NumberingSequence extends Model
{
    /** @use HasFactory<NumberingSequenceFactory> */
    use HasFactory;

    private const array ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reset_type' => SequenceReset::class,
            'next_number' => 'integer',
            'increment' => 'integer',
            'padding' => 'integer',
            'year' => 'integer',
            'month' => 'integer',
        ];
    }

    /**
     * The text of a given number on a given date.
     */
    public function render(int $number, CarbonInterface $date): string
    {
        return strtr($this->format, [
            '{prefix}' => $this->prefix,
            '{year}' => (string) $date->year,
            '{month}' => str_pad((string) $date->month, 2, '0', STR_PAD_LEFT),
            '{roman_month}' => self::ROMAN_MONTHS[$date->month - 1],
            '{seq}' => str_pad((string) $number, $this->padding, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * The number the next take() would return on this date, without using it.
     */
    public function preview(CarbonInterface $date): string
    {
        return $this->render($this->shouldReset($date) ? 1 : $this->next_number, $date);
    }

    /**
     * Whether the counter starts again at 1 on this date.
     */
    public function shouldReset(CarbonInterface $date): bool
    {
        return match ($this->reset_type) {
            SequenceReset::None => false,
            SequenceReset::Yearly => $this->year !== null && $this->year !== $date->year,
            SequenceReset::Monthly => $this->year !== null && ($this->year !== $date->year || $this->month !== $date->month),
        };
    }
}
