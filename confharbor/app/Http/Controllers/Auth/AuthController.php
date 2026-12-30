<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function loginForm()
    {
        return Inertia::render('Auth/Login', ['providers' => SocialController::enabled()]);
    }

    public function registerForm()
    {
        return Inertia::render('Auth/Register', ['providers' => SocialController::enabled()]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string', 'password' => 'required|string']);
        $field = str_contains($data['login'], '@') ? 'email' : 'username';

        if (! Auth::attempt([$field => $data['login'], 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['login' => __('These credentials do not match our records.')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('cfp.home'));
    }

    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'required|alpha_dash|max:60|unique:users',
            'email' => 'required|email|max:191|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([...$data, 'locale' => app()->getLocale()]);
        rescue(fn () => $user->sendEmailVerificationNotification());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('cfp.home'))->with('success', __('Welcome! Please confirm your email address using the link we sent you.'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->boolean('switch_to_admin')) {
            $request->session()->put('url.intended', url('cfp/admin'));

            return redirect()->route('login');
        }

        return redirect()->route('cfp.home');
    }

    public function verifyNotice()
    {
        return Inertia::render('Auth/VerifyEmail');
    }

    public function resendVerification(Request $request)
    {
        rescue(fn () => $request->user()->sendEmailVerificationNotification());

        return back()->with('success', __('A new confirmation link has been sent.'));
    }

    public function verify(Request $request, int $id, string $hash)
    {
        $user = $request->user();
        abort_unless($user->id === $id && hash_equals(sha1($user->email), $hash), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->intended(route('cfp.home'))->with('success', __('Your email address has been confirmed.'));
    }
}
