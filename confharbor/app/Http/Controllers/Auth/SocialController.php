<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialController extends Controller
{
    private const DRIVERS = ['google' => 'google', 'linkedin' => 'linkedin-openid'];

    /** @return list<string> */
    public static function enabled(): array
    {
        return array_values(array_filter(array_keys(self::DRIVERS), fn ($p) => config('services.'.self::DRIVERS[$p].'.client_id')));
    }

    public function redirect(string $provider)
    {
        abort_unless(in_array($provider, self::enabled(), true), 404);

        return Socialite::driver(self::DRIVERS[$provider])->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, self::enabled(), true), 404);

        $fail = fn () => redirect()->route('login')->with('error', __('Sign-in with the external provider failed.'));
        $profile = rescue(fn () => Socialite::driver(self::DRIVERS[$provider])->user());
        if (! $profile) {
            return $fail();
        }

        $account = SocialAccount::where(['provider' => $provider, 'provider_id' => $profile->getId()])->first();
        $user = $account?->user;

        if (! $user) {
            // Link by email address only if the provider vouches for it.
            $verified = filter_var($profile->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (! $profile->getEmail() || ! $verified) {
                return $fail();
            }
            $email = mb_strtolower($profile->getEmail());
            $user = User::firstOrNew(['email' => $email]);
            if (! $user->exists) {
                $user->fill(['name' => $profile->getName() ?: $email, 'locale' => app()->getLocale()]);
            } elseif (! $user->email_verified_at) {
                // Whoever registered this address never proved ownership of it.
                $user->password = null;
                $user->remember_token = null;
            }
            $user->email_verified_at ??= now();
            $user->save();
            $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => $profile->getId()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('cfp.home'));
    }
}
