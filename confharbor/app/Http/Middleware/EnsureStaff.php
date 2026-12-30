<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user->isStaff()) {
            // Explain which account is signed in, instead of a bare error page.
            return Inertia::render('Admin/NoAccess', ['email' => $user->email])->toResponse($request)->setStatusCode(403);
        }

        // Roles are granted by email address, so ownership of it must be proven.
        if (! $user->hasVerifiedEmail()) {
            return redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}
