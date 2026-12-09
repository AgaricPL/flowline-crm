<?php

namespace Database\Factories;

use App\Enums\ContactKind;
use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerContact>
 */
class CustomerContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name' => null,
            'kind' => ContactKind::Email,
            'value' => fake()->safeEmail(),
            'label' => 'work',
        ];
    }
}
