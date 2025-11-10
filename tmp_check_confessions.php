<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Confession;

echo "DB default: " . config('database.default') . PHP_EOL;
$cx = DB::connection()->getConfig();
echo "Connection config: " . json_encode($cx) . PHP_EOL;
$c = Confession::count();
echo "Confession count: $c" . PHP_EOL;
$last = Confession::latest()->first();
if ($last) {
    echo "Last confession: " . json_encode($last->toArray()) . PHP_EOL;
} else {
    echo "No confessions found\n";
}
