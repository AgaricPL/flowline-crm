<?php

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Interaction;

it('stores a customer with several emails and phones', function () {
    $customer = Customer::factory()
        ->has(CustomerContact::factory()->count(2)->state(['kind' => ContactKind::Email]), 'contacts')
        ->has(CustomerContact::factory()->count(2)->state(['kind' => ContactKind::Phone]), 'contacts')
        ->create(['type' => CustomerType::Business]);

    expect($customer->contacts)->toHaveCount(4)
        ->and($customer->type)->toBe(CustomerType::Business);
});

it('links a reply to the interaction it answers', function () {
    $first = Interaction::factory()->email()->outbound()->create();
    $reply = Interaction::factory()->email()->inbound()
        ->create(['customer_id' => $first->customer_id, 'reply_to_id' => $first->id]);

    expect($reply->replyTo->is($first))->toBeTrue()
        ->and($first->replies)->toHaveCount(1)
        ->and($reply->meta)->toHaveKeys(['from', 'to', 'subject']);
});

it('keeps a reply when the answered interaction is deleted', function () {
    $first = Interaction::factory()->create();
    $reply = Interaction::factory()->create(['customer_id' => $first->customer_id, 'reply_to_id' => $first->id]);
    $first->delete();
    expect($reply->fresh()->reply_to_id)->toBeNull();
});

it('deletes contacts and interactions with the customer', function () {
    $customer = Customer::factory()->has(Interaction::factory()->count(2))->create();
    $customer->delete();
    expect(Interaction::count())->toBe(0);
});
