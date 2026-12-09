<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * A company by default. Use individual() for a private person.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = fake()->company();

        return [
            'type' => CustomerType::Business,
            'name' => $company,
            'first_name' => null,
            'last_name' => null,
            'tax_id' => fake()->numerify('##########'),
            'website' => 'https://'.fake()->domainWord().'.example.com',
            'address_line' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'city' => fake()->city(),
            'country' => 'United States',
            'notes' => fake()->catchPhrase(),
        ];
    }

    public function business(): static
    {
        return $this->state(fn (): array => ['type' => CustomerType::Business]);
    }

    public function individual(): static
    {
        return $this->state(function (): array {
            $first = fake()->firstName();
            $last = fake()->lastName();

            return [
                'type' => CustomerType::Individual,
                'name' => $first.' '.$last,
                'first_name' => $first,
                'last_name' => $last,
                'tax_id' => null,
                'website' => null,
                'notes' => fake()->jobTitle(),
            ];
        });
    }
}
