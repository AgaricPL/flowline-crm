<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

function livewire(string $name, array $params = []): Testable
{
    return Livewire::test($name, $params);
}

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

// Feature pages render the Vite directive. Tests do not need a built bundle.
pest()->beforeEach(fn () => $this->withoutVite())->in('Feature');
