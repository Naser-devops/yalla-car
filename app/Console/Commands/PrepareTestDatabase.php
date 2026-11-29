<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class PrepareTestDatabase extends Command
{
    protected $signature = 'test:prepare-database';

    protected $description = 'Create and migrate only the dedicated yalla_car_test database without resetting it';

    public function handle(): int
    {
        abort_unless(app()->environment(['local', 'testing']), 403);
        DB::statement('CREATE DATABASE IF NOT EXISTS `yalla_car_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        config(['database.connections.mysql.database' => 'yalla_car_test']);
        DB::purge('mysql');
        if (DB::connection()->getDatabaseName() !== 'yalla_car_test') {
            throw new \RuntimeException('Unsafe database');
        }
        Artisan::call('migrate', ['--force' => true]);
        $this->line(Artisan::output());

        return self::SUCCESS;
    }
}
