<?php

namespace Tests\Feature;

use App\Services\Alerter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_problem_is_alerted_only_once(): void
    {
        $site = DB::table('sites')->insertGetId([
            'user_id' => User::factory()->create()->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        foreach ([9, 8] as $days) {
            $scan = DB::table('scans')->insertGetId(['site_id' => $site, 'scanner' => 'basic', 'status' => 'done']);
            DB::table('findings')->insert([
                'scan_id' => $scan, 'what_happened' => "Expires in $days days.", 'severity' => 'high',
                'what_to_do' => 'Renew it.', 'evidence' => 'date',
            ]);
            app(Alerter::class)->send($scan);
        }

        $this->assertDatabaseCount('alerts', 1);
        $this->assertDatabaseHas('alerts', ['status' => 'sent']);
    }
}
