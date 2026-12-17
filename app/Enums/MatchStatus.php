<?php

namespace App\Enums;

/**
 * Result of the import matching pipeline for a single parsed line.
 * Used in the staged import payload, not persisted as a column.
 */
enum MatchStatus: string
{
    case Matched = 'matched';
    case NeedsReview = 'needs_review';
    case New = 'new';
}
