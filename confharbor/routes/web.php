<?php

use App\Http\Controllers\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->to('cfp'));

Route::prefix('cfp')->group(function () {
    Route::get('/', fn () => redirect()->to('cfp/login'))->name('cfp.home');

    Route::middleware('guest')->group(function () {
        Route::get('login', [Auth\AuthController::class, 'loginForm'])->name('login');
        Route::get('register', [Auth\AuthController::class, 'registerForm']);
        Route::get('forgot-password', [Auth\PasswordController::class, 'requestForm']);
        Route::get('reset-password/{token}', [Auth\PasswordController::class, 'resetForm'])->name('password.reset');
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('login', [Auth\AuthController::class, 'login']);
            Route::post('register', [Auth\AuthController::class, 'register']);
            Route::post('forgot-password', [Auth\PasswordController::class, 'send']);
            Route::post('reset-password', [Auth\PasswordController::class, 'reset']);
        });
    });

    Route::get('auth/{provider}', [Auth\SocialController::class, 'redirect']);
    Route::get('auth/{provider}/callback', [Auth\SocialController::class, 'callback']);

    Route::middleware('auth')->group(function () {
        Route::post('logout', [Auth\AuthController::class, 'logout']);
        Route::get('verify-email', [Auth\AuthController::class, 'verifyNotice'])->name('verification.notice');
        Route::post('verify-email', [Auth\AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
        Route::get('verify-email/{id}/{hash}', [Auth\AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');
    });
});
