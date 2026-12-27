<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily monitoring, for verified sites only.
Illuminate\Support\Facades\Schedule::call(function () {
    $db = Illuminate\Support\Facades\DB::class;
    foreach ($db::table('sites')->whereNotNull('verified_at')->pluck('id') as $siteId) {
        if (!$db::table('scans')->where('site_id', $siteId)->whereIn('status', ['queued', 'running'])->exists()) {
            $db::table('scans')->insert(['site_id' => $siteId, 'scanner' => 'basic', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
})->name('daily-scans')->dailyAt('06:00');
