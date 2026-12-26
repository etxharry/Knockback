<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_needs_verification_and_saves_findings(): void
    {
        config(['services.worker.token' => 'test-token']);
        Sanctum::actingAs($user = User::factory()->create());
        $site = new Site(['url' => 'https://example.com', 'verification_token' => 'x']);
        $site->user_id = $user->id;
        $site->save();

        $this->postJson("/api/sites/{$site->id}/scans")->assertForbidden();
        $site->verified_at = now();
        $site->save();
        $id = $this->postJson("/api/sites/{$site->id}/scans")->assertStatus(202)->json('scan_id');

        $this->postJson('/api/worker/claim')->assertUnauthorized();
        $this->withToken('test-token')->postJson('/api/worker/claim')->assertOk()->assertJson(['scan_id' => $id]);
        $this->withToken('test-token')->postJson("/api/worker/scans/$id/result", [
            'ok' => true,
            'findings' => [['what_happened' => 'a', 'severity' => 'high', 'what_to_do' => 'b', 'evidence' => 'c']],
            'scripts' => ['https://example.com/a.js' => str_repeat('a', 64)],
        ])->assertNoContent();

        $this->getJson("/api/sites/{$site->id}/scans/latest")->assertOk()->assertJsonCount(1, 'findings');
        $this->assertDatabaseHas('script_snapshots', ['site_id' => $site->id, 'approved' => true]);
    }
}
