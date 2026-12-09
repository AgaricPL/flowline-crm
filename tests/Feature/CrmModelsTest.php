<?php

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Interaction;
use Illuminate\Support\Facades\DB;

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

    expect($customer->fresh())
        ->name->toBe('Acme Ltd')
        ->first_name->toBeNull();
});

it('drops the person name when an individual becomes a company', function () {
    $customer = Customer::factory()->individual()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    $customer->update(['type' => CustomerType::Business, 'name' => 'Analytical Engines Ltd']);

    expect($customer->fresh())
        ->name->toBe('Analytical Engines Ltd')
        ->first_name->toBeNull()
        ->last_name->toBeNull();
});

it('drops company-only details when a company becomes an individual', function () {
    $customer = Customer::factory()->create(['name' => 'Acme Ltd', 'tax_id' => '5260001111', 'website' => 'acme.test', 'city' => 'Lodz']);

    $customer->update(['type' => CustomerType::Individual, 'first_name' => 'Jan', 'last_name' => 'Kowalski']);

    expect($customer->fresh())
        ->name->toBe('Jan Kowalski')
        ->tax_id->toBeNull()
        ->website->toBeNull()
        ->city->toBe('Lodz');
});

it('keeps a tax ID an individual already had when the type does not change', function () {
    $customer = Customer::factory()->individual()->create();
    // Saved through the old form, which offered a tax ID for every type.
    DB::table('customers')->where('id', $customer->id)->update(['tax_id' => '5260001111']);

    $customer->fresh()->update(['notes' => 'Sole trader']);

    expect($customer->fresh()->tax_id)->toBe('5260001111');
});

it('shows the website host without www, with or without a scheme', function () {
    expect(Customer::factory()->make(['website' => 'https://www.acme.test/'])->websiteHost())->toBe('acme.test')
        ->and(Customer::factory()->make(['website' => 'www.acme.test'])->websiteHost())->toBe('acme.test');
});

it('summarises the address and leaves out empty parts', function () {
    $customer = Customer::factory()->make(['address_line' => null, 'postal_code' => null, 'city' => 'Lodz', 'country' => 'Poland']);

    expect($customer->addressSummary())->toBe('Lodz, Poland')
        ->and(Customer::factory()->make(['address_line' => null, 'postal_code' => null, 'city' => null, 'country' => null])->addressSummary())->toBeNull();
});
