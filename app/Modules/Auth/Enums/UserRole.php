<?php

namespace App\Modules\Auth\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Rider = 'rider';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::Rider => 'Delivery Man',
            self::Customer => 'Customer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Full system control including employee accounts and permission management.',
            self::Manager => 'Dashboard operations: view orders, assign deliveries, and monitor live tracking.',
            self::Rider => 'Mobile delivery app access: accept assigned deliveries and collect cash/bKash.',
            self::Customer => 'Mobile storefront access: order gas cylinders and track deliveries.',
        };
    }

    public function color(): string
    {
        return $this->badgeColor();
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Admin => 'orange',
            self::Manager => 'sky',
            self::Rider => 'emerald',
            self::Customer => 'slate',
        };
    }

    public function canAccessDashboard(): bool
    {
        return $this === self::Admin || $this === self::Manager;
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }
}
