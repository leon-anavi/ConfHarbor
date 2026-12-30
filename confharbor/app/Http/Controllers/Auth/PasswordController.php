<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PasswordController extends Controller
{
    public function requestForm()
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        rescue(fn () => Password::sendResetLink($data));

        // The same answer for unknown addresses, so accounts cannot be enumerated.
        return back()->with('success', __('If an account exists for that address, a link has been sent to it.'));
    }

    public function resetForm(Request $request, string $token)
    {
        return Inertia::render('Auth/ResetPassword', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // The link was delivered by email, which proves ownership.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __('This password reset link is invalid or has expired.')]);
        }

        return redirect()->route('login')->with('success', __('Your password has been set. You can now sign in.'));
    }
}
