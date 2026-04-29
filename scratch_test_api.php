<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(App\Services\WaliSantriApiService::class);
$data = $service->getMergedWaliWithSantri();

echo json_encode($data->take(3), JSON_PRETTY_PRINT);
