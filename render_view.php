<?php
// Quick script to render the dashboard view so we can inspect generated HTML/JS.
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo view('dashboard')->render();
