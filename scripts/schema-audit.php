<?php
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$database=DB::connection()->getDatabaseName();$tables=DB::select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME',[$database]);$schema=[];
foreach($tables as $table){$name=$table->TABLE_NAME;$schema[$name]=DB::select('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$database,$name]);}
file_put_contents(__DIR__.'/../docs/SCHEMA.json',json_encode($schema,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo 'Tables: '.count($tables).PHP_EOL;echo 'Engine: '.DB::selectOne('SELECT VERSION() AS version')->version.PHP_EOL;
echo 'Stripe secret configured: '.(config('payments.stripe_secret')?'yes':'no').PHP_EOL;echo 'Stripe webhook configured: '.(config('payments.webhook_secret')?'yes':'no').PHP_EOL;
