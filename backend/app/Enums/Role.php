<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Cashier = 'cashier';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Cashier => 'Cashier',
            self::Student => 'Student',
        };
    }

    public static function staffValues(): array
    {
        return [self::Admin->value, self::Cashier->value];
    }
}
