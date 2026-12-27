<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_paths_are_limited_to_verified_site_owners_and_local_paths(): void
    {
        $owner = User::factory()->create();
        $site = DB::table('sites')->insertGetId([
            'user_id' => $owner->id, 'url' => 'https://example.com', 'verification_token' => 'x',
        ]);
        Sanctum::actingAs($owner);

        $this->putJson("/api/sites/$site/checkout", ['checkout_path' => '/checkout/'])
            ->assertForbidden();
        DB::table('sites')->where('id', $site)->update(['verified_at' => now()]);

        $this->putJson("/api/sites/$site/checkout", [
            'checkout_path' => '/checkout/', 'cart_path' => '/?add-to-cart=123',
        ])->assertOk()->assertJsonPath('checkout_path', '/checkout/');

        $this->putJson("/api/sites/$site/checkout", ['checkout_path' => 'https://other.example/checkout'])
            ->assertUnprocessable();

        Sanctum::actingAs(User::factory()->create());
        $this->putJson("/api/sites/$site/checkout", ['checkout_path' => '/checkout/'])
            ->assertNotFound();
    }
}
