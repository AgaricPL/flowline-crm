<?php

use App\Enums\CustomerType;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Interactions\Pages\CreateInteraction;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\Processes\ProcessResource;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Process;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;

it('lists customers with a show timeline link between type and email', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    $component = livewire(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertTableActionDoesNotExist('showTimeline')
        ->assertTableColumnExists('timeline', function (TextColumn $column) use ($customer): bool {
            return $column->getLabel() === 'Show timeline'
                && $column->getUrl() === route('timeline.show', $customer);
        }, $customer);

    $names = array_keys($component->instance()->getTable()->getColumns());

    expect(array_search('timeline', $names, true))->toBe(array_search('type', $names, true) + 1)
        ->and(array_search('email', $names, true))->toBe(array_search('timeline', $names, true) + 1);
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
                ['kind' => 'phone', 'value' => '+1 202 555 0142', 'label' => 'Mobile'],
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
        ->assertSee('+1 202 555 0142');
});

it('rejects a contact email that is not an email address', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'individual',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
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

it('creates an individual from a first and last name', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'individual',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'notes' => 'Freelance designer, met at a meetup',
            'contacts' => [
                ['kind' => 'email', 'value' => 'ada@example.org', 'label' => 'Personal'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('last_name', 'Lovelace')->sole();

    expect($customer->name)->toBe('Ada Lovelace')
        ->and($customer->type)->toBe(CustomerType::Individual);
});

it('requires a first and last name for an individual', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'individual',
            'contacts' => [],
        ])
        ->call('create')
        ->assertHasFormErrors(['first_name' => 'required', 'last_name' => 'required']);
});

it('creates a company with a website, an address and a contact person', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'business',
            'name' => 'Northwind',
            'tax_id' => '5250001009',
            'website' => 'northwind.test',
            'address_line' => 'Main Street 1',
            'postal_code' => '00-001',
            'city' => 'Warsaw',
            'country' => 'Poland',
            'contacts' => [
                ['kind' => 'email', 'value' => 'anna@northwind.test', 'name' => 'Anna Smith', 'label' => 'Work'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('name', 'Northwind')->sole();

    expect($customer->addressSummary())->toBe('Main Street 1, 00-001 Warsaw, Poland')
        ->and($customer->websiteUrl())->toBe('https://northwind.test')
        ->and($customer->contacts->first()->name)->toBe('Anna Smith');

    livewire(ListCustomers::class)
        ->assertSee('Warsaw')
        ->assertSee('Anna Smith')
        ->assertSee('northwind.test');
});

it('rejects a website that is not an address', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => 'business',
            'name' => 'Northwind',
            'website' => 'not a website',
            'contacts' => [],
        ])
        ->call('create')
        ->assertHasFormErrors(['website']);
});

it('finds a customer by email, city or last name', function () {
    $this->actingAs(User::factory()->create());

    $company = Customer::factory()->create(['name' => 'Northwind', 'city' => 'Gdansk']);
    CustomerContact::factory()->create(['customer_id' => $company->id, 'value' => 'orders@northwind.test']);
    $person = Customer::factory()->individual()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'city' => 'Krakow']);

    livewire(ListCustomers::class)
        ->searchTable('orders@northwind')
        ->assertCanSeeTableRecords([$company])
        ->assertCanNotSeeTableRecords([$person])
        ->searchTable('Krakow')
        ->assertCanSeeTableRecords([$person])
        ->assertCanNotSeeTableRecords([$company])
        ->searchTable('Lovelace')
        ->assertCanSeeTableRecords([$person]);
});

it('switches a company to an individual in the edit form and drops company-only details', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create(['name' => 'Acme Ltd', 'tax_id' => '5260001111', 'website' => 'acme.test']);

    livewire(EditCustomer::class, ['record' => $customer->getRouteKey()])
        ->fillForm(['type' => CustomerType::Individual, 'first_name' => 'Jan', 'last_name' => 'Kowalski'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->fresh())
        ->type->toBe(CustomerType::Individual)
        ->name->toBe('Jan Kowalski')
        ->tax_id->toBeNull()
        ->website->toBeNull();

    livewire(EditCustomer::class, ['record' => $customer->getRouteKey()])
        ->fillForm(['type' => CustomerType::Business, 'name' => 'Kowalski Consulting'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->fresh())
        ->name->toBe('Kowalski Consulting')
        ->first_name->toBeNull()
        ->last_name->toBeNull();
});

it('rejects a contact person name longer than the column', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateCustomer::class)
        ->fillForm([
            'type' => CustomerType::Business,
            'name' => 'Northwind',
            'contacts' => [
                ['kind' => 'email', 'value' => 'orders@northwind.test', 'label' => 'work', 'name' => str_repeat('a', 256)],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['contacts.0.name' => 'max']);
});

it('finds a company by the name of its contact person', function () {
    $this->actingAs(User::factory()->create());

    $company = Customer::factory()->create(['name' => 'Northwind']);
    CustomerContact::factory()->create(['customer_id' => $company->id, 'name' => 'Anna Smith']);
    $other = Customer::factory()->create(['name' => 'Contoso']);

    livewire(ListCustomers::class)
        ->searchTable('Anna Smith')
        ->assertCanSeeTableRecords([$company])
        ->assertCanNotSeeTableRecords([$other]);
});

it('finds customers in global search by profile fields and contacts', function () {
    $this->actingAs(User::factory()->create());

    $company = Customer::factory()->create(['name' => 'Northwind', 'tax_id' => '5260001111', 'city' => 'Gdansk']);
    CustomerContact::factory()->create(['customer_id' => $company->id, 'value' => 'orders@northwind.test', 'name' => 'Anna Smith']);
    $person = Customer::factory()->individual()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'city' => 'Krakow']);

    $titles = fn (string $search): array => CustomerResource::getGlobalSearchResults($search)
        ->map(fn ($result): string => (string) $result->title)
        ->all();

    expect($titles('5260001111'))->toBe(['Northwind'])
        ->and($titles('Krakow'))->toBe([$person->name])
        ->and($titles('orders@northwind'))->toBe(['Northwind'])
        ->and($titles('Anna Smith'))->toBe(['Northwind']);
});
