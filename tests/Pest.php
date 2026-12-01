<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

// Feature pages render the Vite directive. Tests do not need a built bundle.
pest()->beforeEach(fn () => $this->withoutVite())->in('Feature');
