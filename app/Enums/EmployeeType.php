<?php

namespace App\Enums;

enum EmployeeType: string
{
    case Epf = 'epf';
    case NonEpf = 'non_epf';

    public function label(): string
    {
        return match ($this) {
            self::Epf => 'EPF',
            self::NonEpf => 'Non-EPF',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Epf => 'blue',
            self::NonEpf => 'gray',
        };
    }
}
