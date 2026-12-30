<?php

namespace App\Http\Controllers\Cfp;

use App\Http\Controllers\Controller;
use App\Services\Translations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return Inertia::render('Cfp/Profile', [
            'profile' => $request->user()->only('name', 'username', 'email', 'affiliation', 'website', 'bio', 'locale'),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => ['nullable', 'alpha_dash', 'max:60', Rule::unique('users')->ignore($user)],
            'affiliation' => 'nullable|string|max:191',
            'website' => 'nullable|url:http,https|max:191',
            'bio' => 'nullable|string|max:5000',
            'locale' => ['nullable', Rule::in(array_keys(Translations::locales()))],
            'password' => 'nullable|confirmed|min:8',
            'current_password' => [Rule::requiredIf(fn () => $request->filled('password') && $user->password), 'nullable', 'current_password'],
        ]);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', __('Profile saved.'));
    }

    public function locale(Request $request)
    {
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(Translations::locales()))]]);
        $request->session()->put('locale', $data['locale']);
        $request->user()?->update($data);

        return back();
    }
}
