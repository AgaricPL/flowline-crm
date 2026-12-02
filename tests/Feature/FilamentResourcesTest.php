<?php

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Interactions\Pages\CreateInteraction;
use App\Models\Customer;
use App\Models\User;

it('lists customers with a show flow action', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    livewire(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertTableActionExists('showFlow');
});

it('creates an email interaction when the required meta is present', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    livewire(CreateInteraction::class)
        ->fillForm([
            'customer_id' => $customer->id,
            'type' => 'email',
            'direction' => 'outbound',
            'occurred_at' => now()->toDateTimeString(),
            'channel' => 'sales@example.com',
            'meta' => ['from' => 'a@b.c', 'to' => 'c@d.e', 'subject' => 'Hello'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('interactions', [
        'customer_id' => $customer->id,
        'type' => 'email',
    ]);
});

it('rejects an email interaction that is missing meta keys', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    livewire(CreateInteraction::class)
        ->fillForm([
            'customer_id' => $customer->id,
            'type' => 'email',
            'direction' => 'outbound',
            'occurred_at' => now()->toDateTimeString(),
            'channel' => 'sales@example.com',
            'meta' => ['from' => 'a@b.c'],
        ])
        ->call('create')
        ->assertHasFormErrors(['meta']);
});
