<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

putenv('APP_ENV=testing');
putenv('DB_DATABASE=yalla_car_test');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== 'yalla_car_test') {
    throw new RuntimeException('Unsafe database');
}
foreach (['2026_11_27_114926_add_integrity_constraints_to_business_tables.php', '2026_11_27_180000_add_company_agreement_offer.php', '2026_11_27_170000_add_stripe_tracking.php'] as $file) {
    $migration = require __DIR__.'/../database/migrations/'.$file;
    $migration->down();
    $migration->up();
    echo 'PASS isolated down/up: '.$file.PHP_EOL;
}
