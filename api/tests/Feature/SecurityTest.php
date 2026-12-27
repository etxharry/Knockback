<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfirmed_users_cannot_scan(): void
    {
        $user = User::factory()->unverified()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $user->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        $this->withToken($user->createToken('t')->plainTextToken)
            ->postJson("/api/sites/$site/scans")->assertForbidden();
    }

    public function test_login_tokens_expire(): void
    {
        $token = User::factory()->create()->createToken('t')->plainTextToken;
        $this->travel(8)->days();
        $this->withToken($token)->getJson('/api/sites')->assertUnauthorized();
    }

    public function test_manual_scans_are_limited_to_twenty_per_day(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $user = User::factory()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $user->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        RateLimiter::clear('scans:' . $user->id);
        $this->withToken($user->createToken('t')->plainTextToken);

        for ($i = 0; $i < 20; $i++) {
            $this->postJson("/api/sites/$site/scans")->assertAccepted();
            DB::table('scans')->where('site_id', $site)->update(['status' => 'done']);
        }

        $this->postJson("/api/sites/$site/scans")->assertTooManyRequests();
    }

    public function test_a_user_cannot_save_more_than_twenty_five_sites(): void
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('t')->plainTextToken);

        for ($i = 1; $i <= 25; $i++) {
            $this->postJson('/api/sites', ['domain' => "shop$i.example.com"])->assertCreated();
        }

        $this->postJson('/api/sites', ['domain' => 'extra.example.com'])->assertUnprocessable();
    }

    public function test_worker_rejects_non_hex_script_hashes(): void
    {
        config(['services.worker.token' => 'test-worker-token']);
        $user = User::factory()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $user->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        $scan = DB::table('scans')->insertGetId([
            'site_id' => $site, 'scanner' => 'basic', 'status' => 'running',
        ]);

        $this->postJson("/api/worker/scans/$scan/result", [
            'ok' => true, 'findings' => [],
            'scripts' => ['https://cdn.example/app.js' => str_repeat('z', 64)],
        ], ['Authorization' => 'Bearer test-worker-token'])->assertUnprocessable();
    }
}
