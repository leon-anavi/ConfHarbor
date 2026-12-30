<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class Invitations
{
    /** Find an account by email address, or create a password-less one. */
    public static function user(string $email, string $name): User
    {
        return User::firstOrCreate(['email' => mb_strtolower($email)], ['name' => $name]);
    }

    /** The administration requires a confirmed address: send a fresh link if needed. */
    public static function confirmAddress(User $user): void
    {
        // Invited accounts confirm it by setting their password instead.
        if (! $user->hasVerifiedEmail() && $user->password) {
            rescue(fn () => $user->sendEmailVerificationNotification());
        }
    }

    /** Accounts without any way to sign in receive a link to set a password. */
    public static function send(User $user): void
    {
        if (! $user->password && ! $user->socialAccounts()->exists()) {
            rescue(fn () => Password::sendResetLink(['email' => $user->email]));
        }
    }
}
