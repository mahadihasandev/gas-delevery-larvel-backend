<?php

namespace App\Modules\Customer\Actions;

use App\Core\Support\Phone;
use App\Modules\Customer\Models\Customer;

/**
 * Finds a customer by phone (the natural key for phone-in orders) and refreshes
 * their details, or creates a new customer. Used by order creation.
 */
class UpsertCustomerAction
{
    /**
     * @param  array{phone: string, name: string, address: string, area?: ?string, landmark?: ?string, lat?: ?float, lng?: ?float, alt_phone?: ?string, notes?: ?string}  $data
     */
    public function execute(array $data): Customer
    {
        $phone = Phone::normalize($data['phone']);

        $attributes = array_filter([
            'name' => $data['name'],
            'address' => $data['address'],
            'area' => $data['area'] ?? null,
            'landmark' => $data['landmark'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'alt_phone' => Phone::normalize($data['alt_phone'] ?? null),
            'notes' => $data['notes'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        return Customer::updateOrCreate(['phone' => $phone], $attributes);
    }
}
