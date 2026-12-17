<?php

namespace App\Enums;

enum VehicleExpenseCategory: string
{
    case Fuel = 'fuel';
    case Repair = 'repair';
    case Maintenance = 'maintenance';
    case Insurance = 'insurance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fuel => 'Fuel',
            self::Repair => 'Repair',
            self::Maintenance => 'Maintenance',
            self::Insurance => 'Insurance',
            self::Other => 'Other',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Fuel => 'blue',
            self::Repair => 'red',
            self::Maintenance => 'orange',
            self::Insurance => 'primary',
            self::Other => 'gray',
        };
    }
}
