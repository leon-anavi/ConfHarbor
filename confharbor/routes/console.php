<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('confharbor:admin {email} {username} {--password=}', function (string $email, string $username) {
    $password = $this->option('password') ?: $this->secret('Password (min. 8 characters)');
    $data = Validator::make(compact('email', 'username', 'password'), [
        'email' => 'required|email',
        'username' => 'required|alpha_dash|max:60',
        'password' => 'required|min:8',
    ])->validate();

    $user = User::firstOrNew(['email' => mb_strtolower($data['email'])]);
    $user->fill(['name' => $user->name ?: $username, 'username' => $username, 'password' => $password]);
    $user->is_admin = true;
    $user->email_verified_at ??= now();
    $user->save();

    $this->info("Administrator {$user->email} saved.");
})->purpose('Create or update an administrator account');
