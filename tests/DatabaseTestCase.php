<?php

namespace Tests;

use Illuminate\Support\Facades\DB;

abstract class DatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'yalla_car_test') {
            throw new \RuntimeException('Refusing to run database tests outside yalla_car_test.');
        }
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->app)) {
            DB::rollBack();
        }
        parent::tearDown();
    }
}
