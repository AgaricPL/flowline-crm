<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('redirects guests from the admin panel to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets a user log in to the admin panel', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/admin')->assertOk();
});

it('creates the demo admin only in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');
    $this->seed(DatabaseSeeder::class);
    expect(User::where('email', 'admin@example.com')->exists())->toBeTrue();
});

it('does not create the demo admin in production', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->seed(DatabaseSeeder::class);
    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
});
