<?php

namespace App\Enums;

enum CashFormStatus: string
{
    case Issued = 'issued';
    case PartiallyReconciled = 'partially_reconciled';
    case Reconciled = 'reconciled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Issued => 'Issued',
            self::PartiallyReconciled => 'Partially reconciled',
            self::Reconciled => 'Ready to complete',
            self::Closed => 'Completed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Issued => 'gray',
            self::PartiallyReconciled => 'yellow',
            self::Reconciled => 'blue',
            self::Closed => 'green',
        };
    }

    /** Completed forms are the only ones included in dashboards & reports. */
    public function isFinalized(): bool
    {
        return $this === self::Closed;
    }
}
