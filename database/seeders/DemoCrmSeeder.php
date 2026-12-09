<?php

namespace Database\Seeders;

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use App\Enums\Direction;
use App\Enums\InteractionType;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Interaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCrmSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->seedCustomer(Customer::factory()->business()->create());
        }

        foreach (range(1, 3) as $ignored) {
            $this->seedCustomer(Customer::factory()->individual()->create());
        }
    }

    private function seedCustomer(Customer $customer): void
    {
        $faker = fake('en_US');
        $isBusiness = $customer->type === CustomerType::Business;
        $domain = $isBusiness ? (parse_url($customer->websiteUrl(), PHP_URL_HOST) ?? 'example.com') : 'example.org';

        foreach (range(1, random_int(1, 3)) as $index) {
            $person = $isBusiness ? $faker->firstName().' '.$faker->lastName() : null;

            CustomerContact::factory()->create([
                'customer_id' => $customer->id,
                'name' => $person,
                'kind' => ContactKind::Email,
                'value' => $isBusiness
                    ? strtolower(Str::before($person, ' ')).'.'.$customer->id.'.'.$index.'@'.$domain
                    : strtolower($customer->first_name).'.'.$customer->id.'.'.$index.'@'.$domain,
                'label' => $isBusiness ? 'work' : $faker->randomElement(['work', 'personal']),
            ]);
        }

        foreach (range(1, random_int(1, 2)) as $index) {
            CustomerContact::factory()->create([
                'customer_id' => $customer->id,
                'name' => $isBusiness && $index === 1 ? $faker->firstName().' '.$faker->lastName() : null,
                'kind' => ContactKind::Phone,
                'value' => $faker->numerify('+1 ### ### ####'),
                'label' => $index === 1 ? 'mobile' : 'office',
            ]);
        }

        $this->seedConversation($customer);
    }

    private function seedConversation(Customer $customer): void
    {
        $faker = fake('en_US');
        $count = random_int(8, 12);
        $types = [
            InteractionType::Email,
            InteractionType::Phone,
            InteractionType::Sms,
            InteractionType::Meeting,
        ];

        while (count($types) < $count) {
            $types[] = $faker->randomElement(InteractionType::cases());
        }

        $cursor = now()->subDays(59);
        $created = [];
        $repliedToInbound = false;

        foreach ($types as $index => $type) {
            $cursor = $cursor->copy()->addHours($faker->numberBetween(6, 30));
            $direction = $index === 0 ? Direction::Outbound : $faker->randomElement(Direction::cases());
            $replyTo = null;

            if ($index > 0 && $direction === Direction::Inbound) {
                $replyTo = $created[array_rand($created)]->id;
            }

            if ($index > 0 && $direction === Direction::Outbound && ! $repliedToInbound) {
                $inbounds = array_values(array_filter(
                    $created,
                    fn (Interaction $interaction): bool => $interaction->direction === Direction::Inbound,
                ));

                if ($inbounds !== []) {
                    $replyTo = $inbounds[array_rand($inbounds)]->id;
                    $repliedToInbound = true;
                }
            }

            $created[] = $this->interaction($customer, $type, $direction, $cursor, $replyTo, $faker);
        }
    }

    private function interaction(
        Customer $customer,
        InteractionType $type,
        Direction $direction,
        \DateTimeInterface $occurredAt,
        ?int $replyTo,
        \Faker\Generator $faker,
    ): Interaction {
        $meta = match ($type) {
            InteractionType::Email => [
                'from' => 'sales@example.com',
                'to' => 'buyer@example.org',
                'subject' => $faker->sentence(4),
            ],
            InteractionType::Phone => [
                'number' => '+1 202 555 0100',
                'summary' => $faker->sentence(6),
                'duration_seconds' => $faker->numberBetween(60, 1800),
            ],
            InteractionType::Sms => [
                'number' => '+1 202 555 0142',
                'body' => $faker->sentence(8),
            ],
            InteractionType::Meeting => [
                'location' => $faker->city(),
            ],
        };

        return Interaction::factory()->create([
            'customer_id' => $customer->id,
            'type' => $type,
            'direction' => $direction,
            'occurred_at' => $occurredAt,
            'channel' => $type === InteractionType::Email ? 'sales@example.com' : 'demo',
            'reply_to_id' => $replyTo,
            'meta' => $meta,
        ]);
    }
}
