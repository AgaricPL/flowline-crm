<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Arr;

abstract class TestCase extends BaseTestCase
{
    /**
     * db:seed confirms before running in production. The test console mock
     * rejects that prompt, so force the command and let the seeder decide.
     */
    public function seed($class = 'Database\\Seeders\\DatabaseSeeder')
    {
        foreach (Arr::wrap($class) as $class) {
            $this->artisan('db:seed', [
                '--class' => $class,
                '--no-interaction' => true,
                '--force' => true,
            ]);
        }

        return $this;
    }
}
