<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_see_history_or_remove_a_site(): void
    {
        $owner = User::factory()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $owner->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        $scan = DB::table('scans')->insertGetId([
            'site_id' => $site, 'scanner' => 'basic', 'status' => 'done',
        ]);
        DB::table('findings')->insert([
            'scan_id' => $scan, 'what_happened' => 'A problem', 'severity' => 'medium',
            'what_to_do' => 'Fix it.', 'evidence' => 'example.com',
        ]);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/sites/$site/scans")->assertNotFound();
        $this->deleteJson("/api/sites/$site")->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson("/api/sites/$site/scans")->assertOk()->assertJsonCount(1);
        $this->deleteJson("/api/sites/$site")->assertNoContent();
        $this->assertDatabaseCount('sites', 0);
        $this->assertDatabaseCount('scans', 0);
        $this->assertDatabaseCount('findings', 0);
    }

    public function test_history_returns_the_latest_ten_scans_and_problem_counts(): void
    {
        $user = User::factory()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $user->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        $scanIds = [];

        for ($i = 0; $i < 12; $i++) {
            $scan = DB::table('scans')->insertGetId([
                'site_id' => $site, 'scanner' => 'basic', 'status' => 'done',
            ]);
            $scanIds[] = $scan;
            DB::table('findings')->insert([
                'scan_id' => $scan, 'what_happened' => 'A problem', 'severity' => 'medium',
                'what_to_do' => 'Fix it.', 'evidence' => 'example.com',
            ]);
            DB::table('findings')->insert([
                'scan_id' => $scan, 'what_happened' => 'Certificate valid',
                'severity' => 'low', 'what_to_do' => 'Nothing to do now.', 'evidence' => 'date',
            ]);
        }

        Sanctum::actingAs($user);
        $this->getJson("/api/sites/$site/scans")
            ->assertOk()
            ->assertJsonCount(10)
            ->assertJsonPath('0.id', $scanIds[11])
            ->assertJsonPath('0.problems', 1);
    }
}
