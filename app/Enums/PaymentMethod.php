<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Cheque = 'cheque';
    case Credit = 'credit';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
