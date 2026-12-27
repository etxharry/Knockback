<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_can_be_confirmed_and_password_reset_requested(): void
    {
        Notification::fake();
        $this->postJson('/api/register', [
            'name' => 'A', 'email' => 'a@example.com',
            'password' => 'password1234', 'password_confirmation' => 'password1234',
        ])->assertCreated();
        $user = User::firstWhere('email', 'a@example.com');
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($user->email)]))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->postJson('/api/forgot-password', ['email' => 'a@example.com'])->assertOk();
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
