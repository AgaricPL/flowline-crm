<?php

use App\Models\Customer;
use App\Models\Interaction;
use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get(route('flows.show', Customer::factory()->create()))->assertRedirect('/admin/login');
});

it('shows a customer flow without Filament assets', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->has(Interaction::factory()->count(3))->create();

    $this->get(route('flows.show', $customer))
        ->assertOk()
        ->assertSee('id="flow-root"', false)
        ->assertSee("customer-{$customer->id}-turn-1", false)
        ->assertDontSee('filament', false)
        ->assertDontSee('livewire', false);
});
