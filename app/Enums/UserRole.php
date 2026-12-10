<?php

namespace App\Enums;

enum UserRole: string
{
    case Resident = 'resident';
    case Staff = 'staff';
    case Admin = 'admin';

    public function label(): string
    {
        return __('app.roles.'.$this->value);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
