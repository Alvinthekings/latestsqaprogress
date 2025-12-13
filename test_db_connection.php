<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    $pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
    echo "Database connection: SUCCESS\n";
    echo "Database name: " . Illuminate\Support\Facades\DB::connection()->getDatabaseName() . "\n";
} catch(Exception $e) {
    echo "Database connection: FAILED - " . $e->getMessage() . "\n";
}
