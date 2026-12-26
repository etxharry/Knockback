<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OwnershipVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_addresses_are_not_public(): void
    {
        foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', '100.64.0.1', '224.0.0.1'] as $ip) {
            $this->assertFalse(OwnershipVerifier::isPublic($ip), $ip);
        }
        $this->assertTrue(OwnershipVerifier::isPublic('8.8.8.8'));
    }

    public function test_users_cannot_verify_each_others_sites(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/sites', ['domain' => 'example.com'])->assertCreated()->json('site.id');

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/sites/$id/verify")->assertNotFound();
    }

    public function test_ip_addresses_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/sites', ['domain' => '127.0.0.1'])->assertUnprocessable();
    }
}
