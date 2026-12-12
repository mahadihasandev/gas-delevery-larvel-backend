<?php

namespace App\Modules\Catalog\Enums;

enum ProductType: string
{
    case Refill = 'refill';
    case Package = 'package';
    case Accessory = 'accessory';

    public function label(): string
    {
        return match ($this) {
            self::Refill => 'Refill',
            self::Package => 'New cylinder package',
            self::Accessory => 'Accessory',
        };
    }

    /** Refills require the customer to hand over an empty cylinder. */
    public function requiresEmptyCylinder(): bool
    {
        return $this === self::Refill;
    }
}
