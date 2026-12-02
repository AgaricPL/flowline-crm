<?php

namespace Database\Factories;

use App\Enums\Direction;
use App\Enums\InteractionType;
use App\Models\Customer;
use App\Models\Interaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interaction>
 */
class InteractionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'type' => InteractionType::Email,
            'direction' => Direction::Outbound,
            'occurred_at' => now(),
            'channel' => 'sales@example.com',
            'external_id' => null,
            'reply_to_id' => null,
            'meta' => [
                'from' => 'sales@example.com',
                'to' => 'anna@example.com',
                'subject' => 'Our offer',
            ],
        ];
    }

    public function email(): static
    {
        return $this->state(fn (): array => [
            'type' => InteractionType::Email,
            'channel' => 'sales@example.com',
            'meta' => [
                'from' => 'sales@example.com',
                'to' => 'anna@example.com',
                'subject' => 'Our offer',
            ],
        ]);
    }

    public function phone(): static
    {
        return $this->state(fn (): array => [
            'type' => InteractionType::Phone,
            'channel' => '+48 600 000 000',
            'meta' => [
                'number' => '+48 600 000 000',
            ],
        ]);
    }

    public function sms(): static
    {
        return $this->state(fn (): array => [
            'type' => InteractionType::Sms,
            'channel' => 'SMS gateway',
            'meta' => [
                'number' => '+48 600 000 000',
                'body' => 'Hello',
            ],
        ]);
    }

    public function meeting(): static
    {
        return $this->state(fn (): array => [
            'type' => InteractionType::Meeting,
            'channel' => 'Office',
            'meta' => [
                'location' => 'Office',
            ],
        ]);
    }

    public function inbound(): static
    {
        return $this->state(fn (): array => [
            'direction' => Direction::Inbound,
        ]);
    }

    public function outbound(): static
    {
        return $this->state(fn (): array => [
            'direction' => Direction::Outbound,
        ]);
    }
}
