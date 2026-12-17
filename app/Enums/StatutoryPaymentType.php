<?php

namespace App\Enums;

enum StatutoryPaymentType: string
{
    case Epf = 'epf';
    case Etf = 'etf';

    public function label(): string
    {
        return match ($this) {
            self::Epf => 'EPF',
            self::Etf => 'ETF',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Epf => 'blue',
            self::Etf => 'primary',
        };
    }
}
