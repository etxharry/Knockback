<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class AccountController extends Controller
{
    public function me(Request $request)
    {
        return ['email' => $request->user()->email, 'verified' => $request->user()->hasVerifiedEmail()];
    }

    public function resend(Request $request)
    {
        if (!$request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return ['message' => 'Confirmation email sent.'];
    }

    // The link is signed and expires, so it needs no login.
    public function verify(int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect(config('services.frontend.url') . '/?verified=1');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        ResetPassword::createUrlUsing(fn ($user, $token) => config('services.frontend.url') . '/?'
            . http_build_query(['token' => $token, 'email' => $user->email]));
        Password::sendResetLink($data);

        // Same answer either way, so nobody can find out who has an account.
        return ['message' => 'If that account exists, we have sent a reset link.'];
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => 'required|string|min:10|confirmed',
        ]);
        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password])->save(); // hashed by the model
            $user->tokens()->delete(); // log out everywhere
        });
        abort_unless($status === Password::PASSWORD_RESET, 422, 'This reset link is invalid or has expired.');

        return ['message' => 'Password changed. You can now log in.'];
    }
}
