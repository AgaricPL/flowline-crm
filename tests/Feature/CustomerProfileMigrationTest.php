<?php

use Illuminate\Support\Facades\DB;

function profileFieldsMigration(): object
{
    return require database_path('migrations/2026_12_09_000001_add_profile_fields_to_customers_table.php');
}

it('splits the name of every existing individual, beyond one chunk', function () {
    $migration = profileFieldsMigration();
    $migration->down();

    $now = now();
    $rows = collect(range(1, 2500))->map(fn (int $i): array => [
        'type' => 'individual',
        'name' => "Person{$i} Surname{$i}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $rows->chunk(500)->each(fn ($chunk) => DB::table('customers')->insert($chunk->all()));
    DB::table('customers')->insert(['type' => 'business', 'name' => 'Northwind Ltd', 'created_at' => $now, 'updated_at' => $now]);

    $migration->up();

    expect(DB::table('customers')->where('type', 'individual')->whereNull('first_name')->count())->toBe(0)
        ->and(DB::table('customers')->where('name', 'Person2500 Surname2500')->first())
        ->first_name->toBe('Person2500')
        ->last_name->toBe('Surname2500')
        ->and(DB::table('customers')->where('type', 'business')->first())
        ->first_name->toBeNull();
});

it('stores null rather than an empty string for a blank individual name', function () {
    $migration = profileFieldsMigration();
    $migration->down();

    DB::table('customers')->insert(['type' => 'individual', 'name' => '   ', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('customers')->insert(['type' => 'individual', 'name' => 'Cher', 'created_at' => now(), 'updated_at' => now()]);

    $migration->up();

    expect(DB::table('customers')->where('name', '   ')->first())
        ->first_name->toBeNull()
        ->last_name->toBeNull()
        ->and(DB::table('customers')->where('name', 'Cher')->first())
        ->first_name->toBe('Cher')
        ->last_name->toBeNull();
});
