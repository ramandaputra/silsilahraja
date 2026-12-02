<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$mamat = App\Models\Person::where('nama_lengkap', 'like', '%Mamat%')->get();
foreach($mamat as $m) {
    echo "ID: {$m->id} - {$m->nama_lengkap}\n";
}
