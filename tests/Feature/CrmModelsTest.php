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

it('builds the name of an individual from the first and last name', function () {
    $customer = Customer::factory()->individual()->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);

    $customer->update(['last_name' => 'Brewster Hopper']);

    expect($customer->fresh()->name)->toBe('Grace Brewster Hopper');
});

it('keeps the company name as typed', function () {
    $customer = Customer::factory()->create(['name' => 'Acme Ltd', 'first_name' => 'Ignored']);

    expect($customer->fresh()->name)->toBe('Acme Ltd');
});

it('summarises the address and leaves out empty parts', function () {
    $customer = Customer::factory()->make(['address_line' => null, 'postal_code' => null, 'city' => 'Lodz', 'country' => 'Poland']);

    expect($customer->addressSummary())->toBe('Lodz, Poland')
        ->and(Customer::factory()->make(['address_line' => null, 'postal_code' => null, 'city' => null, 'country' => null])->addressSummary())->toBeNull();
});
