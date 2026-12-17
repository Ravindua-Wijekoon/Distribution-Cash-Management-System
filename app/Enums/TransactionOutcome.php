<?php

namespace App\Enums;

enum TransactionOutcome: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case PartiallyCancelled = 'partially_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::PartiallyCancelled => 'Partially cancelled',
        };
    }
}
