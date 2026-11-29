<?php

use App\Models\Car;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures;


// Standalone process test: deliberately uses committed fixtures in the isolated test DB.
putenv('APP_ENV=testing');
putenv('DB_DATABASE=yalla_car_test');
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'yalla_car_test') {
    throw new RuntimeException('Unsafe test database');
}
if (($argv[1] ?? '') === 'worker') {
    try {
        $car = Car::findOrFail((int) $argv[2]);
        $user = User::findOrFail((int) $argv[3]);
        $start = now()->addDays(10)->startOfDay();
        app(BookingService::class)->create($user, ['car_id' => $car->id, 'start_at' => $start->toIso8601String(), 'end_at' => $start->copy()->addDays(2)->toIso8601String(), 'driver_name' => 'Concurrency fixture', 'driver_phone' => '0790000000', 'driver_license_number' => 'SYNTHETIC']);
        echo 'CREATED';
        exit(0);
    } catch (ValidationException $e) {
        echo 'CONFLICT';
        exit(0);
    } catch (Throwable $e) {
        echo get_class($e);
        exit(1);
    }
}
$fixture = new class
{
    use Fixtures;

    public function car()
    {
        return $this->eligibleCar();
    }
};
$car = $fixture->car();
$user = User::factory()->create();
DB::beginTransaction();
Car::whereKey($car->id)->lockForUpdate()->firstOrFail();
$workers = [];
for ($i = 0; $i < 2; $i++) {
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $car->id, (string) $user->id], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
    fclose($pipes[0]);
    $workers[] = [$process, $pipes];
}
usleep(500000);
DB::commit();
$results = [];
foreach ($workers as [$process,$pipes]) {
    $results[] = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
}sort($results);
if ($results !== ['CONFLICT', 'CREATED'] || $car->bookings()->count() !== 1) {
    echo 'FAIL: '.json_encode($results);
    exit(1);
}echo "PASS: two concurrent MariaDB processes => one booking, one conflict.\n";
