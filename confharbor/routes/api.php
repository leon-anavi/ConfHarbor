<?php

use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

Route::controller(PublicController::class)->group(function () {
    Route::get('events', 'events');
    Route::get('events/{event}', 'event');
    Route::get('events/{event}/schedule', 'schedule');
    Route::get('events/{event}/talks', 'talks');
    Route::get('events/{event}/talks/{talk}', 'talk');
    Route::get('events/{event}/speakers', 'speakers');
    Route::get('events/{event}/speakers/{speaker}', 'speaker');
    Route::get('events/{event}/talks/{talk}/slides', 'slides');
    Route::get('events/{event}/export.{format}', 'export')->whereIn('format', ['ics', 'csv', 'json']);
});
