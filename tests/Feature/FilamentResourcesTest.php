<?php

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Interactions\Pages\CreateInteraction;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\Processes\ProcessResource;
use App\Models\Customer;
use App\Models\Process;
use App\Models\User;

it('lists customers with a show timeline action', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    livewire(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertTableActionExists('showTimeline')
        ->assertTableActionHasLabel('showTimeline', 'Show timeline')
        ->assertTableActionHasUrl('showTimeline', route('timeline.show', $customer), $customer);
});

it('calls processes diagrams in the admin panel', function () {
    $this->actingAs(User::factory()->create());

    expect(ProcessResource::getNavigationLabel())->toBe('Diagrams')
        ->and(ProcessResource::getModelLabel())->toBe('diagram')
        ->and(ProcessResource::getPluralModelLabel())->toBe('diagrams');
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

it('creates a customer with an email and a phone and lists both', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'business',
            'name' => 'Northwind',
            'tax_id' => '123',
            'contacts' => [
                ['kind' => 'email', 'value' => 'ada@northwind.test', 'label' => 'Work'],
                ['kind' => 'phone', 'value' => '+48 500 100 200', 'label' => 'Mobile'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('name', 'Northwind')->first();

    expect($customer)->not->toBeNull()
        ->and($customer->contacts)->toHaveCount(2);

    livewire(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertSee('ada@northwind.test')
        ->assertSee('+48 500 100 200');
});

it('rejects a contact email that is not an email address', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'individual',
            'name' => 'Ada',
            'contacts' => [
                ['kind' => 'email', 'value' => 'not-an-email', 'label' => 'Work'],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['contacts.0.value']);
});

it('starts a blank diagram from the diagram list', function () {
    $this->actingAs(User::factory()->create());

    livewire(ListProcesses::class)
        ->callAction('createBlank')
        ->assertRedirect();

    expect(Process::query()->sole()->name)->toBe('New diagram');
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
