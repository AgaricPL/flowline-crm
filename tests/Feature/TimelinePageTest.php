<?php

use App\Models\Customer;
use App\Models\Interaction;
use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get(route('timeline.show', Customer::factory()->create()))->assertRedirect('/admin/login');
});

it('shows a customer timeline without Filament assets', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->has(Interaction::factory()->count(3))->create();

    $this->get(route('timeline.show', $customer))
        ->assertOk()
        ->assertSee('id="flow-root"', false)
        ->assertSee("customer-{$customer->id}-turn-1", false)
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
