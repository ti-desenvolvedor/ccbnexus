<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Agenda\AgendaDisplayTitle;
use Illuminate\Support\Facades\DB;

$rows = DB::table('events')
    ->where(function ($q) {
        $q->where('title', 'like', '%WhatsApp%')
            ->orWhere('title', 'like', '%whatsapp%')
            ->orWhere('title', 'like', '%só boletim%')
            ->orWhere('title', 'like', '%só Boletim%');
    })
    ->get(['id', 'title']);

$updated = 0;
foreach ($rows as $row) {
    $clean = AgendaDisplayTitle::from($row->title);
    if ($clean === $row->title || $clean === '') {
        continue;
    }

    DB::table('events')->where('id', $row->id)->update([
        'title' => $clean,
        'updated_at' => now(),
    ]);
    $updated++;
    echo $row->id.' | '.$row->title.' => '.$clean.PHP_EOL;
}

echo 'matched='.$rows->count().PHP_EOL;
echo 'updated='.$updated.PHP_EOL;
echo 'remaining='.DB::table('events')->where(function ($q) {
    $q->where('title', 'like', '%WhatsApp%')
        ->orWhere('title', 'like', '%whatsapp%');
})->count().PHP_EOL;
