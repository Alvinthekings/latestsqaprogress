<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    App\Models\User::where('email', 'like', '%@test.com')->delete();
    echo "Query executed successfully\n";
} catch(Exception $e) {
    echo "Query failed: " . $e->getMessage() . "\n";
}
