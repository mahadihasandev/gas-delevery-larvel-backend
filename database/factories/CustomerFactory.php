<?php

namespace Database\Factories;

use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '018'.fake()->unique()->numerify('########'),
            'address' => fake()->streetAddress(),
            'area' => fake()->randomElement(['Dhanmondi', 'Mirpur', 'Uttara', 'Mohammadpur', 'Banani']),
            'landmark' => null,
            'lat' => fake()->latitude(23.70, 23.88),
            'lng' => fake()->longitude(90.35, 90.45),
        ];
    }
}
