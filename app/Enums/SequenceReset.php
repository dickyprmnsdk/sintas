<?php

namespace App\Enums;

/**
 * When a numbering sequence starts again from 1.
 */
enum SequenceReset: string
{
    case None = 'none';
    case Yearly = 'yearly';
    case Monthly = 'monthly';
}
