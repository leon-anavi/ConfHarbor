<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\Invitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;

class SystemController extends AdminController
{
    public function users(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        $search = (string) $request->query('q');

        return Inertia::render('Admin/Users', [
            'q' => $search,
            'users' => User::when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                ->orderBy('name')->paginate(50)->withQueryString()
                ->through(fn (User $u) => $u->only('id', 'name', 'email', 'is_admin')),
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        abort_unless($request->user()->is_admin, 403);
        abort_if($user->is($request->user()), 422, __('You cannot change your own administrator role.'));
        $user->is_admin = $request->validate(['is_admin' => 'required|boolean'])['is_admin'];
        $user->save();
        if ($user->is_admin) {
            Invitations::confirmAddress($user);
        }

        return back();
    }

    /** Apply database migrations after uploading a new version without shell access. */
    public function upgrade(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        Artisan::call('migrate', ['--force' => true]);

        return back()->with('success', __('The database is up to date.'));
    }
}
