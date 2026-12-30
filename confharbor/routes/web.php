<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Cfp;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->to('cfp'));
Route::get('cfp/admin', fn () => redirect()->to('cfp/admin/events'));

Route::prefix('cfp')->group(function () {
    Route::get('/', [Cfp\ProposalController::class, 'home'])->name('cfp.home');
    Route::post('locale', [Cfp\ProfileController::class, 'locale']);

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

        Route::get('profile', [Cfp\ProfileController::class, 'edit']);
        Route::put('profile', [Cfp\ProfileController::class, 'update']);

        Route::get('proposals', [Cfp\ProposalController::class, 'index'])->name('cfp.proposals');
        Route::get('events/{event}/submit', [Cfp\ProposalController::class, 'create']);
        Route::post('events/{event}/submit', [Cfp\ProposalController::class, 'store'])->middleware('throttle:20,1');
        Route::get('proposals/{proposal}', [Cfp\ProposalController::class, 'edit']);
        Route::put('proposals/{proposal}', [Cfp\ProposalController::class, 'update']);
        Route::put('proposals/{proposal}/links', [Cfp\ProposalController::class, 'links']);
        Route::delete('proposals/{proposal}', [Cfp\ProposalController::class, 'destroy']);
        Route::post('proposals/{proposal}/withdraw', [Cfp\ProposalController::class, 'withdraw']);
        Route::post('proposals/{proposal}/speakers', [Cfp\ProposalController::class, 'addSpeaker'])->middleware('throttle:10,1');
        Route::delete('proposals/{proposal}/speakers/{user}', [Cfp\ProposalController::class, 'removeSpeaker']);
        Route::post('proposals/{proposal}/slides', [Cfp\SlidesController::class, 'store']);
        Route::get('proposals/{proposal}/slides', [Cfp\SlidesController::class, 'show']);
        Route::delete('proposals/{proposal}/slides', [Cfp\SlidesController::class, 'destroy']);
    });
});

Route::prefix('cfp/admin')->middleware(['auth', 'staff'])->group(function () {
    Route::get('events', [Admin\EventController::class, 'index']);
    Route::post('events', [Admin\EventController::class, 'store']);
    Route::get('users', [Admin\SystemController::class, 'users']);
    Route::put('users/{user}', [Admin\SystemController::class, 'updateUser']);
    Route::post('upgrade', [Admin\SystemController::class, 'upgrade']);

    Route::prefix('events/{event}')->scopeBindings()->group(function () {
        Route::get('proposals', [Admin\ProposalController::class, 'index']);
        Route::get('proposals/{proposal}', [Admin\ProposalController::class, 'show']);
        Route::put('proposals/{proposal}/review', [Admin\ProposalController::class, 'review']);
        Route::put('proposals/{proposal}/reviewers', [Admin\ProposalController::class, 'assign']);
        Route::post('assign', [Admin\ProposalController::class, 'autoAssign']);
        Route::post('decide', [Admin\ProposalController::class, 'decide']);
        Route::post('notify', [Admin\ProposalController::class, 'notify']);

        Route::get('settings', [Admin\EventController::class, 'edit']);
        Route::put('settings', [Admin\EventController::class, 'update']);
        Route::delete('/', [Admin\EventController::class, 'destroy']);
        Route::post('setup/{kind}', [Admin\EventController::class, 'storeItem']);
        Route::put('setup/{kind}/{id}', [Admin\EventController::class, 'updateItem']);
        Route::delete('setup/{kind}/{id}', [Admin\EventController::class, 'destroyItem']);
        Route::post('members', [Admin\EventController::class, 'addMember']);
        Route::delete('members/{user}', [Admin\EventController::class, 'removeMember'])->withoutScopedBindings();

        Route::get('schedule', [Admin\ScheduleController::class, 'index']);
        Route::post('slots', [Admin\ScheduleController::class, 'store']);
        Route::put('slots/{slot}', [Admin\ScheduleController::class, 'update']);
        Route::delete('slots/{slot}', [Admin\ScheduleController::class, 'destroy']);
        Route::post('publish', [Admin\ScheduleController::class, 'publish']);
    });
});
