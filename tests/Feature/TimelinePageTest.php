<?php

use App\Models\Customer;
use App\Models\Interaction;
use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get(route('timeline.index'))->assertRedirect('/admin/login');
    $this->get(route('timeline.show', Customer::factory()->create()))->assertRedirect('/admin/login');
});

it('lists customers to pick before showing a timeline', function () {
    $this->actingAs(User::factory()->create());
    $match = Customer::factory()->create(['name' => 'Northwind']);
    Customer::factory()->create(['name' => 'Acme']);

    $this->get(route('timeline.index'))
        ->assertOk()
        ->assertSee('Select a customer to see their timeline.')
        ->assertSee('Northwind')
        ->assertSee('Acme')
        ->assertDontSee('id="flow-root"', false)
        ->assertSee('<summary>Customers</summary>', false)
        ->assertSee('aria-current="page">Timeline</a>', false)
        ->assertDontSee('aria-current="page">Customers</a>', false);

    $this->get(route('timeline.index', ['q' => 'North']))
        ->assertOk()
        ->assertSee('Northwind')
        ->assertDontSee('Acme');

    $this->get(route('timeline.index', ['customer' => $match->id]))
        ->assertRedirect(route('timeline.show', $match));
});

it('shows a customer timeline without Filament assets', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->has(Interaction::factory()->count(3))->create();

    $this->get(route('timeline.show', $customer))
        ->assertOk()
        ->assertSee('id="flow-root"', false)
        ->assertSee("customer-{$customer->id}-turn-1", false)
        ->assertSee('selected', false)
        ->assertSee('aria-current="page">Timeline</a>', false)
        ->assertDontSee('aria-current="page">Customers</a>', false)
        ->assertDontSee('filament', false)
        ->assertDontSee('livewire', false);
});

it('serves the timeline at /timeline', function () {
    $customer = Customer::factory()->create();

    expect(route('timeline.show', $customer, false))->toBe("/timeline/{$customer->id}");
});

it('redirects the old flow URL', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->create();

    $this->get("/flows/{$customer->id}")
        ->assertStatus(301)
        ->assertRedirect(route('timeline.show', $customer));
});

it('shows an empty timeline for a customer without interactions', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->create();

    $this->get(route('timeline.show', $customer))
        ->assertOk()
        ->assertSee('id="flow-root"', false);
});
