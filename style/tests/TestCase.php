<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->app->environment('testing')) {
            return;
        }

        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        $safe = $database === ':memory:'
            || str_contains($database, '_test')
            || str_contains($database, '_testing');

        if (! $safe) {
            throw new \RuntimeException(
                "Refusing to run tests against unsafe database [{$database}]."
            );
        }
    }
}
