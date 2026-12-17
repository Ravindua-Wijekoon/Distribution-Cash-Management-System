<?php

namespace App\Enums;

enum ChequeStatus: string
{
    case Pending = 'pending';
    case Deposited = 'deposited';
    case Cleared = 'cleared';
    case Bounced = 'bounced';
    case Returned = 'returned';
    case Settled = 'settled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Deposited => 'blue',
            self::Cleared => 'green',
            self::Bounced => 'red',
            self::Returned => 'orange',
            self::Settled => 'primary',
        };
    }

    /** Statuses that still represent money not yet in the bank. */
    public function isOutstanding(): bool
    {
        return in_array($this, [self::Pending, self::Deposited], true);
    }
}
