<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    \Illuminate\Support\Facades\Mail::raw('Test body from send_test_mail.php', function ($m) {
        $m->to('anaisdiyanto@gmail.com')->subject('Test SMTP from Confesy script');
    });
    echo "Mail sent (no exception thrown)\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
