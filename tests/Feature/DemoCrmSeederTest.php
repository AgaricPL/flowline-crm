<?php

use App\Enums\InteractionType;
use App\Models\Customer;
use App\Models\Interaction;
use Database\Seeders\DemoCrmSeeder;

it('seeds demo customers with reply chains', function () {
    $this->seed(DemoCrmSeeder::class);

    expect(Customer::count())->toBe(6)
        ->and(Customer::where('type', 'business')->count())->toBe(3)
        ->and(Interaction::whereNotNull('reply_to_id')->count())->toBeGreaterThanOrEqual(6);

    Interaction::whereNotNull('reply_to_id')->with('replyTo')->get()->each(function ($reply) {
        expect($reply->replyTo->customer_id)->toBe($reply->customer_id)
            ->and($reply->replyTo->occurred_at->lessThan($reply->occurred_at))->toBeTrue();
    });

    expect(InteractionType::cases())->each(
        fn ($type) => expect(Interaction::where('type', $type->value)->exists())->toBeTrue()
    );
});
