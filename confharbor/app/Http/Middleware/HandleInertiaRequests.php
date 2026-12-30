<?php

namespace App\Http\Middleware;

use App\Services\Translations;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'base' => rtrim($request->getBaseUrl(), '/'),
            'auth' => $user ? ['id' => $user->id, 'name' => $user->name, 'is_admin' => $user->is_admin, 'is_staff' => $user->isStaff()] : null,
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
            'locale' => app()->getLocale(),
            'locales' => fn () => Translations::locales(),
            'translations' => fn () => (object) Translations::strings(app()->getLocale()),
        ];
    }
}
