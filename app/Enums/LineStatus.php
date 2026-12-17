<?php

namespace App\Enums;

enum LineStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case PartiallyCancelled = 'partially_cancelled';
    case Held = 'held';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::PartiallyCancelled => 'Partially cancelled',
            self::Held => 'On hold',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Completed => 'green',
            self::Cancelled => 'red',
            self::PartiallyCancelled => 'orange',
            self::Held => 'yellow',
        };
    }
}
